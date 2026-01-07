<?php
/*************************************************
 * DEBUG (désactiver en production)
 *************************************************/
error_reporting(E_ALL);
ini_set('display_errors', 1);

/*************************************************
 * PHPMailer (installation manuelle)
 *************************************************/
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/*************************************************
 * TRAITEMENT AJAX : ENVOI EMAIL
 *************************************************/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['emailTo'], $_FILES['pdfFile'])) {

    header('Content-Type: application/json; charset=utf-8');

    try {
        $emailTo = filter_var($_POST['emailTo'], FILTER_VALIDATE_EMAIL);
        if (!$emailTo) {
            throw new Exception('Adresse email invalide');
        }

        if ($_FILES['pdfFile']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Erreur lors de l’envoi du PDF');
        }

        if (mime_content_type($_FILES['pdfFile']['tmp_name']) !== 'application/pdf') {
            throw new Exception('Le fichier doit être un PDF');
        }

        $mail = new PHPMailer(true);

        /* 🔐 SMTP GMAIL (APPLICATION PASSWORD) */
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ambinitsoafitia@gmail.com';          // 🔴 À MODIFIER
        $mail->Password   = 'zyjt txqj khrv wzrn';     // 🔴 À MODIFIER
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->CharSet = 'UTF-8';

        /* 📧 EMAIL */
        $mail->setFrom('ambinitsoafitia@gmail.com', 'Pay-UI');
        $mail->addAddress($emailTo);

        /* 📎 PDF */
        $mail->addAttachment($_FILES['pdfFile']['tmp_name'], 'confirmation_paiement.pdf');

        /* ✉️ CONTENU */
        $mail->isHTML(true);
        $mail->Subject = 'Confirmation de paiement';
        $mail->Body = '
            Bonjour,<br><br>
            Nous vous confirmons que votre <strong>paiement est validé</strong>.<br>
            Votre annonce est désormais <strong>mise en Premium</strong>.<br><br>
            Veuillez trouver en pièce jointe la confirmation officielle.<br><br>
            Cordialement,<br>
            <strong>Pay-UI</strong>
        ';

        $mail->send();

        echo json_encode([
            'status' => 'success',
            'message' => 'Email envoyé avec succès'
        ]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

/*************************************************
 * LOGO → BASE64 POUR PDF
 *************************************************/
$logoPath = __DIR__ . '/logos/hg.png';
$logoBase64 = file_exists($logoPath)
    ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
    : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Notification Client</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
body { background:#f4f6f9; }
.card {
    border-radius:16px;
    box-shadow:0 10px 25px rgba(0,0,0,.1);
}
.btn-icon {
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
}
</style>
</head>

<body>
<div class="container py-5">
<div class="row justify-content-center">
<div class="col-md-6">

<div class="card p-4">
<h4 class="text-center mb-4">📄 Notification Client</h4>

<div class="mb-3">
<label class="form-label">Détail du paiement</label>
<textarea id="paymentDetail" class="form-control" rows="4"
placeholder="Détail objectRéférence : 1852926"></textarea>
</div>

<button id="generatePDF" class="btn btn-danger btn-icon mb-4">
<i class="bi bi-file-earmark-pdf"></i> Générer le PDF
</button>

<hr>

<div class="mb-3">
<label class="form-label">Email du client</label>
<input type="email" id="emailTo" class="form-control">
</div>

<div class="mb-3">
<input type="file" id="pdfFile" class="form-control" accept="application/pdf">
</div>

<button id="sendEmail" class="btn btn-success btn-icon">
<i class="bi bi-envelope-fill"></i> Envoyer le PDF
</button>

<div id="alertBox" class="mt-3"></div>

</div>
</div>
</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
const { jsPDF } = window.jspdf;
const logoBase64 = "<?= $logoBase64 ?>";

function alertMsg(msg,type='info'){
document.getElementById('alertBox').innerHTML =
`<div class="alert alert-${type}">${msg}</div>`;
}

// 📄 PDF
document.getElementById('generatePDF').onclick = () => {
    const detail = paymentDetail.value.trim();
    if(!detail){ alertMsg("Veuillez saisir le détail","warning"); return; }
    if(!logoBase64){ alertMsg("Logo introuvable","danger"); return; }

    const pdf = new jsPDF();
    pdf.addImage(logoBase64,'PNG',10,10,50,20);
    pdf.setFontSize(14);
    pdf.text("Confirmation de paiement",10,40);
    pdf.setFontSize(12);
    pdf.text("Votre paiement est confirmé.",10,55);
    pdf.text("Votre annonce est maintenant PREMIUM.",10,65);
    pdf.text("Détail :",10,80);
    pdf.text(detail,10,90);
    pdf.text("Merci pour votre confiance.",10,120);
    pdf.save("confirmation_paiement.pdf");

    alertMsg("PDF généré avec succès","success");
};

// ✉️ EMAIL
document.getElementById('sendEmail').onclick = () => {
    const email = emailTo.value.trim();
    const file = pdfFile.files[0];

    if(!email || !file){
        alertMsg("Email et PDF requis","warning"); return;
    }

    const data = new FormData();
    data.append('emailTo',email);
    data.append('pdfFile',file);

    fetch(window.location.href, {
        method:'POST',
        body:data
    })
    .then(r=>r.json())
    .then(r=>{
        alertMsg(r.message, r.status==='success'?'success':'danger');
    })
    .catch(()=>{
        alertMsg("Erreur serveur","danger");
    });
};
</script>
</body>
</html>
