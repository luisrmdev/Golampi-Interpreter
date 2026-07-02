<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// autoloaders
require_once __DIR__ . '/../vendor/autoload.php';

// archivos generados por ANTLR4 (namespace global)
require_once __DIR__ . '/../src/GolampiLexer.php';
require_once __DIR__ . '/../src/GolampiParser.php';
require_once __DIR__ . '/../src/ContextAliases.php';
require_once __DIR__ . '/../src/GolampiListener.php';
require_once __DIR__ . '/../src/GolampiBaseListener.php';

// interprete
require_once __DIR__ . '/../src/Interpreter/Signals.php';
require_once __DIR__ . '/../src/Interpreter/Environment.php';
require_once __DIR__ . '/../src/Interpreter/GolampiErrorListener.php';
require_once __DIR__ . '/../src/Interpreter/GolampiErrorStrategy.php';
require_once __DIR__ . '/../src/Interpreter/GolampiASTBuilder.php';
require_once __DIR__ . '/../src/Interpreter/GolampiInterpreter.php';

use Antlr\Antlr4\Runtime\InputStream;
use Antlr\Antlr4\Runtime\CommonTokenStream;
use Context\GolampiLexer;
use Context\GolampiParser;

// obtener codigo fuente
$inputData = file_get_contents('php://input');
$request   = json_decode($inputData, true);

// Acepta tanto 'codigo_fuente' como 'código_fuente' por compatibilidad
$codigoGolampi = $request['codigo_fuente'] ?? $request['código_fuente'] ?? null;

if ($codigoGolampi === null) {
    http_response_code(400);
    echo json_encode([
        'error'   => 'No se recibió el código fuente',
        'salida'  => '',
        'errores' => [],
        'tabla'   => [],
    ]);
    exit;
}

// pipeline antlr4
try {
    // 1. lexer
    $inputStream = InputStream::fromString($codigoGolampi);
    $lexer       = new GolampiLexer($inputStream);
    $lexer->removeErrorListeners();
    $lexErrorListener = new GolampiErrorListener('lex');
    $lexer->addErrorListener($lexErrorListener);

    // 2. token stream + parser
    $tokenStream = new CommonTokenStream($lexer);
    $parser      = new GolampiParser($tokenStream);
    $parser->removeErrorListeners();
    $synErrorListener = new GolampiErrorListener('syntax');
    $parser->addErrorListener($synErrorListener);
    $parser->setErrorHandler(new GolampiErrorStrategy());

    // 3. parse
    $tree = $parser->program();

    // errores de lex y sintaxis
    $parseErrors = array_merge(
        $lexErrorListener->getErrors(),
        $synErrorListener->getErrors()
    );

    $salida    = '';
    $semErrors = [];
    $tabla     = [];

    try {
        // 4. construir ast
        $astBuilder = new GolampiASTBuilder();
        $astBuilder->build($tree);

        // 5. interpretar
        $interpreter = new GolampiInterpreter();
        $resultado   = $interpreter->run($tree, []);
        $salida      = $resultado['salida'];
        $semErrors   = $resultado['errores'];
        $tabla       = $resultado['tabla'];
    } catch (\Throwable $e) {
        $semErrors[] = [
            'tipo'        => 'Interno',
            'descripcion' => 'Error al procesar el árbol sintáctico: ' . $e->getMessage(),
            'linea'       => 0,
            'columna'     => 0,
        ];
    }

    // Devolver todos los errores de las tres fases juntos
    echo json_encode([
        'salida'  => $salida,
        'errores' => array_merge($parseErrors, $semErrors),
        'tabla'   => $tabla,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (\Throwable $e) {
    echo json_encode([
        'salida'  => '',
        'errores' => [[
            'tipo'        => 'Interno',
            'descripcion' => $e->getMessage(),
            'linea'       => 0,
            'columna'     => 0,
        ]],
        'tabla'   => [],
    ], JSON_UNESCAPED_UNICODE);
}