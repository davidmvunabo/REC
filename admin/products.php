<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Traitement du formulaire d'ajout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    if (isset($_POST['add_product'])) {
            // [Votre code existant d'ajout de produit...]
        
        $errors = [];
        
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $prix = floatval($_POST['prix'] ?? 0);
        $quantite = intval($_POST['quantite'] ?? 0);
        $categorie_id = intval($_POST['categorie_id'] ?? 0);
        $reference = trim($_POST['reference'] ?? '');

        // Validation
        if (empty($nom)) $errors[] = "Le nom du produit est requis";
        if ($prix <= 0) $errors[] = "Le prix doit être supérieur à 0";
        if ($quantite < 0) $errors[] = "La quantité ne peut pas être négative";
        if (empty($reference)) $errors[] = "La référence est requise";

        // Gestion de l'image
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed)) {
                $errors[] = "Format d'image non supporté (seuls JPG, PNG, GIF sont autorisés)";
            } elseif ($_FILES['image']['size'] > 2000000) { // 2MB max
                $errors[] = "L'image est trop volumineuse (max 2MB)";
            } else {
                $image = uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], "../assets/images/products/" . $image);
            }
        }

    // Dans admin/products.php, remplacez la partie insertion par :
        if (empty($errors)) {
            try {
                global $db;
                
                // Si aucune catégorie n'est sélectionnée, utiliser NULL
                $categorie_id = ($categorie_id > 0) ? $categorie_id : null;
                
                $stmt = $db->prepare("INSERT INTO products 
                                    (nom, description, prix, quantite, categorie_id, reference, image) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $nom, 
                    $description, 
                    $prix, 
                    $quantite, 
                    $categorie_id, 
                    $reference, 
                    $image
                ]);
                
                $_SESSION['message'] = 'Produit ajouté avec succès';
                $_SESSION['message_type'] = 'success';
                header('Location: products.php');
                exit;
                
            } catch (PDOException $e) {
                // Supprimer l'image uploadée si l'insertion échoue
                if ($image && file_exists("../assets/images/products/" . $image)) {
                    unlink("../assets/images/products/" . $image);
                }
                
                $_SESSION['message'] = "Erreur lors de l'ajout du produit: " . $e->getMessage();
                $_SESSION['message_type'] = 'danger';
            }
        }
    }
    elseif (isset($_POST['update_product'])) {
        $id = intval($_POST['id']);
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $prix = floatval($_POST['prix'] ?? 0);
        $quantite = intval($_POST['quantite'] ?? 0);
        $categorie_id = intval($_POST['categorie_id'] ?? 0);
        $reference = trim($_POST['reference'] ?? '');

        // Validation
        $errors = [];
        if (empty($nom)) $errors[] = "Le nom est requis";
        if ($prix <= 0) $errors[] = "Le prix doit être positif";
        if (empty($reference)) $errors[] = "La référence est requise";

        // Gestion de l'image
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $image = uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], "../assets/images/products/" . $image);
                
                // Supprimer l'ancienne image si elle existe
                $oldImage = $db->query("SELECT image FROM products WHERE id = $id")->fetchColumn();
                if ($oldImage && file_exists("../assets/images/products/$oldImage")) {
                    unlink("../assets/images/products/$oldImage");
                }
            }
        }

        if (empty($errors)) {
            $sql = "UPDATE products SET 
                    nom = ?, description = ?, prix = ?, 
                    quantite = ?, categorie_id = ?, reference = ?" 
                    . ($image ? ", image = ?" : "") . 
                    " WHERE id = ?";
            
            $params = [$nom, $description, $prix, $quantite, $categorie_id, $reference];
            if ($image) $params[] = $image;
            $params[] = $id;
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            
            $_SESSION['message'] = 'Produit mis à jour avec succès';
            $_SESSION['message_type'] = 'success';
            header('Location: products.php');
            exit;
        }
    }


    elseif (isset($_GET['delete'])) {
        $id = intval($_GET['delete']);
        
        // Supprimer l'image associée
        $image = $db->query("SELECT image FROM products WHERE id = $id")->fetchColumn();
        if ($image && file_exists("../assets/images/products/$image")) {
            unlink("../assets/images/products/$image");
        }
        
        $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['message'] = 'Produit supprimé avec succès';
        $_SESSION['message_type'] = 'success';
        header('Location: products.php');
        exit;
    }
}

// Récupérer les produits et catégories
$products = $db->query("SELECT p.*, c.nom as categorie_nom 
                       FROM products p 
                       LEFT JOIN categories c ON p.categorie_id = c.id 
                       ORDER BY p.nom")->fetchAll();
$categories = $db->query("SELECT * FROM categories ORDER BY nom")->fetchAll();

require_once '../includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-microchip"></i> Gestion des produits</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="fas fa-plus"></i> Ajouter un produit
        </button>
    </div>

    <!-- Modal d'ajout de produit -->
    <div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Ajouter un nouveau produit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nom" class="form-label">Nom du produit</label>
                                    <input type="text" class="form-control" id="nom" name="nom" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="reference" class="form-label">Référence</label>
                                    <input type="text" class="form-control" id="reference" name="reference" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="prix" class="form-label">Prix ($)</label>
                                    <input type="number" step="0.01" min="0" class="form-control" id="prix" name="prix" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="quantite" class="form-label">Quantité en stock</label>
                                    <input type="number" min="0" class="form-control" id="quantite" name="quantite" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="categorie_id" class="form-label">Catégorie</label>
                                    <select class="form-select" id="categorie_id" name="categorie_id">
                                        <option value="0">-- Aucune catégorie --</option>
                                        <?php 
                                        $categories = $db->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
                                        foreach ($categories as $categorie): 
                                        ?>
                                            <option value="<?= $categorie['id'] ?>">
                                                <?= htmlspecialchars($categorie['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="image" class="form-label">Image du produit</label>
                                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                    <small class="text-muted">Formats acceptés: JPG, PNG, GIF (max 2MB)</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="add_product" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-list"></i> Liste des produits
        </div>
        <div class="card-body">
            <?php if (empty($products)): ?>
                <div class="alert alert-info">Aucun produit enregistré</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Référence</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td><?php echo htmlspecialchars($product['nom']); ?></td>
                                    <td><?php echo htmlspecialchars($product['reference']); ?></td>
                                    <td><?php echo htmlspecialchars($product['categorie_nom'] ?? 'Non catégorisé'); ?></td>
                                    <td><?php echo number_format($product['prix'], 2, ',', ' '); ?> $</td>
                                    <td>
                                        <span class="badge bg-<?php echo $product['quantite'] > 0 ? 'success' : 'danger'; ?>">
                                            <?php echo $product['quantite']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" 
                                           class="btn btn-sm btn-primary" title="Modifier">
                                            <i class="fas fa-edit" id="edit_id"></i>
                                        </a>
                                        <a href="products.php?action=delete&id=<?php echo $product['id']; ?>" 
                                           class="btn btn-sm btn-danger" title="Supprimer"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')">
                                            <i class="fas fa-trash-alt"></i>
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
<!-- Modal de modification -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Modifier produit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" enctype="multipart/form-data" id="editProductForm">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="update_product" value="1">
                <div class="modal-body">
                    <!-- Contenu identique au formulaire d'ajout, mais avec id="edit_xxx" -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_nom" class="form-label">Nom du produit</label>
                                <input type="text" class="form-control" id="edit_nom" name="nom" required>
                            </div>
                            <!-- Ajoutez tous les autres champs de la même manière -->
                        </div>
                        <div class="col-md-6">
                            <!-- Image actuelle -->
                            <div class="mb-3">
                                <label class="form-label">Image actuelle</label>
                                <img src="" id="edit_current_image" class="img-thumbnail mb-2" style="max-height: 150px;">
                                <input type="file" class="form-control" name="image">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Remplir le formulaire de modification
function fillEditForm(product) {
    document.getElementById('edit_id').value = product.id;
    document.getElementById('edit_nom').value = product.nom;
    // Remplir tous les autres champs...
    
    // Afficher l'image actuelle
    const img = document.getElementById('edit_current_image');
    if (product.image) {
        img.src = '../assets/images/products/' + product.image;
        img.style.display = 'block';
    } else {
        img.style.display = 'none';
    }
}

// Bouton Modifier
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const productId = this.dataset.id;
        fetch(`get_product.php?id=${productId}`)
            .then(response => response.json())
            .then(data => {
                fillEditForm(data);
                new bootstrap.Modal(document.getElementById('editProductModal')).show();
            });
    });
});
</script>
<?php require_once '../includes/footer.php'; ?>