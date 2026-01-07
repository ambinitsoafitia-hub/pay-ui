<?php
$pdo = new PDO(
    'mysql:host=localhost;dbname=osclass;charset=utf8mb4',
    'fitia',
    'fitia123',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);

// Fonction pour obtenir le token MVola
function getMvolaToken() {
    $consumerKey = '7Rh5DDeHBY37cG8dt2rUA8C9LNca';
    $consumerSecret = 'ZPR0rs3XlH3ATiUWyYZM0FiKp5ga';
    $apiUrl = 'https://pre-api.mvola.mg/token';

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Basic ' . base64_encode($consumerKey . ':' . $consumerSecret),
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'client_credentials',
        'scope' => 'EXT_INT_MVOLA_SCOPE'
    ]));

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);
    return $data['access_token'] ?? '';
}

// Gestion de la requête POST pour récupérer le statut
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['__get_status'])) {
        $txId = $input['id'] ?? null;
        $serverCorrelationId = $input['serverCorrelationId'] ?? null;
        $partnerND = $input['partnerND'] ?? null; // numéro du partenaire si nécessaire

        if ($txId && $serverCorrelationId) {
            $mvToken = getMvolaToken();
            $xCorrelationID = uniqid('XCORR-'); // X-CorrelationID unique

            $apiUrl = "https://pre-api.mvola.mg/mvola/mm/transactions/type/merchantpay/1.0.0/status/{$serverCorrelationId}";

            $headers = [
                "Authorization: Bearer $mvToken",
                "Version: 1.0",
                "X-CorrelationID: $xCorrelationID",
                "UserLanguage: FR",
                "UserAccountIdentifier: msisdn;$partnerND",
                "partnerName: TestMVola"
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $responseApi = curl_exec($ch);
            curl_close($ch);

            if ($responseApi) {
                $stmt = $pdo->prepare("UPDATE oc_t_pay_transactions SET response = :response WHERE id = :id");
                $stmt->execute([
                    ':response' => $responseApi,
                    ':id' => $txId
                ]);
                echo json_encode(['success' => true]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false]);
            }
        }
        exit;
    }
}

// Récupérer toutes les transactions
$transactions = $pdo->query("SELECT id, reference, response, created_at, debitParty FROM oc_t_pay_transactions ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Historique des transactions</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { padding:30px; background:#f5f6f8; font-family:Arial, sans-serif; }
.table-wrapper { background:#fff; padding:25px; border-radius:16px; box-shadow:0 8px 25px rgba(0,0,0,.08); margin-bottom:40px; }
.ref { font-weight:600; color:#6f42c1; }
.table-hover tbody tr:hover { background-color: #f1f1f1; }
</style>
</head>
<body>

<div class="container table-wrapper">
<h3 class="mb-4">Historique des transactions</h3>
<table class="table table-bordered table-hover align-middle">
<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>Reference</th>
    <th>Status</th>
    <th>Server CorrelationID</th>
    <th>Notification Method</th>
    <th>Object Reference</th>
    <th>Date</th>
    <th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($transactions as $tx):
    $resp = json_decode($tx['response'], true);
    $status = $resp['status'] ?? '-';
    $serverCorrelationID = $resp['serverCorrelationID'] ?? $resp['serverCorrelationId'] ?? '-';
    $notificationMethod = $resp['notificationMethod'] ?? '-';
    $objectReference = $resp['objectReference'] ?? '-';
?>
<tr>
    <td><?= $tx['id'] ?></td>
    <td class="ref"><?= htmlspecialchars($tx['reference']) ?></td>
    <td><?= htmlspecialchars($status) ?></td>
    <td><?= htmlspecialchars($serverCorrelationID) ?></td>
    <td><?= htmlspecialchars($notificationMethod) ?></td>
    <td><?= htmlspecialchars($objectReference) ?></td>
    <td><?= htmlspecialchars($tx['created_at']) ?></td>
    <td>
        <button class="btn btn-success btn-sm approve-btn"
                data-id="<?= $tx['id'] ?>"
                data-server="<?= htmlspecialchars($serverCorrelationID) ?>"
                data-partner="<?= htmlspecialchars($tx['debitParty']) ?>">
            Approuver
        </button>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$('.approve-btn').on('click', function () {
    let txId = $(this).data('id');
    let serverId = $(this).data('server');
    let partnerND = $(this).data('partner');

    if(!serverId || serverId === '-') {
        alert('ServerCorrelationID manquant pour cette transaction.');
        return;
    }

    $.ajax({
        url: window.location.href,
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            __get_status: 1,
            id: txId,
            serverCorrelationId: serverId,
            partnerND: partnerND
        }),
        success: function(res){
            alert('Statut récupéré et enregistré !');
            location.reload();
        },
        error: function(){
            alert('Erreur lors de la récupération du statut');
        }
    });
});
</script>

</body>
</html>
