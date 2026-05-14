<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Rediriger vers le dashboard si déjà connecté
if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Rediriger vers la page de login
header('Location: login.php');
exit;
?>