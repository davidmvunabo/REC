<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Vérification de l'authentification admin
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Gestion des actions
if (isset($_GET['action'])) {
    handleReservationAction();
}

// Récupération des réservations filtrées
$statut = $_GET['statut'] ?? null;
$reservations = getReservations($statut);

// Affichage de l'interface
displayReservationsInterface($reservations, $statut);

/**
 * Gère les actions sur les réservations
 */
function handleReservationAction() {
    global $db;
    
    $action = $_GET['action'];
    $reservationId = $_GET['id'] ?? null;

    switch ($action) {
        case 'view':
            if ($reservationId) {
                viewReservation($reservationId);
            }
            break;
            
        case 'validate':
            if ($reservationId) {
                validateReservation($reservationId);
                setFlashMessage('Réservation validée avec succès', 'success');
                redirect('reservation.php');
            }
            break;
            
        case 'reject':
            if ($reservationId && $_SERVER['REQUEST_METHOD'] === 'POST') {
                $notes = trim($_POST['notes'] ?? '');
                rejectReservation($reservationId, $notes);
                setFlashMessage('Réservation rejetée avec succès', 'success');
                redirect('reservation.php');
            }
            break;
    }
}

/**
 * Affiche l'interface des réservations
 */
function displayReservationsInterface($reservations, $currentStatus) {
    require_once '../includes/header.php';
    ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-shopping-cart"></i> Gestion des réservations</h2>
        
        <!-- Filtres -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-filter"></i> Filtres
            </div>
            <div class="card-body">
                <div class="btn-group" role="group">
                    <?php echo generateStatusFilterButtons($currentStatus); ?>
                </div>
            </div>
        </div>
        
        <!-- Liste des réservations -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-list"></i> Liste des réservations
            </div>
            <div class="card-body">
                <?php if (empty($reservations)): ?>
                    <div class="alert alert-info">Aucune réservation trouvée</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>N° Commande</th>
                                    <th>Client</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                    <th>Total</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservations as $reservation): ?>
                                    <tr>
                                        <td><?php echo $reservation['numero_commande']; ?></td>
                                        <td><?php echo htmlspecialchars($reservation['client_nom']); ?></td>
                                        <td><?php echo formatDate($reservation['date_reservation']); ?></td>
                                        <td><?php echo getStatusBadge($reservation['statut']); ?></td>
                                        <td><?php echo formatPrice(calculateReservationTotal($reservation['id'])); ?></td>
                                        <td>
                                            <?php echo generateActionButtons($reservation); ?>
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

    <?php
    require_once '../includes/footer.php';
}

/**
 * Fonctions helper
 */
function generateStatusFilterButtons($currentStatus) {
    $statuses = [
        '' => ['Toutes', 'primary'],
        'en_attente' => ['En attente', 'warning'],
        'validee' => ['Validées', 'success'],
        'rejetee' => ['Rejetées', 'danger']
    ];
    
    $buttons = '';
    foreach ($statuses as $status => [$label, $color]) {
        $active = $currentStatus === $status ? 'active' : '';
        $buttons .= sprintf(
            '<a href="reservation.php?statut=%s" class="btn btn-outline-%s %s">%s</a>',
            $status,
            $color,
            $active,
            $label
        );
    }
    return $buttons;
}

function generateActionButtons($reservation) {
    $buttons = sprintf(
        '<a href="reservation.php?action=view&id=%d" class="btn btn-sm btn-primary" title="Voir"><i class="fas fa-eye"></i></a>',
        $reservation['id']
    );
    
    if ($reservation['statut'] === 'en_attente') {
        $buttons .= sprintf(
            '<a href="reservation.php?action=validate&id=%d" class="btn btn-sm btn-success" title="Valider" onclick="return confirm(\'Valider cette réservation ?\')"><i class="fas fa-check"></i></a>',
            $reservation['id']
        );
        
        $buttons .= sprintf(
            '<button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal%d" title="Rejeter"><i class="fas fa-times"></i></button>',
            $reservation['id']
        );
        
        $buttons .= generateRejectModal($reservation);
    }
    
    return $buttons;
}

function generateRejectModal($reservation) {
    return sprintf(
        '<div class="modal fade" id="rejectModal%d" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">Rejeter la réservation #%s</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="post" action="reservation.php?action=reject&id=%d">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="notes%d" class="form-label">Motif du rejet</label>
                                <textarea class="form-control" id="notes%d" name="notes" rows="3" required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-danger">Confirmer le rejet</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>',
        $reservation['id'],
        $reservation['numero_commande'],
        $reservation['id'],
        $reservation['id'],
        $reservation['id']
    );
}

function getStatusBadge($status) {
    $statuses = [
        'en_attente' => ['En attente', 'warning'],
        'validee' => ['Validée', 'success'],
        'rejetee' => ['Rejetée', 'danger']
    ];
    
    [$label, $color] = $statuses[$status];
    return sprintf('<span class="badge bg-%s">%s</span>', $color, $label);
}

function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}

function formatPrice($amount) {
    return number_format($amount, 2, ',', ' ') . ' $';
}

function setFlashMessage($message, $type) {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

function redirect($url) {
    header("Location: $url");
    exit;
}