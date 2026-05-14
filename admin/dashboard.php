<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Vérifier si l'admin est connecté
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Récupérer les statistiques
global $db;
$stats = [
    'products' => $db->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'reservations' => $db->query("SELECT COUNT(*) FROM reservations")->fetchColumn(),
    'pending_reservations' => $db->query("SELECT COUNT(*) FROM reservations WHERE statut = 'en_attente'")->fetchColumn(),
    'users' => $db->query("SELECT COUNT(*) FROM users")->fetchColumn()
];

$pending_reservations = getPendingReservations();

require_once '../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-tachometer-alt"></i> Tableau de bord</h2>
    <p class="text-muted">Bienvenue, <?php echo $_SESSION['admin']['nom_complet']; ?></p>
    
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Produits</h6>
                            <h2 class="mb-0"><?php echo $stats['products']; ?></h2>
                        </div>
                        <i class="fas fa-microchip fa-3x"></i>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <a href="products.php" class="text-white">Voir détails <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Réservations</h6>
                            <h2 class="mb-0"><?php echo $stats['reservations']; ?></h2>
                        </div>
                        <i class="fas fa-shopping-cart fa-3x"></i>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <a href="reservation.php" class="text-white">Voir détails <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">En attente</h6>
                            <h2 class="mb-0"><?php echo $stats['pending_reservations']; ?></h2>
                        </div>
                        <i class="fas fa-clock fa-3x"></i>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <a href="reservation.php?statut=en_attente" class="text-white">Voir détails <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Clients</h6>
                            <h2 class="mb-0"><?php echo $stats['users']; ?></h2>
                        </div>
                        <i class="fas fa-users fa-3x"></i>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <a href="#" class="text-white">Voir détails <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-clock"></i> Réservations en attente
        </div>
        <div class="card-body">
            <?php if (empty($pending_reservations)): ?>
                <div class="alert alert-info">Aucune réservation en attente</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>N° Commande</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_reservations as $reservation): ?>
                                <tr>
                                    <td><?php echo $reservation['numero_commande']; ?></td>
                                    <td><?php echo htmlspecialchars($reservation['client_nom']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($reservation['date_reservation'])); ?></td>
                                    <td>
                                        <?php
                                        $stmt = $db->prepare("SELECT SUM(quantite * prix_unitaire) as total 
                                                             FROM reservation_details 
                                                             WHERE reservation_id = ?");
                                        $stmt->execute([$reservation['id']]);
                                        $total = $stmt->fetchColumn();
                                        echo number_format($total, 2, ',', ' ') . ' $';
                                        ?>
                                    </td>
                                    <td>
                                        <a href="reservation.php?action=view&id=<?php echo $reservation['id']; ?>" 
                                           class="btn btn-sm btn-primary" title="Voir">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>