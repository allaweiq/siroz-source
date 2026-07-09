<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key, X-Project-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'config.php not found'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$config = require $configPath;

function json_response(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function db(array $cfg): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $cfg['db_host'],
        $cfg['db_name'],
        $cfg['db_charset'] ?? 'utf8mb4'
    );

    return new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function require_auth(array $cfg): void
{
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
    $projectKey = $_SERVER['HTTP_X_PROJECT_KEY'] ?? '';

    if (!hash_equals((string) ($cfg['api_key'] ?? ''), (string) $apiKey)) {
        json_response(401, ['ok' => false, 'message' => 'Invalid API key']);
    }

    if (!hash_equals((string) ($cfg['project_key'] ?? ''), (string) $projectKey)) {
        json_response(401, ['ok' => false, 'message' => 'Invalid project key']);
    }
}

require_auth($config);

try {
    $pdo = db($config);

    $summary = [
        'ok' => true,
        'php_version' => PHP_VERSION,
        'server_time' => gmdate('c'),
        'database' => [
            'name' => $config['db_name'] ?? null,
            'host' => $config['db_host'] ?? null,
            'connected' => true,
        ],
        'table' => [
            'name' => 'crm_state',
            'exists' => false,
            'row_count' => null,
            'latest_updated_at' => null,
            'checksum' => null,
        ],
    ];

    $tableStmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = :db_name AND table_name = 'crm_state' LIMIT 1");
    $tableStmt->execute(['db_name' => $config['db_name']]);
    $summary['table']['exists'] = ((int) ($tableStmt->fetchColumn() ?: 0)) > 0;

    if ($summary['table']['exists']) {
        $rowStmt = $pdo->query('SELECT COUNT(*) AS cnt, MAX(updated_at) AS latest_updated_at, SHA1(GROUP_CONCAT(payload_json SEPARATOR "|")) AS checksum FROM crm_state');
        $row = $rowStmt->fetch() ?: [];
        $summary['table']['row_count'] = (int) ($row['cnt'] ?? 0);
        $summary['table']['latest_updated_at'] = $row['latest_updated_at'] ?? null;
        $summary['table']['checksum'] = $row['checksum'] ?? null;

        $sampleStmt = $pdo->query('SELECT project_key, updated_at, LENGTH(payload_json) AS payload_size FROM crm_state ORDER BY updated_at DESC LIMIT 5');
        $summary['sample_rows'] = $sampleStmt->fetchAll();
    }

    json_response(200, $summary);
} catch (Throwable $e) {
    json_response(500, [
        'ok' => false,
        'message' => 'Database diagnostic failed',
        'details' => $e->getMessage(),
    ]);
}
