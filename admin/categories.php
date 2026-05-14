<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($nom)) {
            $_SESSION['message'] = "Le nom de la catégorie est requis";
            $_SESSION['message_type'] = 'danger';
        } else {
            global $db;
            $stmt = $db->prepare("INSERT INTO categories (nom, description) VALUES (?, ?)");
            $stmt->execute([$nom, $description]);
            
            $_SESSION['message'] = "Catégorie ajoutée avec succès";
            $_SESSION['message_type'] = 'success';
            header('Location: categories.php');
            exit;
        }
    } elseif (isset($_POST['update_category'])) {
        $id = intval($_POST['id']);
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($nom)) {
            $_SESSION['message'] = "Le nom de la catégorie est requis";
            $_SESSION['message_type'] = 'danger';
        } else {
            global $db;
            $stmt = $db->prepare("UPDATE categories SET nom = ?, description = ? WHERE id = ?");
            $stmt->execute([$nom, $description, $id]);
            
            $_SESSION['message'] = "Catégorie mise à jour avec succès";
            $_SESSION['message_type'] = 'success';
            header('Location: categories.php');
            exit;
        }
    } elseif (isset($_GET['delete'])) {
        $id = intval($_GET['delete']);
        
        // Vérifier si la catégorie est utilisée
        $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE categorie_id = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $_SESSION['message'] = "Impossible de supprimer : cette catégorie contient des produits";
            $_SESSION['message_type'] = 'danger';
        } else {
            $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            
            $_SESSION['message'] = "Catégorie supprimée avec succès";
            $_SESSION['message_type'] = 'success';
        }
        header('Location: categories.php');
        exit;
    }
}

// Récupérer toutes les catégories
$categories = $db->query("SELECT * FROM categories ORDER BY nom")->fetchAll();

require_once '../includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-tags"></i> Gestion des Catégories</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="fas fa-plus"></i> Ajouter une catégorie
        </button>
    </div>

    <!-- Modal d'ajout -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Ajouter une catégorie</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="nom" class="form-label">Nom de la catégorie</label>
                            <input type="text" class="form-control" id="nom" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="add_category" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Liste des catégories -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-list"></i> Liste des catégories
        </div>
        <div class="card-body">
            <?php if (empty($categories)): ?>
                <div class="alert alert-info">Aucune catégorie créée</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $categorie): ?>
                                <tr>
                                    <td><?= $categorie['id'] ?></td>
                                    <td><?= htmlspecialchars($categorie['nom']) ?></td>
                                    <td><?= htmlspecialchars($categorie['description']) ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editCategoryModal<?= $categorie['id'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="categories.php?delete=<?= $categorie['id'] ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?')">
                                            <i class="fas fa-trash"></i>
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
<!-- Modal d'édition -->
                                        <div class="modal fade " id="editCategoryModal<?= $categorie['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-primary text-white">
                                                        <h5 class="modal-title">Modifier catégorie</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="post">
                                                        <input type="hidden" name="id" value="<?= $categorie['id'] ?>">
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <label class="form-label">Nom</label>
                                                                <input type="text" class="form-control" name="nom" 
                                                                       value="<?= htmlspecialchars($categorie['nom']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Description</label>
                                                                <textarea class="form-control" name="description" rows="3"><?= 
                                                                    htmlspecialchars($categorie['description']) 
                                                                ?></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                            <button type="submit" name="update_category" class="btn btn-primary">Enregistrer</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
<?php require_once '../includes/footer.php'; ?>