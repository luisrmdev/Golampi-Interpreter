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

// ─── AST → Graphviz DOT ───────────────────────────────────────────────────────

function dotEscLabel(string $str): string {
    return str_replace(
        ['\\',  '"',   "\r", "\n"],
        ['\\\\', '\\"', '',   '\\n'],
        $str
    );
}

function astNodeVisit(array $node, int &$counter, array &$defs, array &$edges): string {
    static $colors = [
        'Program'      => '#1d4ed8', 'FuncDecl'     => '#7c3aed',
        'Param'        => '#5b21b6', 'VarDecl'      => '#166534',
        'ConstDecl'    => '#14532d', 'ShortVarDecl' => '#15803d',
        'Block'        => '#3f3f46', 'If'           => '#92400e',
        'ElseIf'       => '#b45309', 'Else'         => '#78350f',
        'For'          => '#c2410c', 'ForClassic'   => '#b91c1c',
        'ForWhile'     => '#c2410c', 'ForPost'      => '#dc2626',
        'Switch'       => '#9f1239', 'Case'         => '#be123c',
        'Default'      => '#9f1239', 'Return'       => '#0e7490',
        'Break'        => '#0369a1', 'Continue'     => '#075985',
        'Assign'       => '#1e3a8a', 'AugAssign'    => '#1d4ed8',
        'IncDec'       => '#2563eb', 'BinaryExpr'   => '#374151',
        'UnaryExpr'    => '#4b5563', 'Call'         => '#92400e',
        'MethodCall'   => '#78350f', 'Index'        => '#451a03',
        'Ident'        => '#374151', 'IntLit'       => '#064e3b',
        'FloatLit'     => '#065f46', 'StringLit'    => '#4a1d96',
        'BoolLit'      => '#1e3a5f', 'RuneLit'      => '#6b21a8',
        'NilLit'       => '#374151', 'ArrayLit'     => '#155e75',
        'Type'         => '#3f3f46',
    ];

    $id    = 'N' . ($counter++);
    $type  = $node['type']  ?? '?';
    $lbl   = isset($node['label'])
        ? dotEscLabel($type) . '\\n' . dotEscLabel($node['label'])
        : dotEscLabel($type);
    $color = $colors[$type] ?? '#374151';
    $defs[] = "  {$id} [label=\"{$lbl}\", fillcolor=\"{$color}\"];";

    if (!empty($node['children'])) {
        foreach ($node['children'] as $child) {
            $cid = astNodeVisit($child, $counter, $defs, $edges);
            $edges[] = "  {$id} -> {$cid};";
        }
    }
    return $id;
}

function astToDotString(array $ast): string {
    $counter = 0; $defs = []; $edges = [];
    astNodeVisit($ast, $counter, $defs, $edges);
    return implode("\n", array_merge(
        ['digraph AST {'],
        ['  graph [bgcolor="transparent", rankdir="TB", nodesep=0.3, ranksep=0.5, splines=curved];'],
        ['  node [shape=box, style="filled,rounded", fontname="Courier New,monospace", fontsize=9, fontcolor="white", margin="0.12,0.07", penwidth=0];'],
        ['  edge [color="#555577", arrowsize=0.6, arrowhead=open];'],
        $defs, $edges, ['}']
    ));
}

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

    // §3.4.1 — Recopilar errores léxicos y sintácticos ────────────────────────
    // ANTLR4 ya realizó su propia recuperación y generó el árbol más completo
    // posible; continuamos hacia la fase semántica sin abortar.
    $parseErrors = array_merge(
        $lexErrorListener->getErrors(),
        $synErrorListener->getErrors()
    );

    $dot       = null;
    $salida    = '';
    $semErrors = [];
    $tabla     = [];

    try {
        // 4. Construir AST
        $astBuilder = new GolampiASTBuilder();
        $ast        = $astBuilder->build($tree);

        // 5. Generar DOT e imprimirlo en la terminal del servidor PHP
        $dot = astToDotString($ast);
        $sep = str_repeat('=', 60);
        file_put_contents('php://stderr', "\n{$sep}\n AST — Graphviz DOT\n{$sep}\n{$dot}\n{$sep}\n\n");

        // 6. Interpretar — los SemanticError individuales ya se acumulan dentro
        //    del intérprete; sólo llegan aquí errores fatales no recuperables.
        $interpreter = new GolampiInterpreter();
        $resultado   = $interpreter->run($tree, []);
        $salida      = $resultado['salida'];
        $semErrors   = $resultado['errores'];
        $tabla       = $resultado['tabla'];
    } catch (\Throwable $e) {
        // El árbol estaba demasiado dañado para interpretar: se registra como
        // error interno pero los errores léxicos/sintácticos ya están capturados.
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
        'dot'     => $dot,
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