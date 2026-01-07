<?php
//session_start();

$token = '';
$error = '';

// Si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['consumerKey'], $_POST['consumerSecret'], $_POST['apiUrl'])) {
    $consumerKey = $_POST['consumerKey'];
    $consumerSecret = $_POST['consumerSecret'];
    $apiUrl = $_POST['apiUrl'];

    if (empty($consumerKey) || empty($consumerSecret)) {
        $error = 'Consumer Key et Secret requis';
    } else {
        // Préparer la requête curl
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
        if (curl_errno($ch)) {
            $error = 'Erreur CURL : ' . curl_error($ch);
        } else {
            $data = json_decode($response, true);
            $token = $data['access_token'] ?? '';
            if ($token) {
                $_SESSION['mv_token'] = $token; // Stocker le token pour item.php
            } else {
                $error = 'Token non disponible';
            }
        }
        curl_close($ch);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mvola API Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
}
.card {
    border-radius: 1rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.btn-primary {
    background: linear-gradient(90deg, #007bff, #00c6ff);
    border: none;
}
.token-display {
    word-break: break-all;
}
.input-group-text {
    cursor: pointer;
}
</style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card p-4">
                <h3 class="mb-4 text-center">Mvola API Dashboard</h3>

                <form method="POST">
                    <!-- Consumer Key -->
                    <div class="mb-3">
                        <label for="consumerKey" class="form-label">Consumer Key</label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="consumerKey" id="consumerKey" placeholder="Entrez votre Consumer Key" value="<?php echo htmlspecialchars($_POST['consumerKey'] ?? '7Rh5DDeHBY37cG8dt2rUA8C9LNca'); ?>">
                            <span class="input-group-text" onclick="toggleVisibility('consumerKey', this)">
                                <i class="bi bi-eye"></i>
                            </span>
                        </div>
                    </div>

                    <!-- Consumer Secret -->
                    <div class="mb-3">
                        <label for="consumerSecret" class="form-label">Consumer Secret</label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="consumerSecret" id="consumerSecret" placeholder="Entrez votre Consumer Secret" value="<?php echo htmlspecialchars($_POST['consumerSecret'] ?? 'ZPR0rs3XlH3ATiUWyYZM0FiKp5ga'); ?>">
                            <span class="input-group-text" onclick="toggleVisibility('consumerSecret', this)">
                                <i class="bi bi-eye"></i>
                            </span>
                        </div>
                    </div>

                    <!-- URL de l'API -->
                    <div class="mb-3">
                        <label for="apiUrl" class="form-label">URL de l'API</label>
                        <input type="text" class="form-control" name="apiUrl" id="apiUrl" value="<?php echo htmlspecialchars($_POST['apiUrl'] ?? 'https://pre-api.mvola.mg/token'); ?>">
                    </div>

                    <!-- Bouton générer token -->
                    <div class="mb-3 text-center">
                        <button class="btn btn-primary" type="submit">Générer un nouveau token</button>
                    </div>

                    <!-- Affichage du token ou erreur -->
                    <div class="mb-3">
                        <label class="form-label">Token généré :</label>
                        <div class="alert alert-secondary token-display">
                            <?php 
                            if($token) echo htmlspecialchars($token); 
                            elseif($error) echo htmlspecialchars($error);
                            else echo 'Aucun token généré';
                            ?>
                        </div>
                    </div>

                    <!-- Méthode HTTP (affichage uniquement) -->
                    <div class="mb-3">
                        <label for="httpMethod" class="form-label">Méthode HTTP</label>
                        <input type="text" class="form-control" id="httpMethod" value="POST" disabled>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Fonction pour basculer la visibilité du mot de passe
function toggleVisibility(inputId, iconElement) {
    const input = document.getElementById(inputId);
    const icon = iconElement.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}
</script>
</body>
</html>
