<?php
/**
 * Restauration d'un élément supprimé (admin uniquement)
 * Note: Cette fonctionnalité nécessite une table de corbeille ou des logs détaillés
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = ROLE_ADMINISTRATEUR;
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Restauration d'éléments";

$message = '';
$erreur = '';

// Récupérer les logs de suppression récents
try {
    $sql = "SELECT l.*, u.nom, u.prenom 
            FROM logs_systeme l
            LEFT JOIN utilisateurs u ON l.utilisateur_id = u.id
            WHERE l.action LIKE '%Suppression%' 
            AND l.ancienne_valeur IS NOT NULL
            ORDER BY l.date_action DESC
            LIMIT 100";
    $stmt = $pdo->query($sql);
    $suppressions = $stmt->fetchAll();
} catch (PDOException $e) {
    $suppressions = [];
    $erreur = "Erreur lors de la récupération des éléments supprimés.";
}

// Restaurer un élément
if (isset($_GET['restaurer']) && isset($_GET['id'])) {
    $logId = (int)$_GET['id'];
    
    try {
        $sql = "SELECT * FROM logs_systeme WHERE id = :id AND action LIKE '%Suppression%'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $logId]);
        $log = $stmt->fetch();
        
        if ($log && $log['ancienne_valeur']) {
            $donnees = json_decode($log['ancienne_valeur'], true);
            $table = $log['table_concernee'];
            
            if ($donnees && $table) {
                // Construire la requête d'insertion
                $colonnes = implode(', ', array_keys($donnees));
                $valeurs = ':' . implode(', :', array_keys($donnees));
                
                $sqlInsert = "INSERT INTO $table ($colonnes) VALUES ($valeurs)";
                $stmtInsert = $pdo->prepare($sqlInsert);
                
                foreach ($donnees as $colonne => $valeur) {
                    $stmtInsert->bindValue(':' . $colonne, $valeur);
                }
                
                $stmtInsert->execute();
                
                journaliserAction($_SESSION['utilisateur']['id'], "Restauration d'un élément dans $table", $table, $donnees['id'] ?? null);
                
                $message = "Élément restauré avec succès.";
            } else {
                $erreur = "Impossible de restaurer: données manquantes.";
            }
        } else {
            $erreur = "Log non trouvé ou aucune donnée à restaurer.";
        }
    } catch (PDOException $e) {
        $erreur = "Erreur lors de la restauration: " . $e->getMessage();
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-trash-restore"></i> Restauration d'éléments supprimés</h4>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        Cette page permet de restaurer des éléments qui ont été supprimés récemment.
                        Seuls les 100 derniers éléments supprimés sont disponibles.
                    </div>
                    
                    <?php if (empty($suppressions)): ?>
                        <div class="alert alert-warning">Aucun élément supprimé trouvé dans les logs.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date de suppression</th>
                                        <th>Table</th>
                                        <th>Action</th>
                                        <th>Supprimé par</th>
                                        <th>Contenu</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($suppressions as $suppression): ?>
                                    <tr>
                                        <td><?php echo formaterDate($suppression['date_action'], true); ?></td>
                                        <td><?php echo htmlspecialchars($suppression['table_concernee'] ?: '-'); ?></td>
                                        <td><?php echo htmlspecialchars($suppression['action']); ?></td>
                                        <td>
                                            <?php if ($suppression['utilisateur_id']): ?>
                                                <?php echo htmlspecialchars($suppression['prenom'] . ' ' . $suppression['nom']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Système</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($suppression['ancienne_valeur']): ?>
                                                <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#modalData<?php echo $suppression['id']; ?>">
                                                    <i class="fas fa-eye"></i> Voir les données
                                                </button>
                                                
                                                <div class="modal fade" id="modalData<?php echo $suppression['id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog modal-lg">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Données supprimées</h5>
                                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <pre><?php 
                                                                    $data = json_decode($suppression['ancienne_valeur'], true);
                                                                    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                                                                ?></pre>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($suppression['ancienne_valeur']): ?>
                                            <a href="?restaurer=1&id=<?php echo $suppression['id']; ?>" 
                                               class="btn btn-success btn-sm"
                                               onclick="return confirm('Restaurer cet élément ?')">
                                                <i class="fas fa-undo"></i> Restaurer
                                            </a>
                                            <?php else: ?>
                                                <span class="text-muted">Non disponible</span>
                                            <?php endif; ?>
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
    </div>
</div>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>