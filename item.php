<?php
/*
 * Copyright 2014 Osclass
 * Copyright 2025 Osclass by OsclassPoint.com
 *
 * Osclass maintained & developed by OsclassPoint.com
 */

// ======== Déclaration de la fonction MVola token =======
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

// Token MVola frais
$mvToken = getMvolaToken();

// ======== AJAX SAVE TRANSACTION DANS JSON ET MYSQL =======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $input = json_decode(file_get_contents('php://input'), true);

if (isset($input['__save_mvola_response'])) {
    header('Content-Type: application/json');

    $decoded = $input['api_response'] ?? null;
    if (!$decoded) {
        echo json_encode(['success' => false, 'message' => 'Réponse API invalide']);
        exit;
    }

    // --- JSON file save (optionnel) ---
    $jsonFile = __DIR__ . '/transactions.json';
    $data = [];
    if (file_exists($jsonFile)) {
        $data = json_decode(file_get_contents($jsonFile), true);
        if (!is_array($data)) $data = [];
    }
    $decoded['saved_at'] = date('Y-m-d H:i:s');
    $decoded['numero'] = $input['phone'] ?? null; // ajouter numéro dans JSON
    $data[] = $decoded;
    file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

    // --- MySQL ---
    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=osclass;charset=utf8mb4',
            'fitia',
            'fitia123',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
        );

        $user_id = $input['user_id'] ?? osc_logged_user_id();
        $item_id = $input['item_id'] ?? osc_item_id();
        $amount  = $input['amount'] ?? $decoded['amount'] ?? null;
        $phone   = $input['phone'] ?? null; // Numéro saisi

        $stmt = $pdo->prepare("
            INSERT INTO oc_t_pay_transactions (user_id, item_id, amount, phone, response, created_at)
            VALUES (:user_id, :item_id, :amount, :phone, :response, NOW())
        ");
        $stmt->execute([
            ':user_id'  => $user_id,
            ':item_id'  => $item_id,
            ':amount'   => $amount,
            ':phone'    => $phone,
            ':response' => json_encode($decoded, JSON_UNESCAPED_UNICODE)
        ]);

        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

    exit;
}

}

// ======== CODE PAR DÉFAUT ITEM =======
if( osc_item_is_spam() || osc_premium_is_spam() ) {
    osc_add_hook('header','sigma_nofollow_construct');
} else {
    osc_add_hook('header','sigma_follow_construct');
}

osc_enqueue_style('fancybox', 'https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.css');
osc_enqueue_script('jquery-validate');

sigma_add_body_class('item');
osc_add_hook('after-main','sidebar');
function sidebar(){
    osc_current_web_theme_path('item-sidebar.php');
}

$location = [];
if( osc_item_city_area() !== '' ) { $location[] = osc_item_city_area(); }
if( osc_item_city() !== '' ) { $location[] = osc_item_city(); }
if( osc_item_region() !== '' ) { $location[] = osc_item_region(); }
if( osc_item_country() !== '' ) { $location[] = osc_item_country(); }

osc_current_web_theme_path('header.php');
?>

<style>
/* ===== Modal choix mode de paiement ===== */
.payment-choice-modal {
    width: 480px;
    padding: 30px;
    background: #ffffff;
    border-radius: 18px;
    text-align: center;
    font-family: Arial, sans-serif;
}

.payment-choice-modal h2 {
    margin-bottom: 25px;
    font-size: 22px;
    color: #333;
}

.payment-methods {
    display: flex;
    justify-content: space-between;
    gap: 15px;
}

.payment-card {
    flex: 1;
    background: #f8f8f8;
    border-radius: 15px;
    padding: 20px 10px;
    cursor: pointer;
    transition: all 0.25s ease;
    border: 2px solid transparent;
}

.payment-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    border-color: #ddd;
}

.payment-card img {
    width: 70px;
    height: auto;
    margin-bottom: 12px;
}

.payment-card span {
    display: block;
    font-weight: bold;
    color: #444;
    font-size: 14px;
}

/* Responsive */
@media (max-width: 520px) {
    .payment-choice-modal {
        width: 100%;
        padding: 20px;
    }

    .payment-methods {
        flex-direction: column;
    }
}
</style>


<?php osc_run_hook('item_top'); ?>

<div id="item-content">
    <h1><?php echo osc_item_title(); ?></h1>
    <?php osc_run_hook('item_title'); ?>

    <?php if(osc_price_enabled_at_items() && osc_item_category_price_enabled()) { ?>
        <div class="price price-alt isMobile"><?php echo osc_item_formated_price(); ?></div>
    <?php } ?>

    <div class="item-header">
        <?php if(count($location) > 0) { ?>
            <ul id="item_location">
                <li><strong><?php _e("Location", 'sigma'); ?>:</strong> <?php echo implode(', ', $location); ?></li>
            </ul>
        <?php } ?>
    </div>

    <?php if( osc_images_enabled_at_items() && osc_count_item_resources() > 0 ) { ?>
        <div class="item-photos">
            <a href="javascript:;" data-fancybox-trigger="gallery" class="main-photo" title="<?php _e('Image', 'sigma'); ?> 1 / <?php echo osc_count_item_resources();?>">
                <img src="<?php echo osc_resource_url(); ?>" alt="<?php echo osc_item_title(); ?>" title="<?php echo osc_item_title(); ?>" />
            </a>
            <div class="thumbs">
                <?php $i=0; while(osc_has_item_resources()) { ?>
                    <a href="<?php echo osc_resource_url(); ?>" data-fancybox="gallery" class="fancybox" title="<?php _e('Image', 'sigma'); ?> <?php echo $i+1;?> / <?php echo osc_count_item_resources();?>">
                        <img src="<?php echo osc_resource_thumbnail_url(); ?>" width="75" alt="<?php echo osc_item_title(); ?>" title="<?php echo osc_item_title(); ?>" />
                    </a>
                <?php $i++; } ?>
            </div>
        </div>
    <?php } ?>

    <?php osc_run_hook('item_images'); ?>

    <div id="description">
        <div class="desc"><?php echo osc_item_description(); ?></div>
        <?php osc_run_hook('item_description_after'); ?>

        <p class="contact_button" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <a href="#contact-in" class="isDesktop isTablet btn btn-secondary"><?php _e('Contact seller', 'sigma'); ?></a>

            <?php if(!osc_item_send_friend_form_disabled()) { ?>
                <a href="<?php echo osc_item_send_friend_url(); ?>" rel="nofollow" class="btn btn-secondary"><?php _e('Share', 'sigma'); ?></a>
            <?php } ?>

            <?php if(osc_is_web_user_logged_in() && osc_logged_user_id()==osc_item_user_id()) { ?>
                <button class="btn btn-secondary" id="btn-premium"><?php _e('Mettre en premium', 'sigma'); ?></button>
                <button class="btn btn-secondary" id="btn-bump"><?php _e('Remonter l\'annonce', 'sigma'); ?></button>
            <?php } ?>
        </p>

        <!-- Modal choix mode de paiement -->
<div id="payment-choice-modal" class="payment-choice-modal" style="display:none;">
    <h2>Choisir un mode de paiement</h2>

    <div class="payment-methods">
        <div class="payment-card choose-payment" data-target="#pay-modal">
            <img src="<?php echo osc_current_web_theme_url(); ?>mvola.png" alt="MVola">
            <span>MVola</span>
        </div>

        <div class="payment-card choose-payment" data-target="#orange-modal">
            <img src="<?php echo osc_current_web_theme_url(); ?>orange.png" alt="Orange Money">
            <span>Orange Money</span>
        </div>

        <div class="payment-card choose-payment" data-target="#airtel-modal">
            <img src="<?php echo osc_current_web_theme_url(); ?>airtel.png" alt="Airtel Money">
            <span>Airtel Money</span>
        </div>
    </div>
</div>

<!-- Modal Orange Money -->
<div id="orange-modal" style="display:none; width:500px; padding:30px; background:#fff; border-radius:15px;">
    <h2 style="text-align:center;">Paiement Orange Money</h2>

    <form style="display:flex; flex-direction:column; gap:15px;">
        <label>Montant (Ar)</label>
        <input type="text" placeholder="Ex: 5000">

        <label>Numéro Orange Money</label>
        <input type="text" placeholder="032XXXXXXXX">

        <button type="button" class="btn btn-warning">
            Payer avec Orange Money
        </button>
    </form>
</div>

<!-- Modal Airtel Money -->
<div id="airtel-modal" style="display:none; width:500px; padding:30px; background:#fff; border-radius:15px;">
    <h2 style="text-align:center;">Paiement Airtel Money</h2>

    <form style="display:flex; flex-direction:column; gap:15px;">
        <label>Montant (Ar)</label>
        <input type="text" placeholder="Ex: 5000">

        <label>Numéro Airtel Money</label>
        <input type="text" placeholder="033XXXXXXXX">

        <button type="button" class="btn btn-danger">
            Payer avec Airtel Money
        </button>
    </form>
</div>


        <!-- Modal Mvola -->
        <div id="pay-modal" style="display:none; width:500px; padding:30px; background:#fefefe; border-radius:15px; box-shadow:0 10px 30px rgba(0,0,0,0.3); font-family:Arial, sans-serif; overflow:auto;">
            <h2 style="margin-top:0; font-size:24px; text-align:center; color:#333;">Paiement Mvola</h2>
            <form id="mv-payment-form" style="display:flex; flex-direction:column; gap:15px;">
                <input type="hidden" name="item_id" value="<?php echo osc_item_id(); ?>">
                <input type="hidden" name="user_id" value="<?php echo osc_logged_user_id(); ?>">

                <label style="font-weight:bold; color:#555;">Montant (Ar):</label>
                <input type="text" id="amount" placeholder="Ex: 5000" style="padding:10px; border:1px solid #ccc; border-radius:10px; font-size:16px;">

                <label style="font-weight:bold; color:#555;">Numéro Mvola:</label>
                <input type="text" id="phone" placeholder="034XXXXXXXX" style="padding:10px; border:1px solid #ccc; border-radius:10px; font-size:16px;">   

                <button type="button" id="pay-button" class="btn btn-primary" style="padding:12px 28px; border-radius:50px;">Payer</button>
            </form>
            <div id="payment-response" style="margin-top:15px; text-align:center; font-weight:bold;"></div>
        </div>

        <script>
        $(document).ready(function(){
            // Ouvrir le modal
           $('#btn-premium, #btn-bump').on('click', function(){
        $.fancybox.open({
            src  : '#payment-choice-modal',
            type : 'inline',
            opts : { smallBtn: true }
        });
    });

    $('.choose-payment').on('click', function(){
        var targetModal = $(this).data('target');

              $.fancybox.close();

        setTimeout(function(){
            $.fancybox.open({
                src  : targetModal,
                type : 'inline',
                opts : { smallBtn: true }
            });
        }, 250);
    });

});

            // Envoyer paiement
      $('#pay-button').on('click', function(){
    var amount = $('#amount').val();
    var phone  = $('#phone').val(); // Numéro saisi
    var token  = '<?php echo $mvToken; ?>';
    var now    = new Date().toISOString();

    if(!amount || !phone){
        alert('Veuillez remplir le montant et le numéro.');
        return;
    }

    $.ajax({
        url: 'https://pre-api.mvola.mg/mvola/mm/transactions/type/merchantpay/1.0.0/',
        method: 'POST',
        headers: {
            'Authorization': 'Bearer ' + token,
            'Version': '1.0',
            'X-CorrelationID': 'c028cbab-feb7-431c-b750-29893ad71606',
            'UserLanguage': 'FR',
            'UserAccountIdentifier': 'msisdn;0343500004',
            'Content-Type': 'application/json',
            'Accept-Charset': 'utf-8',
            'X-Callback-URL': 'https://fastapi-slev.onrender.com/debug'
        },
        data: JSON.stringify({
            "amount": amount,
            "currency": "Ar",
            "descriptionText": "Paiement annonce <?php echo osc_item_id(); ?>",
            "requestingOrganisationTransactionReference": "REF_<?php echo time(); ?>",
            "requestDate": now,
            "originalTransactionReference": "ORIG_<?php echo time(); ?>",
            "debitParty":[{"key":"msisdn","value": phone}],
            "creditParty":[{"key":"msisdn","value":"0343500003"}],
            "metadata":[
                {"key":"partnerName","value":"MVola"},
                {"key":"fc","value":"USD"},
                {"key":"amountFc","value":"1"}
            ]
        }),
        success: function(res){
            // Envoyer aussi le numéro saisi au serveur
            $.ajax({
                url: window.location.href,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    __save_mvola_response: 1,
                    api_response: res,
                    phone: phone,   // <-- numéro ajouté
                    amount: amount  // <-- montant ajouté
                }),
                success: function(resp){
                    if(resp.success){
                        $('#payment-response').text('Paiement envoyé');
                    } else {
                        $('#payment-response').text('Erreur d\'enregistrement de paiement');
                        console.error(resp.message);
                    }
                },
                error: function(){
                    $('#payment-response').text('Erreur serveur');
                }
            });
        },
        error: function(){
            $('#payment-response').text('Erreur ou token invalide');
        }
    });
});

        </script>

    </div>
</div>

<?php osc_run_hook('item_bottom'); ?>
<?php osc_current_web_theme_path('footer.php'); ?>

