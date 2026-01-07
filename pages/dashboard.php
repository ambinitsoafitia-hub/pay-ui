<?php
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=osclass;charset=utf8mb4',
        'fitia',
        'fitia123',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->query("SELECT * FROM oc_t_pay_transactions ORDER BY created_at DESC");
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Initialiser les stats
    $totalPaiements = count($transactions);
    $montantsEncaissees = 0;
    $paiementsReussis = 0;
    $paiementsEchoues = 0;
    $paiementsEnCours = 0;

    foreach($transactions as $t){
        $montantsEncaissees += floatval($t['amount']);
        $resp = json_decode($t['response'], true);
        $status = strtolower($resp['status'] ?? 'pending');

        if($status === 'completed') $paiementsReussis++;
        elseif($status === 'failed') $paiementsEchoues++;
        else $paiementsEnCours++;
    }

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
    <title>Dashboard - Pay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            background-color: #f5f7fa;
            font-family: Arial, sans-serif;
        }

        .page-container {
            height: 100%;
            overflow-y: auto;
            padding: 50px 20px 20px 20px;
        }

        .dashboard-header h2 {
            font-weight: bold;
            color: #333;
        }

        .card {
            border-radius: 1rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .row > [class*='col-'] {
            min-width: 220px;
        }

        .row.g-4 > .col-md-3,
        .row.g-4 > .col-md-2,
        .row.g-4 > .col-md-6 {
            flex: 0 0 auto;
        }

        .page-container .container-fluid {
            max-width: 1400px;
            margin-left: 20px;
        }

        .list-group-item {
            font-weight: 500;
        }
    </style>
</head>
<body>

<div class="page-container">
    <div class="container-fluid p-4">
        <div class="dashboard-header mb-4">
            <h2 class="text-primary">📊 Tableau de bord - Plugin Pay</h2>
            <p>Vue globale des paiements et statistiques par opérateur</p>
        </div>

        <!-- Statistiques principales -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card text-center p-3">
                    <h5>Total des paiements</h5>
                    <h2 class="text-success"><?php echo $totalPaiements; ?></h2>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card text-center p-3">
                    <h5>Montants encaissés</h5>
                    <h2 class="text-primary"><?php echo number_format($montantsEncaissees, 0, ',', ' '); ?> Ar</h2>
                </div>
            </div>

            <div class="col-md-2">
                <div class="card text-center p-3">
                    <h5>Paiements réussis</h5>
                    <h2 class="text-success"><?php echo $paiementsReussis; ?></h2>
                </div>
            </div>

            <div class="col-md-2">
                <div class="card text-center p-3">
                    <h5>Paiements échoués</h5>
                    <h2 class="text-danger"><?php echo $paiementsEchoues; ?></h2>
                </div>
            </div>

            <div class="col-md-2">
                <div class="card text-center p-3">
                    <h5>Paiements en cours</h5>
                    <h2 class="text-warning"><?php echo $paiementsEnCours; ?></h2>
                </div>
            </div>
        </div>

        <!-- Camembert et détails rapides -->
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card p-3">
                    <h5 class="mb-3">Opérateurs les plus utilisés</h5>
                    <canvas id="operatorChart"></canvas>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card p-3">
                    <h5 class="mb-3">Détails rapides</h5>
                    <ul class="list-group">
                        <?php
                        // Mvola = totalPaiements, autres = comptage réel
                        $ops = ['Mvola' => $totalPaiements, 'Orange Money' => 0, 'Airtel Money' => 0];
                        foreach($transactions as $t){
                            $resp = json_decode($t['response'], true);
                            $operator = $resp['metadata'][0]['value'] ?? 'Autre';
                            if(isset($ops[$operator]) && $operator != 'Mvola') $ops[$operator]++;
                        }

                        foreach($ops as $op=>$count){
                            echo '<li class="list-group-item d-flex justify-content-between align-items-center">'
                                . htmlspecialchars($op)
                                . '<span class="badge bg-primary rounded-pill">'.$count.'</span></li>';
                        }
                        ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Graphique -->
<script>
const ctx = document.getElementById('operatorChart').getContext('2d');
const operatorChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Mvola', 'Orange Money', 'Airtel Money'],
        datasets: [{
            data: [<?php echo implode(',', $ops); ?>],
            backgroundColor: [
                'rgba(54, 162, 235, 0.7)',
                'rgba(255, 206, 86, 0.7)',
                'rgba(255, 99, 132, 0.7)'
            ],
            borderColor: [
                'rgba(54, 162, 235, 1)',
                'rgba(255, 206, 86, 1)',
                'rgba(255, 99, 132, 1)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
