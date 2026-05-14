<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Traitement du formulaire de contact
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($nom)) {
        $errors[] = 'Le nom est requis';
    }
    
    if (empty($email)) {
        $errors[] = 'L\'email est requis';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'L\'email n\'est pas valide';
    }
    
    if (empty($message)) {
        $errors[] = 'Le message est requis';
    }
    
    // Si pas d'erreurs, envoyer l'email
    if (empty($errors)) {
        $to = APP_EMAIL;
        $subject = 'Nouveau message de contact de ' . $nom;
        $headers = "From: $email\r\n";
        $headers .= "Reply-To: $email\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        $email_body = "Vous avez reçu un nouveau message depuis le site " . APP_NAME . ":\n\n";
        $email_body .= "Nom: $nom\n";
        $email_body .= "Email: $email\n\n";
        $email_body .= "Message:\n$message\n";
        
        if (mail($to, $subject, $email_body, $headers)) {
            $_SESSION['message'] = 'Votre message a été envoyé avec succès';
            $_SESSION['message_type'] = 'success';
            header('Location: contact.php');
            exit;
        } else {
            $errors[] = 'Une erreur est survenue lors de l\'envoi du message';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card fade-in">
                <div class="card-header bg-gradient-primary text-white">
                    <h2><i class="fas fa-envelope"></i> Contactez-nous</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <h5><i class="fas fa-exclamation-triangle"></i> Erreurs :</h5>
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post">
                        <div class="mb-3">
                            <label for="nom" class="form-label">Votre nom</label>
                            <input type="text" class="form-control" id="nom" name="nom" 
                                   value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Votre email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Votre message</label>
                            <textarea class="form-control" id="message" name="message" rows="5" required><?php 
                                echo htmlspecialchars($_POST['message'] ?? ''); 
                            ?></textarea>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary hover-lift">
                                <i class="fas fa-paper-plane"></i> Envoyer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card mt-4 fade-in">
                <div class="card-header bg-gradient-primary text-white">
                    <h3><i class="fas fa-info-circle"></i> Informations de contact</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-4 mb-md-0">
                            <h4><i class="fas fa-map-marker-alt"></i> Adresse</h4>
                            <p class="text-muted">123 Rue des Composants<br>75000 Ville, France</p>
                        </div>
                        <div class="col-md-6">
                            <h4><i class="fas fa-clock"></i> Horaires</h4>
                            <p class="text-muted">Lundi - Vendredi : 9h - 18h<br>Samedi : 10h - 16h<br>Dimanche : Fermé</p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-6 mb-4 mb-md-0">
                            <h4><i class="fas fa-phone"></i> Téléphone</h4>
                            <p class="text-muted">+33 1 23 45 67 89</p>
                        </div>
                        <div class="col-md-6">
                            <h4><i class="fas fa-envelope"></i> Email</h4>
                            <p class="text-muted"><?php echo APP_EMAIL; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>