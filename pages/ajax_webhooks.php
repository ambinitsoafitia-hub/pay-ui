<?php
// 🔥 Commencer directement PHP
error_reporting(E_ALL);
ini_set('display_errors',1);

// ====================== CONNEXION DB
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=osclass;charset=utf8mb4',
        'fitia','fitia123',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    echo json_encode(['success'=>false,'message'=>"Erreur DB: ".$e->getMessage()]);
    exit;
}

// ====================== CONFIG MVola
$Url_m_vHost = 'pre-api.mvola.mg';
$partnerND   = '0343500004';

// ====================== FONCTIONS
function getMvolaToken(){
    $consumerKey='7Rh5DDeHBY37cG8dt2rUA8C9LNca';
    $consumerSecret='ZPR0rs3XlH3ATiUWyYZM0FiKp5ga';

    $ch = curl_init('https://pre-api.mvola.mg/token');
    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic '.base64_encode($consumerKey.':'.$consumerSecret),
            'Content-Type: application/x-www-form-urlencoded'
        ],
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type'=>'client_credentials',
            'scope'=>'EXT_INT_MVOLA_SCOPE'
        ]),
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 10
    ]);

    $resp = curl_exec($ch);
    if($resp === false){
        $err = curl_error($ch);
        curl_close($ch);
        throw new Exception("Erreur cURL token: $err");
    }
    curl_close($ch);

    $data = json_decode($resp,true);
    if(json_last_error()!==JSON_ERROR_NONE){
        throw new Exception("Erreur JSON token: ".json_last_error_msg());
    }
    if(!isset($data['access_token'])){
        throw new Exception("Token manquant dans la réponse MVola");
    }
    return $data['access_token'];
}

function getTransactionFromAPI($objectRef, $token, $partnerND, $Url_m_vHost){
    $url = "https://$Url_m_vHost/mvola/mm/transactions/type/merchantpay/1.0.0/".urlencode($objectRef);

    $ch = curl_init();
    curl_setopt_array($ch,[
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $token",
            "Version: 1.0",
            "X-CorrelationID: ".uniqid('corr-'),
            "UserLanguage: FR",
            "UserAccountIdentifier: msisdn;$partnerND",
            "X-UserID: $partnerND",
            "Content-Type: application/json"
        ],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 10
    ]);

    $resp = curl_exec($ch);
    if($resp === false){
        $err = curl_error($ch);
        curl_close($ch);
        throw new Exception("Erreur cURL transaction: $err");
    }
    curl_close($ch);

    $decoded = json_decode($resp,true);
    if(json_last_error()!==JSON_ERROR_NONE){
        throw new Exception("Erreur JSON transaction: ".json_last_error_msg());
    }
    return $decoded;
}

// ====================== AJAX
if(isset($_POST['ajax_action'])){
    header('Content-Type: application/json; charset=utf-8');

    $objectRef = trim($_POST['objectReference'] ?? '');
    $action = $_POST['ajax_action'] ?? '';

    if(!$objectRef || !$action){
        echo json_encode(['success'=>false,'message'=>'ObjectReference ou action manquant']);
        exit;
    }

    try {
        // ----------------- ENREGISTRER
        if($action==='enregistrer'){
            try {
                $token = getMvolaToken();
                $detail = getTransactionFromAPI($objectRef, $token, $partnerND, $Url_m_vHost);
            } catch(Exception $e){
                // Fallback JSON si MVola indisponible
                $detail = [
                    'transactionReference' => $objectRef,
                    'status' => 'API unreachable',
                    'message' => $e->getMessage()
                ];
            }

            // Toujours enregistrer
            $stmt = $pdo->prepare("INSERT INTO oc_t_details (reponse3) VALUES (:r)");
            $stmt->execute([':r'=>json_encode($detail,JSON_UNESCAPED_UNICODE)]);

            echo json_encode([
                'success'=>true,
                'message'=>'Détail enregistré (API peut-être indisponible)',
                'data'=>$detail
            ]);
            exit;
        }

        // ----------------- VOIR DETAIL
        if($action==='voir'){
            try {
                $stmt = $pdo->query("SELECT reponse3 FROM oc_t_details ORDER BY id DESC LIMIT 50");
                $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

                $found = null;
                foreach($rows as $row){
                    $decoded = json_decode($row,true);
                    if(!$decoded) continue;

                    if( (isset($decoded['transactionReference']) && $decoded['transactionReference']===$objectRef)
                        || (isset($decoded['objectReference']) && $decoded['objectReference']===$objectRef) ){
                        $found = $decoded;
                        break;
                    }
                }

                if($found){
                    echo json_encode(['success'=>true,'data'=>$found]);
                } else {
                    echo json_encode(['success'=>false,'message'=>'Aucun détail trouvé pour cet ObjectReference']);
                }
            } catch(Exception $e){
                echo json_encode(['success'=>false,'message'=>'Erreur serveur : '.$e->getMessage()]);
            }
            exit;
        }

        echo json_encode(['success'=>false,'message'=>'Action inconnue']);
    } catch(Exception $e){
        echo json_encode(['success'=>false,'message'=>'Erreur serveur capturée : '.$e->getMessage()]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Transaction MVola</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
html, body {height:100%;margin:0;font-family:"Segoe UI", Roboto, Arial, sans-serif;background:#f4f6f9;}
.page-container {margin-left:0;padding:50px 20px;width:100%;}
.card {border-radius:16px;box-shadow:0 10px 25px rgba(0,0,0,.08);margin-bottom:30px;padding:30px;}
.raw {background:#f8f9fa;padding:15px;border:1px solid #ddd;white-space:pre-wrap;font-family:monospace;}
input.form-control {margin-top:15px;}
</style>
</head>
<body>

<div class="page-container">

    <!-- ENREGISTRER -->
    <div class="card">
        <h3>Enregistrer transaction</h3>
        <div class="row g-3 mt-3">
            <div class="col-md-8"><input type="text" id="objectReferenceSave" class="form-control" placeholder="ObjectReference"></div>
            <div class="col-md-4"><button id="btnEnregistrer" class="btn btn-success w-100">Enregistrer</button></div>
        </div>
    </div>

    <!-- VOIR DETAIL -->
    <div class="card" id="cardVoir">
        <h3>Voir détail transaction</h3>
        <div class="row g-3 mt-3">
            <div class="col-md-8"><input type="text" id="objectReferenceView" class="form-control" placeholder="ObjectReference"></div>
            <div class="col-md-4"><button id="btnVoir" class="btn btn-primary w-100">Voir détail</button></div>
        </div>
        <!-- container pour afficher le détail juste en dessous -->
        <div id="detailsContainer" class="mt-3"></div>
    </div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
function ajaxAction(objectRef,action){
    if(!objectRef){ alert('Veuillez saisir un ObjectReference'); return; }
    // On pointe explicitement vers le fichier webhooks.php
    $.post('pages/webhooks.php', {objectReference:objectRef, ajax_action:action}, function(res){
        if(res.success){
            if(action==='voir'){
                let html=`<div class="raw p-3 border rounded">
                    <strong>Détail ObjectReference: ${objectRef}</strong>
                    <pre>${JSON.stringify(res.data,null,2)}</pre>
                </div>`;
                $('#detailsContainer').html(html);
            } else if(action==='enregistrer'){
                alert(res.message);
            }
        } else {
            alert(res.message);
        }
    }, 'json').fail(function(xhr, status, error){
        console.log(xhr.responseText); // afficher l’erreur exacte dans la console
        alert('Erreur serveur : '+error);
    });
}

$('#btnEnregistrer').click(function(){ 
    ajaxAction($('#objectReferenceSave').val().trim(),'enregistrer'); 
});
$('#btnVoir').click(function(){ 
    ajaxAction($('#objectReferenceView').val().trim(),'voir'); 
});
</script>

</body>
</html>
