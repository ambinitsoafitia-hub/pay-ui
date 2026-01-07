<?php
header('Content-Type: application/json');

$transactionsFile = __DIR__ . '/transactions.json';

$data = json_decode(file_get_contents('php://input'), true);
if (empty($data)) {
    $data = $_POST;
}

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Aucune donnée reçue']);
    exit;
}

$transactions = [];
if (file_exists($transactionsFile)) {
    $transactions = json_decode(file_get_contents($transactionsFile), true);
    if (!is_array($transactions)) {
        $transactions = [];
    }
}

$transactions[] = [
    'date' => date('Y-m-d H:i:s'),
    'status' => $data['status'] ?? null,
    'serverCorrelationId' => $data['serverCorrelationId'] ?? null,
    'notificationMethod' => $data['notificationMethod'] ?? null,
    'raw' => $data
];

if (file_put_contents($transactionsFile, json_encode($transactions, JSON_PRETTY_PRINT), LOCK_EX)) {
    echo json_encode(['success' => true, 'transaction' => end($transactions)]);
} else {
    echo json_encode(['success' => false, 'message' => 'Impossible d\'écrire dans transactions.json']);
}
