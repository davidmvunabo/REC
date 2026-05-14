<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['id'])) {
    $admin_id = intval($_GET['id']);
    
    // Empêcher de se désactiver soi-même
    if ($admin_id === $_SESSION['admin']['id']) {
        $_SESSION['message'] = "Vous ne pouvez pas modifier votre propre statut";
        $_SESSION['message_type'] = 'danger';
        header('Location: list_admins.php');
        exit;
    }

    global $db;
    
    // Récupérer le statut actuel
    $stmt = $db->prepare("SELECT is_active FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);
    $current_status = $stmt->fetchColumn();
    
    // Basculer le statut
    $new_status = $current_status ? 0 : 1;
    $stmt = $db->prepare("UPDATE admins SET is_active = ? WHERE id = ?");
    $stmt->execute([$new_status, $admin_id]);
    
    $_SESSION['message'] = "Statut de l'administrateur mis à jour";
    $_SESSION['message_type'] = 'success';
}

header('Location: list_admins.php');
exit;
?>