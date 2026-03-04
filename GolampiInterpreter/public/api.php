<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ─── Autoloaders ──────────────────────────────────────────────────────────────
require_once __DIR__ . '/../vendor/autoload.php';

// ANTLR4 generated files (global namespace)
require_once __DIR__ . '/../src/GolampiLexer.php';
require_once __DIR__ . '/../src/GolampiParser.php';
require_once __DIR__ . '/../src/GolampiListener.php';
require_once __DIR__ . '/../src/GolampiBaseListener.php';

// Interpreter files
require_once __DIR__ . '/../src/Interpreter/Signals.php';
require_once __DIR__ . '/../src/Interpreter/Environment.php';
require_once __DIR__ . '/../src/Interpreter/GolampiErrorListener.php';
require_once __DIR__ . '/../src/Interpreter/GolampiASTBuilder.php';
require_once __DIR__ . '/../src/Interpreter/GolampiInterpreter.php';

use Antlr\Antlr4\Runtime\InputStream;
use Antlr\Antlr4\Runtime\CommonTokenStream;

// ─── Obtener código fuente ────────────────────────────────────────────────────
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

// ─── Pipeline ANTLR4 ─────────────────────────────────────────────────────────
try {
    // 1. Lexer
    $inputStream = InputStream::fromString($codigoGolampi);
    $lexer       = new GolampiLexer($inputStream);
    $lexer->removeErrorListeners();
    $lexErrorListener = new GolampiErrorListener('lex');
    $lexer->addErrorListener($lexErrorListener);

    // 2. Token stream + Parser
    $tokenStream = new CommonTokenStream($lexer);
    $parser      = new GolampiParser($tokenStream);
    $parser->removeErrorListeners();
    $synErrorListener = new GolampiErrorListener('syntax');
    $parser->addErrorListener($synErrorListener);

    // 3. Parse
    $tree = $parser->program();

    // Recopilar errores léxicos y sintácticos
    $parseErrors = array_merge(
        $lexErrorListener->getErrors(),
        $synErrorListener->getErrors()
    );

    // Si hay errores de análisis, no ejecutar el intérprete
    if (!empty($parseErrors)) {
        echo json_encode([
            'salida'  => '',
            'errores' => $parseErrors,
            'tabla'   => [],
            'ast'     => null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 4. Construir AST
    $astBuilder = new GolampiASTBuilder();
    $ast        = $astBuilder->build($tree);

    // 5. Interpretar
    $interpreter = new GolampiInterpreter();
    $resultado   = $interpreter->run($tree, []);

    echo json_encode([
        'salida'  => $resultado['salida'],
        'errores' => $resultado['errores'],
        'tabla'   => $resultado['tabla'],
        'ast'     => $ast,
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