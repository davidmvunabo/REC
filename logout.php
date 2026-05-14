<?php
// Initialisation de la session
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Détruire toutes les données de session
$_SESSION = array();

// Si vous voulez détruire complètement la session, effacez également
// le cookie de session.
// Note : cela détruira la session et pas seulement les données de session !
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Finalement, détruire la session
session_destroy();

// Rediriger vers la page d'accueil avec un message de déconnexion
$_SESSION['message'] = "Vous avez été déconnecté avec succès.";
$_SESSION['message_type'] = 'success';
header('Location: index.php');
exit;
?>