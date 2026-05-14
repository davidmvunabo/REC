<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Récupérer la liste des admins
global $db;
$admins = $db->query("SELECT id, username, email, nom_complet, created_at, is_active FROM admins ORDER BY created_at DESC")->fetchAll();

require_once '../includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-users-cog"></i> Gestion des Administrateurs</h2>
        <a href="register.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Ajouter un Admin
        </a>
    </div>

    <div class="card">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-list"></i> Liste des Administrateurs
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom d'utilisateur</th>
                            <th>Email</th>
                            <th>Nom complet</th>
                            <th>Date de création</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $admin): ?>
                            <tr>
                                <td><?php echo $admin['id']; ?></td>
                                <td><?php echo htmlspecialchars($admin['username']); ?></td>
                                <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                <td><?php echo htmlspecialchars($admin['nom_complet']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($admin['created_at'])); ?></td>
                                <td>
                                    <?php if ($admin['is_active']): ?>
                                        <span class="badge bg-success">Actif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($admin['id'] != $_SESSION['admin']['id']): ?>
                                        <a href="toggle_admin.php?id=<?php echo $admin['id']; ?>" 
                                           class="btn btn-sm btn-<?php echo $admin['is_active'] ? 'warning' : 'success'; ?>"
                                           title="<?php echo $admin['is_active'] ? 'Désactiver' : 'Activer'; ?>">
                                            <i class="fas fa-<?php echo $admin['is_active'] ? 'times' : 'check'; ?>"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>