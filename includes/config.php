<?php
// Charger l'autoloader de Composer
require __DIR__ . '/../libs/vendor/autoload.php';
// Configuration de l'application
define('APP_NAME', 'REC ');
define('APP_URL', 'http://localhost/rec');
define('APP_EMAIL', 'rec@gmail.com');

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'boutique_electronique');
define('DB_USER', 'root');
define('DB_PASS', '');

// Configuration de l'email
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_USER', 'davidmvunabo470@gmail.com');
define('MAIL_PASS', 'nnjk irpg uhqm txrn');
define('MAIL_PORT', 587);
define('MAIL_FROM', 'RECTAIL SALE OF ELECTRONIC COMPONENTS');
define('MAIL_FROM_NAME', 'REC');

// Démarrer la session
session_start();

// Inclure les fonctions
require_once __DIR__ . '/functions.php';
?>