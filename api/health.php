<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    require_once __DIR__ . '/db.php';
    reclamnotDatabase()->query('SELECT 1');

    http_response_code(200);
    echo json_encode([
        'connected' => true,
        'database' => 'reclamnot',
        'message' => 'La connexion à la base de données fonctionne.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    http_response_code(503);
    echo json_encode([
        'connected' => false,
        'message' => 'La base de données est momentanément indisponible.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
