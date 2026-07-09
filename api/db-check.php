<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'config.php not found',
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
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

try {
    $pdo = db($config);

    $tableStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :db_name AND table_name = 'crm_state'");
    $tableStmt->execute(['db_name' => $config['db_name']]);
    $tableExists = (int) $tableStmt->fetchColumn() > 0;

    $rows = null;
    $latestUpdatedAt = null;
    $sampleProject = null;

    if ($tableExists) {
        $countStmt = $pdo->query('SELECT COUNT(*) FROM crm_state');
        $rows = (int) $countStmt->fetchColumn();

        $latestStmt = $pdo->query('SELECT project_key, updated_at FROM crm_state ORDER BY updated_at DESC LIMIT 1');
        $latest = $latestStmt->fetch();
        if (is_array($latest)) {
            $latestUpdatedAt = $latest['updated_at'] ?? null;
            $sampleProject = $latest['project_key'] ?? null;
        }
    }

    json_response(200, [
        'ok' => true,
        'database' => [
            'connected' => true,
            'host' => $config['db_host'] ?? null,
            'name' => $config['db_name'] ?? null,
            'user' => $config['db_user'] ?? null,
        ],
        'table' => [
            'name' => 'crm_state',
            'exists' => $tableExists,
            'rows' => $rows,
            'latest_updated_at' => $latestUpdatedAt,
            'sample_project_key' => $sampleProject,
        ],
        'server_time' => gmdate('c'),
    ]);
} catch (Throwable $e) {
    json_response(500, [
        'ok' => false,
        'message' => 'Database connection failed',
        'details' => $e->getMessage(),
    ]);
}