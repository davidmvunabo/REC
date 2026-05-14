<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Rediriger si déjà connecté
if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (adminLogin($username, $password)) {
        $_SESSION['message'] = 'Connexion réussie';
        $_SESSION['message_type'] = 'success';
        header('Location: dashboard.php');
        exit;
    } else {
        $_SESSION['message'] = 'Identifiants incorrects';
        $_SESSION['message_type'] = 'danger';
    }
}

require_once '../includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center">
                    <h4><i class="fas fa-lock"></i> Connexion Admin</h4>
                </div>
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label for="username" class="form-label">Nom d'utilisateur</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i> Se connecter
                            </button>
                        </div>
                        <!-- Ajoutez ceci avant la balise de fermeture du formulaire -->
                        <div class="mt-3 text-center">
                            <p>Pas encore de compte? <a href="register.php">Créer un compte admin</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>