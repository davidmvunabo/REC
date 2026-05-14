<?php
require_once 'db.php';

/**
 * Récupère tous les produits
 */
function getProducts($categorie_id = null) {
    global $db;
    
    $sql = "SELECT p.*, c.nom as categorie_nom 
            FROM products p 
            LEFT JOIN categories c ON p.categorie_id = c.id";
    
    if ($categorie_id) {
        $sql .= " WHERE p.categorie_id = :categorie_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':categorie_id', $categorie_id, PDO::PARAM_INT);
    } else {
        $stmt = $db->prepare($sql);
    }
    
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupère un produit par son ID
 */
function getProduct($id) {
    global $db;
    
    $stmt = $db->prepare("SELECT p.*, c.nom as categorie_nom 
                         FROM products p 
                         LEFT JOIN categories c ON p.categorie_id = c.id 
                         WHERE p.id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch();
}

/**
 * Récupère toutes les catégories
 */
function getCategories() {
    global $db;
    
    $stmt = $db->query("SELECT * FROM categories ORDER BY nom");
    return $stmt->fetchAll();
}

/**
 * Ajoute un produit au panier
 */
function addToCart($product_id, $quantity = 1) {
    if (!isset($_SESSION['panier'])) {
        $_SESSION['panier'] = [];
    }
    
    if (isset($_SESSION['panier'][$product_id])) {
        $_SESSION['panier'][$product_id] += $quantity;
    } else {
        $_SESSION['panier'][$product_id] = $quantity;
    }
}

/**
 * Met à jour le panier
 */
function updateCart($product_id, $quantity) {
    if (isset($_SESSION['panier'][$product_id])) {
        if ($quantity <= 0) {
            unset($_SESSION['panier'][$product_id]);
        } else {
            $_SESSION['panier'][$product_id] = $quantity;
        }
    }
}

/**
 * Supprime un produit du panier
 */
function removeFromCart($product_id) {
    if (isset($_SESSION['panier'][$product_id])) {
        unset($_SESSION['panier'][$product_id]);
    }
}

/**
 * Récupère le contenu du panier avec les détails des produits
 */
function getCartContent() {
    if (empty($_SESSION['panier'])) {
        return [];
    }
    
    global $db;
    
    $ids = array_keys($_SESSION['panier']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    $stmt = $db->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();
    
    $cart = [];
    foreach ($products as $product) {
        $cart[] = [
            'product' => $product,
            'quantity' => $_SESSION['panier'][$product['id']],
            'total' => $product['prix'] * $_SESSION['panier'][$product['id']]
        ];
    }
    
    return $cart;
}

/**
 * Calcule le total du panier
 */
function getCartTotal() {
    $cart = getCartContent();
    $total = 0;
    
    foreach ($cart as $item) {
        $total += $item['total'];
    }
    
    return $total;
}

/**
 * Crée une réservation
 */
function createReservation($user_id, $cart) {
    global $db;
    
    try {
        $db->beginTransaction();
        
        // Générer un numéro de commande unique
        $numero_commande = 'CMD-' . date('Ymd') . '-' . strtoupper(uniqid());
        
        // Créer la réservation
        $stmt = $db->prepare("INSERT INTO reservations (user_id, numero_commande) VALUES (?, ?)");
        $stmt->execute([$user_id, $numero_commande]);
        $reservation_id = $db->lastInsertId();
        
        // Ajouter les détails de la réservation
        foreach ($cart as $item) {
            $stmt = $db->prepare("INSERT INTO reservation_details 
                                (reservation_id, product_id, quantite, prix_unitaire) 
                                VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $reservation_id,
                $item['product']['id'],
                $item['quantity'],
                $item['product']['prix']
            ]);
        }
        
        $db->commit();
        return $reservation_id;
    } catch (Exception $e) {
        $db->rollBack();
        return false;
    }
}

/**
 * Envoie un email de confirmation
 */
/**
 * Envoie un email de confirmation de réservation
 * 
 * @param string $email Email du destinataire
 * @param int $reservation_id ID de la réservation
 * @param string $numero_commande Numéro de commande
 * @return bool True si l'email a été envoyé avec succès
 */
function sendConfirmationEmail($email, $reservation_id, $numero_commande) {
    // Créer une instance de PHPMailer
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Configuration du serveur SMTP
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; // Utilise TLS
        $mail->Port       = MAIL_PORT;
        
        // Expéditeur
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        
        // Destinataire
        $mail->addAddress($email);
        
        // Contenu de l'email
        $mail->isHTML(true);
        $mail->Subject = 'Confirmation de votre réservation #' . $numero_commande;
        
        // Construction du message HTML
        $message = '
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <title>Confirmation de réservation</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #007bff; color: white; padding: 10px; text-align: center; }
                .content { padding: 20px; }
                .footer { margin-top: 20px; font-size: 0.9em; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2>' . APP_NAME . '</h2>
                </div>
                <div class="content">
                    <h3>Merci pour votre réservation !</h3>
                    <p>Votre réservation <strong>#' . $numero_commande . '</strong> a bien été enregistrée.</p>
                    <p>Nous vous contacterons dès qu\'elle sera validée par notre équipe.</p>
                    <p>Vous pouvez venir retirer vos articles à notre boutique aux horaires d\'ouverture :</p>
                    <p><strong>Adresse :</strong> 123 Rue des Composants, Ville</p>
                    <p><strong>Horaires :</strong> Lundi-Vendredi 9h-18h, Samedi 10h-16h</p>
                </div>
                <div class="footer">
                    <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                    <p>&copy; ' . date('Y') . ' ' . APP_NAME . '</p>
                </div>
            </div>
        </body>
        </html>';
        
        // Version texte du message (pour les clients email qui n'affichent pas le HTML)
        $message_text = "Merci pour votre réservation #$numero_commande\n\n";
        $message_text .= "Votre réservation a bien été enregistrée.\n";
        $message_text .= "Nous vous contacterons dès qu'elle sera validée par notre équipe.\n\n";
        $message_text .= "Vous pouvez venir retirer vos articles à notre boutique :\n";
        $message_text .= "Adresse : 123 Rue des Composants, Ville\n";
        $message_text .= "Horaires : Lundi-Vendredi 9h-18h, Samedi 10h-16h\n\n";
        $message_text .= APP_NAME . " - " . date('Y');
        
        $mail->Body = $message;
        $mail->AltBody = $message_text;
        
        // Envoi de l'email
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        // Journaliser l'erreur
        error_log("Erreur d'envoi d'email de confirmation: " . $mail->ErrorInfo);
        return false;
    }
}
// Fonctions admin
function adminLogin($username, $password) {
    global $db;
    
    $stmt = $db->prepare("SELECT * FROM admins WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password'])) {
        if ($admin['is_active']) {
            $_SESSION['admin'] = $admin;
            return true;
        } else {
            $_SESSION['message'] = "Ce compte est désactivé";
            $_SESSION['message_type'] = 'danger';
        }
    } else {
        $_SESSION['message'] = "Identifiants incorrects";
        $_SESSION['message_type'] = 'danger';
    }
    
    return false;
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin']);
}

function adminLogout() {
    unset($_SESSION['admin']);
    session_destroy();
}

function getPendingReservations() {
    global $db;
    
    $stmt = $db->query("SELECT r.*, u.nom as client_nom, u.email as client_email 
                        FROM reservations r 
                        JOIN users u ON r.user_id = u.id 
                        WHERE r.statut = 'en_attente' 
                        ORDER BY r.date_reservation DESC");
    return $stmt->fetchAll();
}
/**
 * Récupère les réservations avec filtrage optionnel par statut
 */
function getReservations($statut = null) {
    global $db;
    
    $sql = "SELECT r.*, u.nom as client_nom, u.email as client_email 
            FROM reservations r 
            JOIN users u ON r.user_id = u.id";
    
    if ($statut) {
        $sql .= " WHERE r.statut = :statut";
    }
    
    $sql .= " ORDER BY r.date_reservation DESC";
    
    $stmt = $db->prepare($sql);
    
    if ($statut) {
        $stmt->bindParam(':statut', $statut);
    }
    
    $stmt->execute();
    return $stmt->fetchAll();
}
/**
 * Calcule le total d'une réservation
 * @param int $reservationId ID de la réservation
 * @return float Montant total de la réservation
 */
function calculateReservationTotal($reservationId) {
    global $db;
    
    try {
        $stmt = $db->prepare("SELECT SUM(quantite * prix_unitaire) 
                            FROM reservation_details 
                            WHERE reservation_id = ?");
        $stmt->execute([$reservationId]);
        $total = $stmt->fetchColumn();
        
        return $total ? (float)$total : 0.00;
    } catch (PDOException $e) {
        error_log("Erreur calcul total réservation: " . $e->getMessage());
        return 0.00;
    }
}
/**
 * Envoie un email avec PHPMailer
 * @param string $to Email du destinataire
 * @param string $subject Sujet de l'email
 * @param string $body Corps du message (HTML)
 * @param bool $isHTML Si le message est au format HTML
 * @return bool True si l'email a été envoyé avec succès
 */
function sendEmail($to, $subject, $body, $isHTML = true) {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        // Expéditeur
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        
        // Destinataire
        if (is_array($to)) {
            foreach ($to as $email => $name) {
                $mail->addAddress($email, $name);
            }
        } else {
            $mail->addAddress($to);
        }

        // Contenu
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        
        if (!$isHTML) {
            $mail->AltBody = strip_tags($body);
        }

        // Envoi
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Erreur envoi email: " . $mail->ErrorInfo);
        return false;
    }
}
function updateReservationStatus($reservation_id, $status, $admin_id, $notes = '') {
    global $db;
    
    $stmt = $db->prepare("UPDATE reservations 
                          SET statut = ?, date_validation = NOW(), admin_id = ?, notes = ? 
                          WHERE id = ?");
    return $stmt->execute([$status, $admin_id, $notes, $reservation_id]);
}
/**
 * Valide une réservation
 */
function validateReservation($reservationId) {
    global $db;
    
    $stmt = $db->prepare("UPDATE reservations 
                         SET statut = 'validee', 
                             date_validation = NOW(), 
                             admin_id = ? 
                         WHERE id = ?");
    $stmt->execute([$_SESSION['admin']['id'], $reservationId]);
    
    // Envoyer un email de confirmation
    $reservation = $db->query("SELECT r.numero_commande, u.email, u.nom 
                              FROM reservations r
                              JOIN users u ON r.user_id = u.id
                              WHERE r.id = $reservationId")->fetch();
    
    if ($reservation) {
        $subject = "Réservation validée #" . $reservation['numero_commande'];
        $message = "Bonjour " . $reservation['nom'] . ",\n\n";
        $message .= "Votre réservation #" . $reservation['numero_commande'] . " a été validée.\n";
        $message .= "Vous pouvez maintenant venir retirer vos articles en boutique.\n\n";
        $message .= "Cordialement,\n" . APP_NAME;
        
        sendEmail($reservation['email'], $subject, $message);
    }
}

/**
 * Rejette une réservation
 */
function rejectReservation($reservationId, $notes) {
    global $db;
    
    $stmt = $db->prepare("UPDATE reservations 
                         SET statut = 'rejetee', 
                             date_validation = NOW(), 
                             admin_id = ?, 
                             notes = ? 
                         WHERE id = ?");
    $stmt->execute([$_SESSION['admin']['id'], $notes, $reservationId]);
    
    // Envoyer un email de notification
    $reservation = $db->query("SELECT r.numero_commande, u.email, u.nom 
                              FROM reservations r
                              JOIN users u ON r.user_id = u.id
                              WHERE r.id = $reservationId")->fetch();
    
    if ($reservation) {
        $subject = "Réservation rejetée #" . $reservation['numero_commande'];
        $message = "Bonjour " . $reservation['nom'] . ",\n\n";
        $message .= "Votre réservation #" . $reservation['numero_commande'] . " a été rejetée.\n";
        $message .= "Motif : " . $notes . "\n\n";
        $message .= "Pour toute question, veuillez nous contacter.\n\n";
        $message .= "Cordialement,\n" . APP_NAME;
        
        sendEmail($reservation['email'], $subject, $message);
    }
}

/**
 * Affiche les détails d'une réservation
 */
function viewReservation($reservationId) {
    global $db;
    
    // Récupérer la réservation
    $reservation = $db->query("SELECT r.*, u.nom as client_nom, u.email, u.telephone
                              FROM reservations r
                              JOIN users u ON r.user_id = u.id
                              WHERE r.id = $reservationId")->fetch();
    
    if (!$reservation) {
        header('Location: reservation.php');
        exit;
    }
    
    // Récupérer les articles de la réservation
    $items = $db->query("SELECT rd.*, p.nom as product_nom, p.reference
                        FROM reservation_details rd
                        JOIN products p ON rd.product_id = p.id
                        WHERE rd.reservation_id = $reservationId")->fetchAll();
    
    // Calculer le total
    $total = calculateReservationTotal($reservationId);
    
    require_once '../includes/header.php';
    ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-file-invoice"></i> Réservation #<?= $reservation['numero_commande'] ?></h2>
            <a href="reservation.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-info-circle"></i> Informations
                    </div>
                    <div class="card-body">
                        <p><strong>Statut :</strong> 
                            <span class="badge bg-<?= 
                                $reservation['statut'] === 'validee' ? 'success' : 
                                ($reservation['statut'] === 'rejetee' ? 'danger' : 'warning') 
                            ?>">
                                <?= ucfirst(str_replace('_', ' ', $reservation['statut'])) ?>
                            </span>
                        </p>
                        <p><strong>Date :</strong> <?= date('d/m/Y H:i', strtotime($reservation['date_reservation'])) ?></p>
                        <?php if ($reservation['date_validation']): ?>
                            <p><strong>Date validation :</strong> <?= date('d/m/Y H:i', strtotime($reservation['date_validation'])) ?></p>
                        <?php endif; ?>
                        <?php if ($reservation['notes']): ?>
                            <p><strong>Notes :</strong> <?= nl2br(htmlspecialchars($reservation['notes'])) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-user"></i> Client
                    </div>
                    <div class="card-body">
                        <p><strong>Nom :</strong> <?= htmlspecialchars($reservation['client_nom']) ?></p>
                        <p><strong>Email :</strong> <?= htmlspecialchars($reservation['email']) ?></p>
                        <?php if ($reservation['telephone']): ?>
                            <p><strong>Téléphone :</strong> <?= htmlspecialchars($reservation['telephone']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-list"></i> Articles
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Référence</th>
                                <th>Prix unitaire</th>
                                <th>Quantité</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['product_nom']) ?></td>
                                    <td><?= htmlspecialchars($item['reference']) ?></td>
                                    <td><?= number_format($item['prix_unitaire'], 2, ',', ' ') ?> $</td>
                                    <td><?= $item['quantite'] ?></td>
                                    <td><?= number_format($item['quantite'] * $item['prix_unitaire'], 2, ',', ' ') ?> $</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Total :</th>
                                <th><?= number_format($total, 2, ',', ' ') ?> $</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php
    require_once '../includes/footer.php';
    exit;
}
?>