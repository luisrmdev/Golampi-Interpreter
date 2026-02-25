<?php

header('Content-Type: application/json; charset=utf-8');

$inputData = file_get_contents('php://input');

$request = json_decode($inputData, true);

if (!isset($request['código_fuente'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No se recibió el código fuente']);
    exit;
}

$codigoGolampi = $request['código_fuente'];

// Aquí se llamaría a la función que interpreta el código Golampi
$resultado = "Resultado de la interpretación del código Golampi: " . $codigoGolampi;

echo json_encode([
    'salida' => $resultado,
    'errores' => []
]);