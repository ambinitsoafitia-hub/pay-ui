<?php
/*
Plugin Name: Pay UI
Description: Interface d’administration Pay UI
Version: 1.0.0
Author: Pay Team
*/

if (!defined('ABS_PATH')) exit;

/*
|-----------------------------------------------------------------------
| Lien Configure
|-----------------------------------------------------------------------
*/
osc_add_hook(osc_plugin_path(__FILE__) . '_configure', function () {
    osc_redirect_to('http://localhost/pay-ui/');
});

/*
|-----------------------------------------------------------------------
| Page admin
|-----------------------------------------------------------------------
*/
osc_add_hook('admin_page_pay_ui_page', function () {
    $file = osc_plugin_path(__FILE__) . 'admin_page.php';
    if(file_exists($file)) {
        require_once $file;
    } else {
        echo '<p>Fichier admin_page.php introuvable !</p>';
    }
});

/*
|-----------------------------------------------------------------------
| Auto-reload des pages front-end
|-----------------------------------------------------------------------
*/
osc_add_hook('init', function() {
    $page = Params::getParam('page');
    $pages_path = osc_plugin_path(__FILE__) . 'pages/';

    // Vérifie si un fichier correspondant existe
    $file = $pages_path . $page . '.php';
    if(file_exists($file)) {
        // Supprime le cache de l’opcode PHP (si utilisé) pour forcer le rechargement
        if(function_exists('opcache_invalidate')) {
            opcache_invalidate($file, true);
        }
        // Charge le fichier à chaque requête
        require $file;
        exit; // stoppe le reste pour afficher seulement cette page
    }
});
