<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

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

// TODO: Aquí se invocará el intérprete Golampi generado con ANTLRv4
// Por ahora retorna una respuesta de prueba con la estructura correcta.
$resultado = "// Intérprete Golampi en construcción.\n";
$resultado .= "// Código recibido (" . mb_strlen($codigoGolampi) . " caracteres).\n";
$resultado .= "// Implementa el backend ANTLRv4 en PHP para procesar:\n\n";
$resultado .= $codigoGolampi;

echo json_encode([
    'salida'  => $resultado,
    'errores' => [],   // array de {tipo, descripcion, linea, columna}
    'tabla'   => [],   // array de {identificador, tipo, valor, ambito, linea, columna}
], JSON_UNESCAPED_UNICODE);