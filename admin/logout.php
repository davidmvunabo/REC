<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Vérifier si l'admin est connecté
if (isAdminLoggedIn()) {
    adminLogout();
    $_SESSION['message'] = 'Vous avez été déconnecté avec succès';
    $_SESSION['message_type'] = 'success';
}

// Rediriger vers la page de login
header('Location: login.php');
exit;
?>