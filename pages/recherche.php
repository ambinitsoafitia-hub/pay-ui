<?php
// pages/recherche.php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=osclass;charset=utf8mb4','fitia','fitia123',[PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $start = $_GET['start'] ?? '';
    $end   = $_GET['end'] ?? '';
    $transactions = [];

    if($start && $end) {
        $stmt = $pdo->prepare("
            SELECT * FROM oc_t_pay_transactions 
            WHERE created_at BETWEEN :start AND :end
            ORDER BY created_at DESC
        ");
        $stmt->execute([
            ':start' => $start . ' 00:00:00',
            ':end'   => $end . ' 23:59:59'
        ]);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch(PDOException $e){
    echo '<div class="alert alert-danger">Erreur DB : '.htmlspecialchars($e->getMessage()).'</div>';
    exit;
}
?>

<div class="page-container">
    <h2>Résultats de la recherche</h2>

    <?php if(empty($transactions)): ?>
        <div class="alert alert-info text-center">Aucune transaction trouvée pour ces dates.</div>
    <?php else: ?>
        <div class="table-responsive table-container">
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
                    <?php foreach($transactions as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['id']) ?></td>
                            <td><?= htmlspecialchars($t['user_id']) ?></td>
                            <td><?= htmlspecialchars($t['item_id']) ?></td>
                            <td><?= htmlspecialchars($t['amount'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($t['phone'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($t['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
