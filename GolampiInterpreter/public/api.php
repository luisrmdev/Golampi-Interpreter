<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../vendor/autoload.php';

use Antlr\Antlr4\Runtime\CommonTokenStream;
use Antlr\Antlr4\Runtime\InputStream;
use Compiler\GolampiCompilerVisitor;

$inputData = json_decode(file_get_contents('php://input'), true);
$code = $inputData['code'] ?? '';

if (empty($code)) {
    echo json_encode(['success' => false, 'error' => 'Código vacío']);
    exit;
}


$inputStream = InputStream::fromString($code);
$lexer = new \GolampiLexer($inputStream);
$errorListener = new \Compiler\GolampiErrorListener();
$lexer->removeErrorListeners();
$lexer->addErrorListener($errorListener);

$tokens = new CommonTokenStream($lexer);
$parser = new \GolampiParser($tokens);
$parser->removeErrorListeners();
$parser->addErrorListener($errorListener);

$tree = $parser->program();


$visitor = new GolampiCompilerVisitor();
foreach ($errorListener->getErrors() as $err) {
    $visitor->addExternalError($err['type'], $err['desc'], $err['line'], $err['col']);
}
$visitor->visit($tree);


file_put_contents('symbol_table.html', $visitor->generateSymbolTableHTML());
file_put_contents('errors.html', $visitor->generateErrorReportHTML());

$executionOutput = "";
$asm = "";

if ($visitor->hasErrors()) {
    $executionOutput = "Hay errores de compilación (léxicos, sintácticos o semánticos).\nPor favor revise el reporte de errores para más detalles.\n--- Fin de Ejecución ---";
} else {
    
    $asm = $visitor->getOutput();
    $tmpFileBase = 'web_input';
    file_put_contents("$tmpFileBase.s", $asm);

    
    exec("aarch64-linux-gnu-as $tmpFileBase.s -o $tmpFileBase.o 2>&1", $outAs, $retAs);
    exec("aarch64-linux-gnu-ld $tmpFileBase.o -o $tmpFileBase.bin 2>&1", $outLd, $retLd);

    if ($retAs === 0 && $retLd === 0) {
        
        $executionOutput = shell_exec("qemu-aarch64 ./$tmpFileBase.bin 2>&1");
        $executionOutput .= "\n--- Fin de Ejecución ---";
    } else {
        $executionOutput = "Error de ensamblado/enlace:\n" . implode("\n", array_merge($outAs, $outLd));
    }
}

echo json_encode([
    'success' => strpos($executionOutput, '--- Fin de Ejecución ---') !== false,
    'asm' => $asm,
    'execution' => $executionOutput,
    'error' => $executionOutput
]);
