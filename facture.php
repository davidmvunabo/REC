<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    $_SESSION['message'] = 'Vous devez être connecté pour accéder à cette page';
    $_SESSION['message_type'] = 'warning';
    header('Location: login.php');
    exit;
}

// Vérifier l'ID de réservation
if (!isset($_GET['id'])) {
    $_SESSION['message'] = 'Aucune réservation spécifiée';
    $_SESSION['message_type'] = 'danger';
    header('Location: catalogue.php');
    exit;
}

// Récupérer la réservation
global $db;
$stmt = $db->prepare("SELECT r.*, u.nom as client_nom, u.email as client_email, u.telephone as client_telephone 
                      FROM reservations r 
                      JOIN users u ON r.user_id = u.id 
                      WHERE r.id = ? AND r.user_id = ?");
$stmt->execute([$_GET['id'], $_SESSION['user']['id']]);
$reservation = $stmt->fetch();

if (!$reservation) {
    $_SESSION['message'] = 'Réservation introuvable ou vous n\'y avez pas accès';
    $_SESSION['message_type'] = 'danger';
    header('Location: catalogue.php');
    exit;
}

// Récupérer les détails de la réservation
$stmt = $db->prepare("SELECT rd.*, p.nom as product_nom, p.reference as product_reference 
                      FROM reservation_details rd 
                      JOIN products p ON rd.product_id = p.id 
                      WHERE rd.reservation_id = ?");
$stmt->execute([$reservation['id']]);
$details = $stmt->fetchAll();

// Calculer le total
$total = 0;
foreach ($details as $detail) {
    $total += $detail['quantite'] * $detail['prix_unitaire'];
}

// Générer la facture au format PDF si demandé
if (isset($_GET['download'])) {
    require_once __DIR__ . '/libs/tcpdf/tcpdf.php';
    
    // Créer un nouveau document PDF
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Configurer le document
    $pdf->SetCreator(APP_NAME);
    $pdf->SetAuthor(APP_NAME);
    $pdf->SetTitle('Facture Proforma #' . $reservation['numero_commande']);
    $pdf->SetSubject('Facture Proforma');
    
    // Ajouter une page
    $pdf->AddPage();
    
    // Contenu HTML de la facture
    $html = '
    <h1 style="text-align:center;">Facture Proforma</h1>
    <table border="0" cellpadding="5">
        <tr>
            <td width="50%">
                <strong>' . APP_NAME . '</strong><br>
                123 Rue des Composants<br>
                Ville, Pays<br>
                Tél: +123 456 789<br>
                Email: ' . APP_EMAIL . '
            </td>
            <td width="50%" style="text-align:right;">
                <strong>Facture #' . $reservation['numero_commande'] . '</strong><br>
                Date: ' . date('d/m/Y', strtotime($reservation['date_reservation'])) . '<br><br>
                <strong>Client:</strong><br>
                ' . htmlspecialchars($reservation['client_nom']) . '<br>
                ' . htmlspecialchars($reservation['client_email']) . '<br>
                ' . htmlspecialchars($reservation['client_telephone']) . '
            </td>
        </tr>
    </table>
    
    <br><br>
    
    <table border="1" cellpadding="5">
        <thead>
            <tr style="background-color:#f8f9fa;">
                <th width="10%">Référence</th>
                <th width="45%">Produit</th>
                <th width="15%">Prix unitaire</th>
                <th width="10%">Quantité</th>
                <th width="20%">Total</th>
            </tr>
        </thead>
        <tbody>';
    
    foreach ($details as $detail) {
        $html .= '
            <tr>
                <td>' . htmlspecialchars($detail['product_reference']) . '</td>
                <td>' . htmlspecialchars($detail['product_nom']) . '</td>
                <td style="text-align:right;">' . number_format($detail['prix_unitaire'], 2, ',', ' ') . ' $</td>
                <td style="text-align:center;">' . $detail['quantite'] . '</td>
                <td style="text-align:right;">' . number_format($detail['quantite'] * $detail['prix_unitaire'], 2, ',', ' ') . ' $</td>
            </tr>';
    }
    
    $html .= '
            <tr>
                <td colspan="4" style="text-align:right;background-color:#f8f9fa;"><strong>Total:</strong></td>
                <td style="text-align:right;background-color:#f8f9fa;"><strong>' . number_format($total, 2, ',', ' ') . ' $</strong></td>
            </tr>
        </tbody>
    </table>
    
    <br><br>
    
    <div style="text-align:center;">
        <p>Cette facture proforma ne constitue pas une facture définitive.<br>
        Merci de vous présenter en boutique pour finaliser votre achat.</p>
        <p><strong>' . APP_NAME . '</strong></p>
    </div>';
    
    // Écrire le contenu HTML
    $pdf->writeHTML($html, true, false, true, false, '');
    
    // Générer et envoyer le PDF
    $pdf->Output('facture-proforma-' . $reservation['numero_commande'] . '.pdf', 'D');
    exit;
}

require_once 'includes/header.php';
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-file-invoice"></i> Facture Proforma #<?php echo $reservation['numero_commande']; ?></h2>
        <a href="facture.php?id=<?php echo $reservation['id']; ?>&download=1" class="btn btn-primary">
            <i class="fas fa-download"></i> Télécharger PDF
        </a>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-store"></i> <?php echo APP_NAME; ?>
                </div>
                <div class="card-body">
                    <p class="mb-0">
                        GOMA, Route ULPGL campus moise<br>
                        GOMA, RDC<br>
                        Tél: +243 977-526-762<br>
                        Email: <?php echo APP_EMAIL; ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-user"></i> Client
                </div>
                <div class="card-body">
                    <p class="mb-0">
                        <strong><?php echo htmlspecialchars($reservation['client_nom']); ?></strong><br>
                        <?php echo htmlspecialchars($reservation['client_email']); ?><br>
                        <?php echo htmlspecialchars($reservation['client_telephone']); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-info-circle"></i> Informations de la réservation
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <p><strong>Numéro de commande:</strong><br>
                    <?php echo $reservation['numero_commande']; ?></p>
                </div>
                <div class="col-md-4">
                    <p><strong>Date de réservation:</strong><br>
                    <?php echo date('d/m/Y H:i', strtotime($reservation['date_reservation'])); ?></p>
                </div>
                <div class="col-md-4">
                    <p><strong>Statut:</strong><br>
                    <?php 
                    $status = [
                        'en_attente' => '<span class="badge bg-warning">En attente</span>',
                        'validee' => '<span class="badge bg-success">Validée</span>',
                        'rejetee' => '<span class="badge bg-danger">Rejetée</span>'
                    ];
                    echo $status[$reservation['statut']];
                    ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="table-responsive mb-4">
        <table class="table table-bordered">
            <thead class="table-primary">
                <tr>
                    <th width="10%">Référence</th>
                    <th width="45%">Produit</th>
                    <th width="15%">Prix unitaire</th>
                    <th width="10%">Quantité</th>
                    <th width="20%">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $detail): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($detail['product_reference']); ?></td>
                        <td><?php echo htmlspecialchars($detail['product_nom']); ?></td>
                        <td class="text-end"><?php echo number_format($detail['prix_unitaire'], 2, ',', ' '); ?> $</td>
                        <td class="text-center"><?php echo $detail['quantite']; ?></td>
                        <td class="text-end"><?php echo number_format($detail['quantite'] * $detail['prix_unitaire'], 2, ',', ' '); ?> $</td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="4" class="text-end"><strong>Total:</strong></td>
                    <td class="text-end"><strong><?php echo number_format($total, 2, ',', ' '); ?> $</strong></td>
                </tr>
            </tbody>
        </table>
    </div>
    
    <div class="alert alert-info">
        <h5><i class="fas fa-info-circle"></i> Informations importantes</h5>
        <p>Cette facture proforma ne constitue pas une facture définitive. Merci de vous présenter en boutique pour finaliser votre achat.</p>
        <?php if ($reservation['statut'] === 'validee'): ?>
            <p>Votre réservation a été validée. Vous pouvez venir retirer vos articles à notre boutique.</p>
        <?php elseif ($reservation['statut'] === 'rejetee'): ?>
            <p>Votre réservation a été rejetée. <?php echo !empty($reservation['notes']) ? 'Motif: ' . htmlspecialchars($reservation['notes']) : ''; ?></p>
        <?php else: ?>
            <p>Votre réservation est en cours de traitement. Vous recevrez un email de confirmation une fois celle-ci validée.</p>
        <?php endif; ?>
    </div>
    
    <div class="d-flex justify-content-between">
        <a href="catalogue.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Retour au catalogue
        </a>
        <a href="facture.php?id=<?php echo $reservation['id']; ?>&download=1" class="btn btn-primary">
            <i class="fas fa-download"></i> Télécharger PDF
        </a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>