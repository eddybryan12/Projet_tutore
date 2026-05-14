<?php
/**
 * Barre latérale réutilisable
 * Utilisé pour afficher des informations contextuelles sur les pages
 */
?>

<div class="sidebar-right">
    <div class="sidebar-card">
        <h5><i class="fas fa-chart-line"></i> Statistiques rapides</h5>
        <div class="stats-mini">
            <div class="stat-item">
                <span class="stat-value" id="stat-vehicules">-</span>
                <span class="stat-label">Véhicules</span>
            </div>
            <div class="stat-item">
                <span class="stat-value" id="stat-conducteurs">-</span>
                <span class="stat-label">Conducteurs</span>
            </div>
            <div class="stat-item">
                <span class="stat-value" id="stat-missions">-</span>
                <span class="stat-label">Missions en cours</span>
            </div>
        </div>
    </div>
    
    <div class="sidebar-card">
        <h5><i class="fas fa-bell"></i> Alertes récentes</h5>
        <div class="alertes-mini" id="alertes-mini-container">
            <div class="text-center text-muted">Chargement...</div>
        </div>
    </div>
    
    <div class="sidebar-card">
        <h5><i class="fas fa-calendar-alt"></i> Rappels</h5>
        <ul class="rappel-list" id="rappel-list">
            <li class="text-muted">Aucun rappel</li>
        </ul>
    </div>
</div>

<script>
// Charger les statistiques rapides
function chargerStatsRapides() {
    fetch('<?php echo URL_BASE; ?>api_interne/recuperer_stats_rapides.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('stat-vehicules')?.textContent = data.total_vehicules;
                document.getElementById('stat-conducteurs')?.textContent = data.total_conducteurs;
                document.getElementById('stat-missions')?.textContent = data.missions_en_cours;
            }
        })
        .catch(error => console.error('Erreur:', error));
}

// Charger les alertes mini
function chargerAlertesMini() {
    fetch('<?php echo URL_BASE; ?>api_interne/recuperer_alertes_mini.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('alertes-mini-container');
            if (container && data.alertes && data.alertes.length > 0) {
                let html = '';
                data.alertes.slice(0, 5).forEach(alerte => {
                    html += `
                        <div class="alerte-mini alerte-${alerte.niveau}">
                            <i class="fas ${alerte.icone}"></i>
                            <span>${alerte.message}</span>
                        </div>
                    `;
                });
                container.innerHTML = html;
            } else if (container) {
                container.innerHTML = '<div class="text-center text-muted">Aucune alerte</div>';
            }
        })
        .catch(error => console.error('Erreur:', error));
}

// Charger les rappels
function chargerRappels() {
    fetch('<?php echo URL_BASE; ?>api_interne/recuperer_rappels.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('rappel-list');
            if (container && data.rappels && data.rappels.length > 0) {
                let html = '';
                data.rappels.forEach(rappel => {
                    html += `<li><i class="fas fa-${rappel.icone}"></i> ${rappel.message}</li>`;
                });
                container.innerHTML = html;
            } else if (container) {
                container.innerHTML = '<li class="text-muted">Aucun rappel</li>';
            }
        })
        .catch(error => console.error('Erreur:', error));
}

// Initialiser
document.addEventListener('DOMContentLoaded', function() {
    chargerStatsRapides();
    chargerAlertesMini();
    chargerRappels();
    
    // Rafraîchir périodiquement
    setInterval(chargerStatsRapides, 60000);
    setInterval(chargerAlertesMini, 60000);
});
</script>

<style>
.sidebar-right {
    width: 280px;
    margin-left: 20px;
}

.sidebar-card {
    background: white;
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.sidebar-card h5 {
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e0e0e0;
    font-size: 14px;
    font-weight: 600;
}

.stats-mini {
    display: flex;
    justify-content: space-around;
}

.stat-item {
    text-align: center;
}

.stat-value {
    display: block;
    font-size: 24px;
    font-weight: bold;
    color: #3498db;
}

.stat-label {
    font-size: 11px;
    color: #666;
}

.alerte-mini {
    padding: 8px;
    margin-bottom: 8px;
    border-radius: 5px;
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.alerte-mini.alerte-danger {
    background: #f8d7da;
    color: #721c24;
}

.alerte-mini.alerte-warning {
    background: #fff3cd;
    color: #856404;
}

.alerte-mini.alerte-info {
    background: #d1ecf1;
    color: #0c5460;
}

.rappel-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.rappel-list li {
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.rappel-list li:last-child {
    border-bottom: none;
}
</style>