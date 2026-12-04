<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/src/config.php';
require_once __DIR__ . '/src/FuzzySugeno.php';
require_once __DIR__ . '/src/Database.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$payload = [];

if ($method === 'POST') {
    $rawBody = file_get_contents('php://input');
    $decoded = $rawBody ? json_decode($rawBody, true) : null;
    $payload = is_array($decoded) ? $decoded : $_POST;
} else {
    $payload = $_GET;
}

$action = (string) ($payload['action'] ?? 'evaluate');
$engine = new FuzzySugeno(getFuzzyVariablesConfig(), getFuzzyRuleBase());

if ($action === 'list') {
    $db = new Database(DB_CONFIG);
    if (!$db->isConnected()) {
        echo json_encode([
            'ok'        => false,
            'connected' => false,
            'message'   => 'MySQL belum terhubung: ' . $db->getLastError(),
            'rows'      => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok'        => true,
        'connected' => true,
        'rows'      => $db->getRankedEvaluations(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save') {
    $db = new Database(DB_CONFIG);
    $result = $engine->evaluate($payload);

    if (!$db->isConnected()) {
        echo json_encode([
            'ok'        => false,
            'connected' => false,
            'message'   => 'Gagal menyimpan karena layanan MySQL belum aktif/terhubung (' . $db->getLastError() . ').',
            'result'    => $result,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $name = (string) ($payload['applicant_name'] ?? 'Kandidat Mahasiswa');
    $nim  = (string) ($payload['applicant_nim'] ?? '');
    $newId = $db->saveEvaluation($name, $nim, $result);

    echo json_encode([
        'ok'        => true,
        'connected' => true,
        'saved_id'  => $newId,
        'message'   => 'Data evaluasi berhasil disimpan ke MySQL (' . DB_CONFIG['dbname'] . ').',
        'result'    => $result,
        'rows'      => $db->getRankedEvaluations(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'delete') {
    $db = new Database(DB_CONFIG);
    $id = (int) ($payload['id'] ?? 0);

    if (!$db->isConnected()) {
        echo json_encode([
            'ok'        => false,
            'connected' => false,
            'message'   => 'MySQL belum terhubung: ' . $db->getLastError(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $deleted = $id > 0 && $db->deleteEvaluation($id);
    echo json_encode([
        'ok'        => $deleted,
        'connected' => true,
        'message'   => $deleted ? 'Data kandidat berhasil dihapus.' : 'ID kandidat tidak valid.',
        'rows'      => $db->getRankedEvaluations(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Default: evaluasi Fuzzy Sugeno tanpa menyimpan
$result = $engine->evaluate($payload);

echo json_encode([
    'ok'     => true,
    'result' => $result,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
