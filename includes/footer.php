        </div> <!-- Fermeture du container principal -->

        <footer class="bg-gradient-primary text-white mt-5 py-5">
            <div class="container">
                <div class="row">
                    <div class="col-md-4 mb-4 mb-md-0">
                        <h5 class="mb-3"><i class="fas fa-microchip"></i> <?php echo APP_NAME; ?></h5>
                        <p class="text-white-50">Votre boutique en ligne de composants électroniques de qualité. Des produits innovants pour vos projets.</p>
                        <div class="d-flex gap-3 mt-4">
                            <a href="#" class="text-white-50 hover-lift">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="text-white-50 hover-lift">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="text-white-50 hover-lift">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" class="text-white-50 hover-lift">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4 mb-md-0">
                        <h5 class="mb-3">Liens rapides</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2"><a href="<?php echo APP_URL; ?>/catalogue.php" class="text-white-50 hover-lift">Catalogue</a></li>
                            <li class="mb-2"><a href="<?php echo APP_URL; ?>/contact.php" class="text-white-50 hover-lift">Contact</a></li>
                            <li class="mb-2"><a href="#" class="text-white-50 hover-lift">Conditions générales</a></li>
                            <li class="mb-2"><a href="#" class="text-white-50 hover-lift">Politique de confidentialité</a></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h5 class="mb-3">Contact</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2 text-white-50"><i class="fas fa-map-marker-alt me-2"></i> GOMA, Route ULPGL campus moise</li>
                            <li class="mb-2 text-white-50"><i class="fas fa-phone me-2"></i> +243 977-526-762</li>
                            <li class="mb-2 text-white-50"><i class="fas fa-envelope me-2"></i> <?php echo APP_EMAIL; ?></li>
                        </ul>
                    </div>
                </div>
                <hr class="my-4 opacity-50">
                <div class="text-center">
                    <p class="text-white-50">&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. Tous droits réservés.</p>
                </div>
            </div>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script src="<?php echo APP_URL; ?>/assets/js/script.js"></script>
    </body>
</html>