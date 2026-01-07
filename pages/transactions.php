<?php
/*
 * Pay-UI Plugin - Transactions MVola
 */

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=osclass;charset=utf8mb4',
        'fitia',
        'fitia123',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Erreur DB : " . $e->getMessage());
}

$Url_m = 'pre-api.mvola.mg';
$partnerND = '0343500004';

function getMvolaToken() {
    $consumerKey = '7Rh5DDeHBY37cG8dt2rUA8C9LNca';
    $consumerSecret = 'ZPR0rs3XlH3ATiUWyYZM0FiKp5ga';

    $ch = curl_init('https://pre-api.mvola.mg/token');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . base64_encode($consumerKey . ':' . $consumerSecret),
            'Content-Type: application/x-www-form-urlencoded'
        ],
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'client_credentials',
            'scope' => 'EXT_INT_MVOLA_SCOPE'
        ])
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);
    return $data['access_token'] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['__get_status'])) {
        $txId = (int)($input['id'] ?? 0);
        if ($txId > 0) {
            $stmtTx = $pdo->prepare("SELECT response FROM oc_t_pay_transactions WHERE id = :id LIMIT 1");
            $stmtTx->execute([':id' => $txId]);
            $tx = $stmtTx->fetch();

            $resp = json_decode($tx['response'], true) ?: [];
            $serverCorrelationId = $resp['serverCorrelationId'] ?? '';

            if (!$serverCorrelationId) {
                http_response_code(400);
                echo json_encode(['success' => false]);
                exit;
            }

            $token = getMvolaToken();
            $XCorrelationID = date('YmdHis') . substr((string)microtime(), 2, 3);

            $apiUrl = "https://{$Url_m}/mvola/mm/transactions/type/merchantpay/1.0.0/status/" . urlencode($serverCorrelationId);
            $headers = [
                "Authorization: Bearer $token",
                "Version: 1.0",
                "X-CorrelationID: $XCorrelationID",
                "UserLanguage: FR",
                "UserAccountIdentifier: msisdn;$partnerND",
                "partnerName: TestMVola"
            ];

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $apiUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CUSTOMREQUEST => 'GET'
            ]);

            $responseApi = curl_exec($ch);
            curl_close($ch);

            if ($responseApi) {
                $stmt = $pdo->prepare("UPDATE oc_t_pay_transactions SET response = :response WHERE id = :id");
                $stmt->execute([
                    ':response' => $responseApi,
                    ':id' => $txId
                ]);

                echo json_encode(['success' => true]);
            }
        }
        exit;
    }
}

$sql = "SELECT id, response, created_at FROM oc_t_pay_transactions ORDER BY created_at DESC";
$transactions = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Transactions MVola</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
html, body {
    height: 100%;
    margin: 0;
    font-family: "Segoe UI", Roboto, Arial, sans-serif;
    background: #f5f7fb;
}

.page-container {
    height: 100%;
    overflow-y: auto;      /* scroll vertical seulement ici */
    padding: 50px 20px 20px 20px;  /* espace pour header fixe si existant */
}

.card {
    border-radius: 14px;
    box-shadow: 0 8px 25px rgba(0,0,0,.06);
    border: none;
    padding: 20px;
}

h3 {
    font-size: 18px;
    font-weight: 600;
    color: #2c2f36;
    margin-bottom: 20px;
}

.table {
    width: 1200px;          /* largeur forcée du tableau */
    margin-left: 20px;      /* rapprocher du sidebar */
    max-width: none;
    border-collapse: separate;
    border-spacing: 0;
}

.table thead th {
    background: #f9fafc;
    color: #7a7f8c;
    font-size: 13px;
    font-weight: 600;
    padding: 14px 12px;
    border-bottom: 1px solid #eaecef;
}

.table tbody td {
    padding: 14px 12px;
    font-size: 14px;
    color: #2c2f36;
    border-top: 1px solid #eef0f4;
}

.table tbody tr:hover {
    background: #f5f7fb;
}

.badge {
    padding: 6px 12px;
    font-size: 12px;
    border-radius: 20px;
    font-weight: 600;
}

.btn-success {
    background: #1abc9c;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    padding: 6px 12px;
}

.btn-success:hover {
    background: #17a589;
}

/* Scrollbar esthétique */
.page-container::-webkit-scrollbar {
    width: 8px;
}

.page-container::-webkit-scrollbar-thumb {
    background-color: rgba(0,0,0,0.25);
    border-radius: 4px;
}
</style>
</head>

<body>

<div class="page-container">
<div class="container">
    <div class="card">
        <h3>Historique des transactions</h3>

        <table class="table align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Status</th>
                    <th>Server Correlation ID</th>
                    <th>Notification</th>
                    <th>Object Reference</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($transactions as $tx):
                $resp = json_decode($tx['response'], true) ?: [];
                $status = strtoupper($resp['status'] ?? 'PENDING');
                $correlation = $resp['serverCorrelationId'] ?? '-';
                $notification = $resp['notificationMethod'] ?? '-';
                $objectRef = in_array($status, ['COMPLETED', 'SUCCESSFUL']) ? ($resp['objectReference'] ?? '-') : '-';

                $badge = 'warning';
                if (in_array($status, ['SUCCESSFUL', 'COMPLETED'])) $badge = 'success';
                if ($status === 'FAILED') $badge = 'danger';
            ?>
                <tr>
                    <td><?= $tx['id'] ?></td>
                    <td><span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($status) ?></span></td>
                    <td><?= htmlspecialchars($correlation) ?></td>
                    <td><?= htmlspecialchars($notification) ?></td>
                    <td><?= htmlspecialchars($objectRef) ?></td>
                    <td><?= htmlspecialchars($tx['created_at']) ?></td>
                    <td>
                        <button class="btn btn-success btn-sm approve" data-id="<?= $tx['id'] ?>">
                            Approuver
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted">Aucune transaction</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$('.approve').click(function(){
    const btn = $(this);
    const txId = btn.data('id');

    btn.prop('disabled', true).text('Vérification...');

    $.ajax({
        url: window.location.href,
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ __get_status: 1, id: txId }),
        success: function() {
            location.reload();
        },
        error: function() {
            btn.text('Réessayer').prop('disabled', false);
        }
    });
});
</script>

</body>
</html>
