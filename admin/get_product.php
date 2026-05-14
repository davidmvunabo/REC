<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    exit;
}

$id = intval($_GET['id'] ?? 0);
$product = $db->query("SELECT * FROM products WHERE id = $id")->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($product);
?>