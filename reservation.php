<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Gestion des actions sur le panier
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'add':
            if (isset($_POST['product_id']) && isset($_POST['quantity'])) {
                $product_id = intval($_POST['product_id']);
                $quantity = intval($_POST['quantity']);
                
                // Vérifier si le produit existe et est en stock
                $product = getProduct($product_id);
                
                if ($product && $product['quantite'] > 0) {
                    // Limiter la quantité au stock disponible
                    $quantity = min($quantity, $product['quantite']);
                    addToCart($product_id, $quantity);
                    
                    $_SESSION['message'] = 'Produit ajouté au panier';
                    $_SESSION['message_type'] = 'success';
                } else {
                    $_SESSION['message'] = 'Produit indisponible';
                    $_SESSION['message_type'] = 'danger';
                }
            }
            break;
            
        case 'update':
            if (isset($_POST['product_id']) && isset($_POST['quantity'])) {
                updateCart($_POST['product_id'], $_POST['quantity']);
                $_SESSION['message'] = 'Panier mis à jour';
                $_SESSION['message_type'] = 'success';
            }
            break;
            
        case 'remove':
            if (isset($_GET['id'])) {
                removeFromCart($_GET['id']);
                $_SESSION['message'] = 'Produit retiré du panier';
                $_SESSION['message_type'] = 'success';
            }
            break;
            
        case 'clear':
            unset($_SESSION['panier']);
            $_SESSION['message'] = 'Panier vidé';
            $_SESSION['message_type'] = 'success';
            break;
    }
    
    // Redirection pour éviter la resoumission du formulaire
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'catalogue.php'));
    exit;
}

// Si aucune action, rediriger vers le catalogue
header('Location: catalogue.php');
exit;
?>