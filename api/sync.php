<?php
// api/sync.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Permite que Vite (localhost:5173) le pegue a PHP
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejo de la petición preflight de CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Rutas relativas a donde esté este script (asume que los JSON están una carpeta atrás)
$json_file = '../eventos.json';
$trash_file = '../anteriores.json';

if (!file_exists($trash_file)) {
    file_put_contents($trash_file, '[]');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $eventos = file_exists($json_file) ? json_decode(file_get_contents($json_file), true) : [];
    $eliminados = file_exists($trash_file) ? json_decode(file_get_contents($trash_file), true) : [];
    
    echo json_encode([
        'eventos' => $eventos,
        'eliminados' => $eliminados
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['eventos']) && isset($input['eliminados'])) {
        file_put_contents($json_file, json_encode($input['eventos'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        file_put_contents($trash_file, json_encode($input['eliminados'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
    }
    exit;
}
?>