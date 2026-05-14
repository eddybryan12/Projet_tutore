<?php
/**
 * Liste des véhicules
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR];
require_once __DIR__ . '/../inclusion/en_tete.php';

// Vérifier que $pdo existe
global $pdo;
if (!isset($pdo)) {
    die("Erreur: Connexion à la base de données non établie.");
}

$page_title = "Liste des véhicules";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_statut = isset($_GET['statut']) ? nettoyerString($_GET['statut']) : null;
$filtre_carburant = isset($_GET['carburant']) ? nettoyerString($_GET['carburant']) : null;
$recherche = isset($_GET['recherche']) ? nettoyerString($_GET['recherche']) : null;

try {
    // Construction de la requête
    $sql = "SELECT v.*, 
            (SELECT COUNT(*) FROM missions WHERE vehicule_id = v.id AND statut = 'en cours') as missions_en_cours
            FROM vehicules v WHERE 1=1";
    $params = [];
    
    if ($filtre_statut) {
        $sql .= " AND v.statut = :statut";
        $params[':statut'] = $filtre_statut;
    }
    
    if ($filtre_carburant) {
        $sql .= " AND v.type_carburant = :carburant";
        $params[':carburant'] = $filtre_carburant;
    }
    
    if ($recherche) {
        $sql .= " AND (v.immatriculation LIKE :recherche OR v.marque LIKE :recherche OR v.modele LIKE :recherche)";
        $params[':recherche'] = "%$recherche%";
    }
    
    // Compter le total - Version corrigée
    $sqlCount = "SELECT COUNT(*) as total FROM vehicules v WHERE 1=1";
    $countParams = [];
    
    if ($filtre_statut) {
        $sqlCount .= " AND v.statut = :statut";
        $countParams[':statut'] = $filtre_statut;
    }
    
    if ($filtre_carburant) {
        $sqlCount .= " AND v.type_carburant = :carburant";
        $countParams[':carburant'] = $filtre_carburant;
    }
    
    if ($recherche) {
        $sqlCount .= " AND (v.immatriculation LIKE :recherche OR v.marque LIKE :recherche OR v.modele LIKE :recherche)";
        $countParams[':recherche'] = "%$recherche%";
    }
    
    $stmtCount = $pdo->prepare($sqlCount);
    foreach ($countParams as $key => $value) {
        $stmtCount->bindValue($key, $value);
    }
    $stmtCount->execute();
    $countResult = $stmtCount->fetch();
    $total = isset($countResult['total']) ? (int)$countResult['total'] : 0;
    
    // Récupérer les données
    $sql .= " ORDER BY v.date_creation DESC LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $vehicules = $stmt->fetchAll();
    
    // Statistiques - Version corrigée avec COALESCE
    $stmtStats = $pdo->query("SELECT 
        COALESCE(SUM(CASE WHEN statut = 'disponible' THEN 1 ELSE 0 END), 0) as disponibles,
        COALESCE(SUM(CASE WHEN statut = 'en mission' THEN 1 ELSE 0 END), 0) as en_mission,
        COALESCE(SUM(CASE WHEN statut = 'en maintenance' THEN 1 ELSE 0 END), 0) as en_maintenance,
        COALESCE(SUM(CASE WHEN statut = 'hors service' THEN 1 ELSE 0 END), 0) as hors_service,
        COUNT(*) as total
        FROM vehicules");
    $stats = $stmtStats->fetch();
    
    // S'assurer que toutes les clés existent
    if (!$stats) {
        $stats = [
            'disponibles' => 0,
            'en_mission' => 0,
            'en_maintenance' => 0,
            'hors_service' => 0,
            'total' => 0
        ];
    }
    
} catch (PDOException $e) {
    $vehicules = [];
    $total = 0;
    $stats = [
        'disponibles' => 0,
        'en_mission' => 0,
        'en_maintenance' => 0,
        'hors_service' => 0,
        'total' => 0
    ];
    $erreur_sql = "Erreur lors de la récupération des véhicules: " . $e->getMessage();
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo isset($stats['total']) ? $stats['total'] : 0; ?></div>
                        <div class="stat-label">Total véhicules</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #27ae60;">
                        <div class="stat-number"><?php echo isset($stats['disponibles']) ? $stats['disponibles'] : 0; ?></div>
                        <div class="stat-label">Disponibles</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #f39c12;">
                        <div class="stat-number"><?php echo isset($stats['en_mission']) ? $stats['en_mission'] : 0; ?></div>
                        <div class="stat-label">En mission</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #3498db;">
                        <div class="stat-number"><?php echo isset($stats['en_maintenance']) ? $stats['en_maintenance'] : 0; ?></div>
                        <div class="stat-label">En maintenance</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #e74c3c;">
                        <div class="stat-number"><?php echo isset($stats['hors_service']) ? $stats['hors_service'] : 0; ?></div>
                        <div class="stat-label">Hors service</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card">
                        <a href="exporter_pdf_vehicules.php" class="btn btn-danger btn-sm" style="margin-top: 10px;">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-car"></i> Liste des véhicules</h4>
                    <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                    <a href="ajouter_vehicule.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Nouveau véhicule
                    </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <input type="text" name="recherche" class="form-control" placeholder="Rechercher..." value="<?php echo htmlspecialchars($recherche ?? ''); ?>">
                            </div>
                            <div class="col-md-2">
                                <select name="statut" class="form-control">
                                    <option value="">Tous statuts</option>
                                    <option value="disponible" <?php echo $filtre_statut == 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                                    <option value="en mission" <?php echo $filtre_statut == 'en mission' ? 'selected' : ''; ?>>En mission</option>
                                    <option value="en maintenance" <?php echo $filtre_statut == 'en maintenance' ? 'selected' : ''; ?>>En maintenance</option>
                                    <option value="hors service" <?php echo $filtre_statut == 'hors service' ? 'selected' : ''; ?>>Hors service</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="carburant" class="form-control">
                                    <option value="">Tous carburants</option>
                                    <option value="Essence" <?php echo $filtre_carburant == 'Essence' ? 'selected' : ''; ?>>Essence</option>
                                    <option value="Diesel" <?php echo $filtre_carburant == 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                                    <option value="Electrique" <?php echo $filtre_carburant == 'Electrique' ? 'selected' : ''; ?>>Electrique</option>
                                    <option value="Hybride" <?php echo $filtre_carburant == 'Hybride' ? 'selected' : ''; ?>>Hybride</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Filtrer
                                </button>
                            </div>
                            <div class="col-md-3 text-end">
                                <a href="liste_vehicules.php" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i> Réinitialiser
                                </a>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($erreur_sql)): ?>
                        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
                    <?php endif; ?>
                    
                    <?php if (empty($vehicules)): ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> Aucun véhicule trouvé.
                            <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                            <a href="ajouter_vehicule.php" class="alert-link">Ajoutez votre premier véhicule</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                    <!-- Tableau -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>Immatriculation</th>
                                    <th>Marque / Modèle</th>
                                    <th>Année</th>
                                    <th>Carburant</th>
                                    <th>Kilométrage</th>
                                    <th>Statut</th>
                                    <th>Coût total</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicules as $vehicule): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($vehicule['photo'])): ?>
                                            <img src="<?php echo URL_BASE; ?>ressources/images/photos_vehicules/<?php echo $vehicule['photo']; ?>" 
                                                 style="width: 50px; height: 40px; object-fit: cover; border-radius: 5px;">
                                        <?php else: ?>
                                            <i class="fas fa-car fa-2x text-muted"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($vehicule['immatriculation']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']); ?></td>
                                    <td><?php echo $vehicule['annee']; ?></td>
                                    <td><?php echo $vehicule['type_carburant']; ?></td>
                                    <td><?php echo number_format($vehicule['kilometrage_actuel'], 0, ',', ' '); ?> km</td>
                                    <td>
                                        <?php
                                        $badgeClass = '';
                                        switch ($vehicule['statut']) {
                                            case 'disponible':
                                                $badgeClass = 'badge-success';
                                                break;
                                            case 'en mission':
                                                $badgeClass = 'badge-warning';
                                                break;
                                            case 'en maintenance':
                                                $badgeClass = 'badge-info';
                                                break;
                                            case 'hors service':
                                                $badgeClass = 'badge-danger';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo $vehicule['statut']; ?></span>
                                        <?php if (isset($vehicule['missions_en_cours']) && $vehicule['missions_en_cours'] > 0): ?>
                                            <br><small class="text-muted"><?php echo $vehicule['missions_en_cours']; ?> mission(s)</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo formaterCFA($vehicule['cout_total_calcule'] ?? 0); ?></td>
                                    <td>
                                        <a href="fiche_vehicule.php?id=<?php echo $vehicule['id']; ?>" class="btn btn-sm btn-info" title="Voir">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                                        <a href="modifier_vehicule.php?id=<?php echo $vehicule['id']; ?>" class="btn btn-sm btn-warning" title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="supprimer_vehicule.php?id=<?php echo $vehicule['id']; ?>" class="btn btn-sm btn-danger" title="Supprimer" onclick="return confirm('Supprimer ce véhicule ?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total > $limit): ?>
                    <nav>
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= ceil($total / $limit); $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&statut=<?php echo urlencode($filtre_statut ?? ''); ?>&carburant=<?php echo urlencode($filtre_carburant ?? ''); ?>&recherche=<?php echo urlencode($recherche ?? ''); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                    
                    <div class="mt-3 text-muted">
                        Total : <?php echo $total; ?> véhicule(s)
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>