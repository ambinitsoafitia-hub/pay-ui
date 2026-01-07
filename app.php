<?php
if (!defined('OC_ADMIN')) exit;

$tab = $_GET['tab'] ?? 'dashboard';

require PAYUI_PATH . 'partials/header.php';
require PAYUI_PATH . 'partials/sidebar.php';

$pages_path = PAYUI_PATH . 'pages/';
$file = $pages_path . $tab . '.php';

if (file_exists($file)) {

    // Force reload si opcache actif
    if (function_exists('opcache_invalidate')) {
        opcache_invalidate($file, true);
    }

    require $file;

} else {
    echo "<h2>Page introuvable : {$tab}</h2>";
}

require PAYUI_PATH . 'partials/footer.php';
