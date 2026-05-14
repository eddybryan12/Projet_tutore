/**
 * Fonctions AJAX pour l'application
 */

/**
 * Récupère les données d'un véhicule par AJAX
 */
function recupererVehicule(idVehicule, callback) {
    fetch(`../api_interne/recuperer_km_vehicule.php?id=${idVehicule}`)
        .then(response => response.json())
        .then(data => {
            if (callback) callback(data);
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Récupère le kilométrage actuel d'un véhicule
 */
function recupererKilometrageVehicule(idVehicule) {
    return fetch(`../api_interne/recuperer_km_vehicule.php?id=${idVehicule}`)
        .then(response => response.json())
        .then(data => data.kilometrage || 0);
}

/**
 * Récupère la consommation moyenne d'un véhicule
 */
function recupererConsommationMoyenne(idVehicule, callback) {
    fetch(`../api_interne/recuperer_moyenne_carburant.php?vehicule_id=${idVehicule}`)
        .then(response => response.json())
        .then(data => {
            if (callback) callback(data);
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Soumet un formulaire via AJAX
 */
function soumettreFormulaireAjax(formId, url, callback) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    const formData = new FormData(form);
    
    fetch(url, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (callback) callback(data);
    })
    .catch(error => console.error('Erreur:', error));
}

/**
 * Charge le contenu d'une page via AJAX
 */
function chargerPage(url, containerId, callback) {
    fetch(url)
        .then(response => response.text())
        .then(html => {
            const container = document.getElementById(containerId);
            if (container) {
                container.innerHTML = html;
                if (callback) callback();
            }
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Filtre les missions par critères
 */
function filtrerMissions(criteres, callback) {
    const params = new URLSearchParams(criteres);
    
    fetch(`../api_interne/filtrer_missions.php?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            if (callback) callback(data);
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Recherche un conducteur par nom ou numéro de permis
 */
function rechercherConducteur(terme, callback) {
    fetch(`../api_interne/rechercher_conducteur.php?q=${encodeURIComponent(terme)}`)
        .then(response => response.json())
        .then(data => {
            if (callback) callback(data);
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Vérifie la disponibilité d'un véhicule pour une période
 */
function verifierDisponibiliteVehicule(idVehicule, dateDepart, dateRetour, callback) {
    fetch(`../api_interne/verifier_disponibilite.php?vehicule_id=${idVehicule}&date_depart=${dateDepart}&date_retour=${dateRetour}`)
        .then(response => response.json())
        .then(data => {
            if (callback) callback(data);
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Calcule le coût estimé d'une mission
 */
function calculerCoutMission(distance, consommation, prixCarburant, callback) {
    fetch(`../api_interne/calculer_cout_mission.php?distance=${distance}&consommation=${consommation}&prix=${prixCarburant}`)
        .then(response => response.json())
        .then(data => {
            if (callback) callback(data);
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Met à jour le statut d'une mission
 */
function mettreAJourStatutMission(idMission, nouveauStatut, callback) {
    fetch('../api_interne/mettre_a_jour_mission.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            id: idMission,
            statut: nouveauStatut
        })
    })
    .then(response => response.json())
    .then(data => {
        if (callback) callback(data);
    })
    .catch(error => console.error('Erreur:', error));
}

/**
 * Supprime un élément avec confirmation
 */
function supprimerElement(url, id, nomElement, callback) {
    if (confirm(`Êtes-vous sûr de vouloir supprimer ${nomElement} ?`)) {
        fetch(`${url}?id=${id}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                afficherNotification('success', 'Supprimé avec succès');
                if (callback) callback(data);
            } else {
                afficherNotification('error', data.message || 'Erreur lors de la suppression');
            }
        })
        .catch(error => console.error('Erreur:', error));
    }
}

/**
 * Affiche une notification
 */
function afficherNotification(type, message) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
            <span>${message}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="notification-close">&times;</button>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        background: white;
        border-radius: 5px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        padding: 15px 20px;
        min-width: 300px;
        animation: slideIn 0.3s ease;
    `;
    
    if (type === 'success') {
        notification.style.borderLeft = `4px solid #27ae60`;
    } else if (type === 'error') {
        notification.style.borderLeft = `4px solid #e74c3c`;
    }
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

/**
 * Exporte les données vers PDF
 */
function exporterPDF(url, params = {}) {
    const queryParams = new URLSearchParams(params);
    window.open(`${url}?${queryParams.toString()}`, '_blank');
}

/**
 * Rafraîchit les données d'un tableau
 */
function rafraichirTableau(tableauId, url) {
    fetch(url)
        .then(response => response.text())
        .then(html => {
            const tableau = document.getElementById(tableauId);
            if (tableau) {
                tableau.innerHTML = html;
            }
        })
        .catch(error => console.error('Erreur:', error));
}