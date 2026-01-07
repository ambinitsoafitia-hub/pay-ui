<?php
/*
 * clients.php
 * Affiche toutes les transactions avec tableau large et décalé à gauche
 */

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=osclass;charset=utf8mb4',
        'fitia',
        'fitia123',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->query("SELECT * FROM oc_t_pay_transactions ORDER BY created_at DESC");
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo '<div style="text-align:center; margin-top:50px; color:red;">
            Erreur base de données : '.$e->getMessage().'
          </div>';
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Transactions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            background: #f7f7f7;
            font-family: Arial, sans-serif;
        }

        .page-container {
            height: 100%;
            overflow-y: auto;  /* scroll vertical sur la page uniquement */
            padding: 50px 20px 20px 20px;
        }

        h2 {
            font-weight: bold;
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }

        /* ================= TABLE ================= */
        .table-responsive table {
            width: 1200px;           /* tableau large */
            max-width: none;          /* pas de limite */
            margin: 0 0 30px 20px;   /* décalage léger vers la gauche pour se rapprocher du sidebar */
            table-layout: auto;
            border-collapse: collapse;
        }

        table th, table td {
            text-align: center;
            vertical-align: middle !important;
            padding: 12px 10px;
            white-space: normal;
            font-size: 14px;
        }

        .table-striped>tbody>tr:nth-of-type(odd) { 
            background-color: #f2f2f2; 
        }

        .table-hover tbody tr:hover { 
            background-color: #d1ecf1; 
        }

        /* Scrollbar esthétique pour le conteneur */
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
    <h2>Clients & Transactions</h2>

    <?php if(count($transactions) === 0){ ?>
        <div class="alert alert-info text-center">Aucune transaction trouvée.</div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID Transaction</th>
                        <th>User ID</th>
                        <th>Item ID</th>
                        <th>Montant (Ar)</th>
                        <th>Numéro</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($transactions as $t){ 
                        $amount = $t['amount'] ?? '-';
                        $phone  = $t['phone'] ?? '-';
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($t['id']); ?></td>
                            <td><?php echo htmlspecialchars($t['user_id']); ?></td>
                            <td><?php echo htmlspecialchars($t['item_id']); ?></td>
                            <td><?php echo htmlspecialchars($amount); ?></td>
                            <td><?php echo htmlspecialchars($phone); ?></td>
                            <td><?php echo htmlspecialchars($t['created_at']); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
