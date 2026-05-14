<?php
/**
 * Pied de page du site
 */
?>
        </div> <!-- Fin page-content -->
        
        <!-- Footer -->
        <footer class="footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo NOM_APPLICATION; ?> - Version <?php echo VERSION_APPLICATION; ?></p>
                    </div>
                    <div class="col-md-6 text-end">
                        <p class="mb-0">
                            <i class="fas fa-clock"></i> Dernier accès: <?php echo isset($_SESSION['utilisateur']['dernier_acces']) ? formaterDate($_SESSION['utilisateur']['dernier_acces'], true) : 'N/A'; ?>
                        </p>
                    </div>
                </div>
            </div>
        </footer>
    </div> <!-- Fin main-content -->
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?php echo URL_BASE; ?>ressources/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo URL_BASE; ?>ressources/js/alertes.js"></script>
    <script src="<?php echo URL_BASE; ?>ressources/js/fonctions_ajax.js"></script>
    
    <?php if (isset($inclure_graphiques) && $inclure_graphiques): ?>
    <script src="<?php echo URL_BASE; ?>ressources/js/graphiques.js"></script>
    <?php endif; ?>
    
    <!-- Toast container -->
    <div id="toast-container"></div>
    
    <script>
    // Mettre à jour l'heure du dernier accès périodiquement
    setInterval(function() {
        fetch('<?php echo URL_BASE; ?>api_interne/mettre_a_jour_dernier_acces.php')
            .catch(error => console.error('Erreur:', error));
    }, 60000);
    </script>
</body>
</html>
<?php
// Pas de balise de fermeture PHP pour éviter les espaces