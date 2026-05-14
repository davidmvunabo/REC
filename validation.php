<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    $_SESSION['message'] = 'Vous devez être connecté pour valider votre commande';
    $_SESSION['message_type'] = 'warning';
    header('Location: login.php?redirect=validation.php');
    exit;
}

// Vérifier si le panier n'est pas vide
if (empty($_SESSION['panier'])) {
    $_SESSION['message'] = 'Votre panier est vide';
    $_SESSION['message_type'] = 'warning';
    header('Location: catalogue.php');
    exit;
}

$cart = getCartContent();
$total = getCartTotal();

// Traitement du formulaire de validation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservation_id = createReservation($_SESSION['user']['id'], $cart);
    
    if ($reservation_id) {
        // Récupérer le numéro de commande
        global $db;
        $stmt = $db->prepare("SELECT numero_commande FROM reservations WHERE id = ?");
        $stmt->execute([$reservation_id]);
        $reservation = $stmt->fetch();
        
        // Envoyer un email de confirmation
        sendConfirmationEmail($_SESSION['user']['email'], $reservation_id, $reservation['numero_commande']);
        
        // Vider le panier
        unset($_SESSION['panier']);
        
        // Rediriger vers la page de confirmation
        $_SESSION['message'] = 'Votre réservation a bien été enregistrée (#' . $reservation['numero_commande'] . ')';
        $_SESSION['message_type'] = 'success';
        header('Location: facture.php?id=' . $reservation_id);
        exit;
    } else {
        $_SESSION['message'] = 'Une erreur est survenue lors de la validation de votre commande';
        $_SESSION['message_type'] = 'danger';
    }
}

require_once 'includes/header.php';
?>

<div class="container">
    <h2 class="my-4"><i class="fas fa-check-circle"></i> Validation de la commande</h2>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-shopping-cart"></i> Récapitulatif de votre commande
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($cart as $item): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0"><?php echo htmlspecialchars($item['product']['nom']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($item['product']['reference']); ?></small>
                                </div>
                                <span class="badge bg-primary rounded-pill">
                                    <?php echo $item['quantity']; ?> x <?php echo number_format($item['product']['prix'], 2, ',', ' '); ?> $
                                </span>
                            </li>
                        <?php endforeach; ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center bg-light">
                            <strong>Total</strong>
                            <strong><?php echo number_format($total, 2, ',', ' '); ?> $</strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-user"></i> Vos informations
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($_SESSION['user']['nom']); ?></h5>
                    <p class="card-text">
                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($_SESSION['user']['email']); ?><br>
                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($_SESSION['user']['telephone'] ?? 'Non renseigné'); ?>
                    </p>
                    <a href="profile.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-edit"></i> Modifier mes informations
                    </a>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-info-circle"></i> Informations importantes
                </div>
                <div class="card-body">
                    <p>Votre réservation sera traitée dans les plus brefs délais.</p>
                    <p>Vous recevrez un email de confirmation une fois votre réservation validée par notre équipe.</p>
                    <p>Vous devrez vous présenter en boutique pour finaliser votre achat.</p>
                </div>
            </div>
            
            <form method="post" class="mt-4">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-check"></i> Confirmer la commande
                    </button>
                    <a href="panier.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Retour au panier
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>