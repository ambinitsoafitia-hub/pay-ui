<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$success = '';
$error = '';

/* =======================
   VALEURS PAR DÉFAUT
======================= */
$defaults = [
    'general' => [
        'mode' => 'sandbox',
        'currency' => 'MGA',
        'amount' => 5000,
        'timeout' => 30,
        'retry' => 3
    ],
    'api' => [
        'initUrl' => 'https://{{Url_m}}/mvola/mm/transactions/type/merchantpay/1.0.0/',
        'statusUrl' => 'https://{{Url_m}}/mvola/mm/transactions/type/merchantpay/1.0.0/status/{{serverCorrelationId}}',
        'detailsUrl' => 'https://{{Url_m_vHost}}/mvola/mm/transactions/type/merchantpay/1.0.0/{{transID}}',
        'consumerKey' => '7Rh5DDeHBY37cG8dt2rUA8C9LNca',
        'consumerSecret' => 'ZPR0rs3XlH3ATiUWyYZM0FiKp5ga',
        'showSecrets' => 0
    ],
    'operators' => ['Mvola']
];

$settingsFile = __DIR__ . '/payment_settings.json';
$settings = file_exists($settingsFile)
    ? json_decode(file_get_contents($settingsFile), true)
    : [];

/* =======================
   SAUVEGARDE
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $settings['general'] = [
        'mode' => $_POST['mode'],
        'currency' => $_POST['currency'],
        'amount' => max(5000, intval($_POST['amount'])),
        'timeout' => intval($_POST['timeout']),
        'retry' => intval($_POST['retry'])
    ];

    $settings['api'] = [
        'initUrl' => trim($_POST['initUrl']),
        'statusUrl' => trim($_POST['statusUrl']),
        'detailsUrl' => trim($_POST['detailsUrl']),
        'consumerKey' => trim($_POST['consumerKey']),
        'consumerSecret' => trim($_POST['consumerSecret']),
        'showSecrets' => isset($_POST['showSecrets']) ? 1 : 0
    ];

    $settings['operators'] = $_POST['operators'] ?? ['Mvola'];

    if (file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT))) {
        $success = 'Paramètres enregistrés avec succès';
    } else {
        $error = 'Erreur lors de l’enregistrement';
    }
}

/* =======================
   HELPERS
======================= */
function val($section, $key) {
    global $settings, $defaults;
    return !empty($settings[$section][$key])
        ? $settings[$section][$key]
        : ($defaults[$section][$key] ?? '');
}

function checked($op) {
    global $settings, $defaults;
    $ops = $settings['operators'] ?? $defaults['operators'];
    return in_array($op, $ops) ? 'checked' : '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Configuration Paiement</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
body{
    background:linear-gradient(135deg,#eef2ff,#f8fafc);
    font-family:'Segoe UI',sans-serif;
}
.card{
    border:none;
    border-radius:16px;
    box-shadow:0 10px 25px rgba(0,0,0,.08);
}
.section-title{
    font-weight:700;
    color:#4338ca;
}
.operator{
    display:flex;
    align-items:center;
    gap:10px;
    padding:10px 14px;
    border-radius:12px;
    background:#f1f5f9;
    margin-bottom:8px;
}
.operator i{
    font-size:22px;
}
.mvola i{color:#2563eb;}
.orange i{color:#f97316;}
.airtel i{color:#ef4444;}
</style>
</head>

<body class="p-4">

<div class="container">

<div class="card p-4">

<h4 class="mb-4 section-title">
<i class="bi bi-wallet2"></i> Paramètres de paiement
</h4>

<?php if ($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="post">

<!-- ================= GENERAL ================= -->
<h5 class="section-title mt-3"><i class="bi bi-gear"></i> Général</h5>

<div class="row g-3">
<div class="col-md-4">
<label class="form-label">Mode</label>
<select name="mode" class="form-select">
<option value="sandbox" <?= val('general','mode')==='sandbox'?'selected':'' ?>>Sandbox</option>
<option value="production" <?= val('general','mode')==='production'?'selected':'' ?>>Production</option>
</select>
</div>

<div class="col-md-4">
<label class="form-label">Devise</label>
<input class="form-control" name="currency" value="<?= val('general','currency') ?>">
</div>

<div class="col-md-4">
<label class="form-label">Montant minimal</label>
<input type="number" min="5000" class="form-control" name="amount" value="<?= val('general','amount') ?>">
</div>
</div>

<!-- ================= API ================= -->
<h5 class="section-title mt-4"><i class="bi bi-link-45deg"></i> API / URLs</h5>

<div class="mb-2">
    <label class="form-label">Initiation</label>
    <input class="form-control" name="initUrl" value="<?= val('api','initUrl') ?>" placeholder="Initiation">
</div>

<div class="mb-2">
    <label class="form-label">Status</label>
    <input class="form-control" name="statusUrl" value="<?= val('api','statusUrl') ?>" placeholder="Status">
</div>

<div class="mb-3">
    <label class="form-label">Détails</label>
    <input class="form-control" name="detailsUrl" value="<?= val('api','detailsUrl') ?>" placeholder="Détails">
</div>



<!-- ================= OPERATORS ================= -->
<h5 class="section-title mt-4"><i class="bi bi-phone"></i> Opérateurs</h5>

<label class="operator mvola">
<input type="checkbox" name="operators[]" value="Mvola" <?= checked('Mvola') ?>>
<i class="bi bi-phone-fill"></i> Mvola
</label>

<label class="operator orange">
<input type="checkbox" name="operators[]" value="Orange Money" <?= checked('Orange Money') ?>>
<i class="bi bi-cash-coin"></i> Orange Money
</label>

<label class="operator airtel">
<input type="checkbox" name="operators[]" value="Airtel Money" <?= checked('Airtel Money') ?>>
<i class="bi bi-sim"></i> Airtel Money
</label>

<!-- ================= SUBMIT ================= -->
<div class="mt-4 text-end">
<button class="btn btn-primary btn-lg px-4">
<i class="bi bi-save"></i> Enregistrer
</button>
</div>

</form>

</div>
</div>

<script>
function toggleSecrets(){
    const t = document.getElementById('showSecrets').checked ? 'text' : 'password';
    document.getElementById('ck').type = t;
    document.getElementById('cs').type = t;
}
</script>

</body>
</html>
