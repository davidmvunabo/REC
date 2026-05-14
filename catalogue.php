<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$categories = getCategories();
$products = getProducts();

// Filtrage par catégorie si spécifié
if (isset($_GET['categorie'])) {
    $products = getProducts($_GET['categorie']);
}

require_once 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card">
            <div class="card-header bg-gradient-primary text-white">
                <i class="fas fa-filter"></i> Filtres
            </div>
            <div class="card-body">
                <h5 class="card-title">Catégories</h5>
                <ul class="list-group">
                    <li class="list-group-item hover-lift">
                        <a href="catalogue.php">Toutes les catégories</a>
                    </li>
                    <?php foreach ($categories as $categorie): ?>
                        <li class="list-group-item hover-lift">
                            <a href="catalogue.php?categorie=<?php echo $categorie['id']; ?>">
                                <?php echo htmlspecialchars($categorie['nom']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
            <h2 class="text-gradient mb-0"><i class="fas fa-list"></i> Catalogue des produits</h2>
            <form class="d-flex" method="get" action="catalogue.php">
                <input class="form-control me-2" type="search" name="q" placeholder="Rechercher..." aria-label="Search">
                <button class="btn btn-outline-primary" type="submit">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>
        
        <div class="row">
            <?php if (empty($products)): ?>
                <div class="col-12">
                    <div class="alert alert-info fade-in">
                        Aucun produit trouvé.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 product-card fade-in">
                            <img src="<?php echo APP_URL; ?>/assets/images/products/<?php echo $product['image'] ?? 'default.png'; ?>" 
                                 class="card-img-top p-3 product-img" alt="<?php echo htmlspecialchars($product['nom']); ?>">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['nom']); ?></h5>
                                <p class="card-text text-muted"><?php echo htmlspecialchars($product['reference']); ?></p>
                                <p class="card-text"><?php echo substr(htmlspecialchars($product['description']), 0, 100); ?>...</p>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="h5 text-gradient"><?php echo number_format($product['prix'], 2, ',', ' '); ?> $</span>
                                    <span class="badge bg-<?php echo $product['quantite'] > 0 ? 'success' : 'danger'; ?>">
                                        <?php echo $product['quantite'] > 0 ? 'En stock' : 'Rupture'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-footer bg-white">
                                <form method="post" action="reservation.php?action=add">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <div class="input-group">
                                        <input type="number" name="quantity" class="form-control" value="1" min="1" max="<?php echo $product['quantite']; ?>">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-cart-plus"></i> Ajouter
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>