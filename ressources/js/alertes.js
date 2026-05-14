/**
 * Gestion des alertes temps réel
 */

let dernierIdAlerte = 0;
let intervalAlertes = null;

/**
 * Initialise la surveillance des alertes
 */
function initAlertes() {
    chargerAlertesNonLues();
    demarrerSurveillanceAlertes();
}

/**
 * Démarre la surveillance périodique des alertes
 */
function demarrerSurveillanceAlertes() {
    if (intervalAlertes) {
        clearInterval(intervalAlertes);
    }
    intervalAlertes = setInterval(chargerAlertesNonLues, 30000); // Toutes les 30 secondes
}

/**
 * Charge les alertes non lues depuis l'API
 */
function chargerAlertesNonLues() {
    fetch('../api_interne/recuperer_alertes_non_lues.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.alertes && data.alertes.length > 0) {
                afficherAlertes(data.alertes);
                mettreAJourBadgeNotifications(data.nombre);
            }
        })
        .catch(error => console.error('Erreur chargement alertes:', error));
}

/**
 * Affiche les alertes dans le centre de notifications
 */
function afficherAlertes(alertes) {
    const container = document.getElementById('notifications-container');
    if (!container) return;
    
    let html = '';
    alertes.forEach(alerte => {
        const typeClass = getTypeClass(alerte.type);
        html += `
            <div class="notification-item ${typeClass}" data-id="${alerte.id}">
                <div class="notification-icon">
                    <i class="fas ${getIconeType(alerte.type)}"></i>
                </div>
                <div class="notification-content">
                    <div class="notification-title">${alerte.titre}</div>
                    <div class="notification-message">${alerte.message}</div>
                    <div class="notification-date">${alerte.date_creation}</div>
                </div>
                <div class="notification-actions">
                    <button onclick="marquerCommeLue(${alerte.id})" class="btn-mark-read">
                        <i class="fas fa-check"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

/**
 * Retourne la classe CSS selon le type d'alerte
 */
function getTypeClass(type) {
    const classes = {
        'danger': 'alert-danger',
        'warning': 'alert-warning',
        'info': 'alert-info',
        'success': 'alert-success'
    };
    return classes[type] || 'alert-info';
}

/**
 * Retourne l'icône selon le type d'alerte
 */
function getIconeType(type) {
    const icones = {
        'danger': 'fa-exclamation-triangle',
        'warning': 'fa-exclamation-circle',
        'info': 'fa-info-circle',
        'success': 'fa-check-circle'
    };
    return icones[type] || 'fa-bell';
}

/**
 * Met à jour le badge des notifications
 */
function mettreAJourBadgeNotifications(nombre) {
    const badge = document.getElementById('notifications-badge');
    if (badge) {
        if (nombre > 0) {
            badge.textContent = nombre > 99 ? '99+' : nombre;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    }
}

/**
 * Marque une alerte comme lue
 */
function marquerCommeLue(alerteId) {
    fetch('../api_interne/marquer_alerte_lue.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: alerteId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelector(`.notification-item[data-id="${alerteId}"]`)?.remove();
            chargerAlertesNonLues();
        }
    })
    .catch(error => console.error('Erreur:', error));
}

/**
 * Affiche une alerte toast temporaire
 */
function afficherToast(message, type = 'info', duree = 5000) {
    const container = document.getElementById('toast-container');
    if (!container) {
        creerToastContainer();
    }
    
    const toastId = 'toast-' + Date.now();
    const toastHtml = `
        <div id="${toastId}" class="toast toast-${type}" role="alert">
            <div class="toast-header">
                <i class="fas ${getIconeType(type)} me-2"></i>
                <strong class="me-auto">Notification</strong>
                <button type="button" class="btn-close" onclick="fermerToast('${toastId}')"></button>
            </div>
            <div class="toast-body">
                ${message}
            </div>
        </div>
    `;
    
    document.getElementById('toast-container').insertAdjacentHTML('beforeend', toastHtml);
    
    const toastElement = document.getElementById(toastId);
    setTimeout(() => {
        if (toastElement) toastElement.remove();
    }, duree);
}

/**
 * Crée le conteneur pour les toasts
 */
function creerToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 1100;
    `;
    document.body.appendChild(container);
}

/**
 * Ferme un toast
 */
function fermerToast(toastId) {
    const toast = document.getElementById(toastId);
    if (toast) toast.remove();
}

/**
 * Vérifie les échéances à l'ouverture de la page
 */
function verifierEcheances() {
    fetch('../api_interne/verifier_echeances.php')
        .then(response => response.json())
        .then(data => {
            if (data.echeances && data.echeances.length > 0) {
                data.echeances.forEach(echeance => {
                    afficherToast(echeance.message, echeance.type);
                });
            }
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Initialisation
 */
document.addEventListener('DOMContentLoaded', function() {
    initAlertes();
    verifierEcheances();
});