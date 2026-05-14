<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Gestion des actions sur le panier
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'update':
            if (isset($_POST['quantity']) && isset($_POST['product_id'])) {
                updateCart($_POST['product_id'], $_POST['quantity']);
                $_SESSION['message'] = 'Panier mis à jour avec succès';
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
            $_SESSION['message'] = 'Panier vidé avec succès';
            $_SESSION['message_type'] = 'success';
            break;
    }
    
    header('Location: panier.php');
    exit;
}

$cart = getCartContent();
$total = getCartTotal();

require_once 'includes/header.php';
?>

<div class="container">
    <h2 class="text-gradient my-4"><i class="fas fa-shopping-cart"></i> Votre panier</h2>
    
    <?php if (empty($cart)): ?>
        <div class="alert alert-info fade-in">
            Votre panier est vide. <a href="catalogue.php" class="alert-link">Parcourir le catalogue</a>
        </div>
    <?php else: ?>
        <div class="table-responsive mb-4">
            <table class="table table-bordered">
                <thead class="bg-gradient-primary text-white">
                    <tr>
                        <th>Produit</th>
                        <th>Prix unitaire</th>
                        <th>Quantité</th>
                        <th>Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart as $item): ?>
                        <tr class="fade-in">
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo APP_URL; ?>/assets/images/products/<?php echo $item['product']['image'] ?? 'default.png'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['product']['nom']); ?>" 
                                         width="60" class="me-3 cart-item-img">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($item['product']['nom']); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($item['product']['reference']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo number_format($item['product']['prix'], 2, ',', ' '); ?> $</td>
                            <td>
                                <form method="post" action="panier.php?action=update" class="d-flex">
                                    <input type="hidden" name="product_id" value="<?php echo $item['product']['id']; ?>">
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                           min="1" max="<?php echo $item['product']['quantite']; ?>" class="form-control form-control-sm" style="width: 70px;">
                                    <button type="submit" class="btn btn-sm btn-outline-primary ms-2">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </form>
                            </td>
                            <td><?php echo number_format($item['total'], 2, ',', ' '); ?> $</td>
                            <td>
                                <a href="panier.php?action=remove&id=<?php echo $item['product']['id']; ?>" 
                                   class="btn btn-sm btn-danger" title="Supprimer">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end"><strong>Total :</strong></td>
                        <td colspan="2" class="text-primary"><strong><?php echo number_format($total, 2, ',', ' '); ?> $</strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <div class="d-flex justify-content-between flex-wrap gap-3 mt-4">
            <a href="catalogue.php" class="btn btn-outline-primary hover-lift">
                <i class="fas fa-arrow-left"></i> Continuer vos achats
            </a>
            <div class="d-flex flex-wrap gap-3">
                <a href="panier.php?action=clear" class="btn btn-outline-danger hover-lift">
                    <i class="fas fa-trash"></i> Vider le panier
                </a>
            </div>
            <div class="d-grid gap-2 mt-4 mt-md-0">
                <?php if (isset($_SESSION['user'])): ?>
                    <a href="validation.php" class="btn btn-success hover-lift">
                        <i class="fas fa-check"></i> Valider la commande
                    </a>
                <?php else: ?>
                    <a href="login.php?from=panier" class="btn btn-primary hover-lift">
                        <i class="fas fa-sign-in-alt"></i> Se connecter pour commander
                    </a>
                    <p class="text-center">Pas encore de compte ? <a href="register.php?from=panier">S'inscrire</a></p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>