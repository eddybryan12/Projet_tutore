/**
 * Graphiques avec Chart.js pour le dashboard
 */

let chartInstances = {};

/**
 * Initialise tous les graphiques du dashboard
 */
function initGraphiques() {
    initStatutVehicules();
    initConsommationCarburant();
    initCoutMensuel();
    initMissionsParMois();
}

/**
 * Graphique des statuts des véhicules
 */
function initStatutVehicules() {
    const canvas = document.getElementById('chart-statut-vehicules');
    if (!canvas) return;
    
    fetch('../api_interne/recuperer_donnees_graphiques.php?type=statut_vehicules')
        .then(response => response.json())
        .then(data => {
            if (chartInstances.statutVehicules) {
                chartInstances.statutVehicules.destroy();
            }
            
            chartInstances.statutVehicules = new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: data.labels,
                    datasets: [{
                        data: data.values,
                        backgroundColor: ['#27ae60', '#f39c12', '#3498db', '#e74c3c'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        title: {
                            display: true,
                            text: 'Répartition des véhicules par statut'
                        }
                    }
                }
            });
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Graphique de consommation carburant par mois
 */
function initConsommationCarburant() {
    const canvas = document.getElementById('chart-consommation');
    if (!canvas) return;
    
    fetch('../api_interne/recuperer_donnees_graphiques.php?type=consommation')
        .then(response => response.json())
        .then(data => {
            if (chartInstances.consommation) {
                chartInstances.consommation.destroy();
            }
            
            chartInstances.consommation = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Consommation (L/100km)',
                        data: data.values,
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Évolution de la consommation moyenne'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Litres/100km'
                            }
                        }
                    }
                }
            });
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Graphique des coûts mensuels
 */
function initCoutMensuel() {
    const canvas = document.getElementById('chart-cout-mensuel');
    if (!canvas) return;
    
    fetch('../api_interne/recuperer_donnees_graphiques.php?type=couts_mensuels')
        .then(response => response.json())
        .then(data => {
            if (chartInstances.coutMensuel) {
                chartInstances.coutMensuel.destroy();
            }
            
            chartInstances.coutMensuel = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Carburant',
                            data: data.carburant,
                            backgroundColor: '#f39c12'
                        },
                        {
                            label: 'Maintenance',
                            data: data.maintenance,
                            backgroundColor: '#e74c3c'
                        },
                        {
                            label: 'Assurances',
                            data: data.assurances,
                            backgroundColor: '#3498db'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Coûts mensuels par catégorie'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    let value = context.raw;
                                    return label + ': ' + new Intl.NumberFormat('fr-FR').format(value) + ' FCFA';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Montant (FCFA)'
                            },
                            ticks: {
                                callback: function(value) {
                                    return new Intl.NumberFormat('fr-FR').format(value);
                                }
                            }
                        }
                    }
                }
            });
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Graphique des missions par mois
 */
function initMissionsParMois() {
    const canvas = document.getElementById('chart-missions-mois');
    if (!canvas) return;
    
    fetch('../api_interne/recuperer_donnees_graphiques.php?type=missions_mensuelles')
        .then(response => response.json())
        .then(data => {
            if (chartInstances.missions) {
                chartInstances.missions.destroy();
            }
            
            chartInstances.missions = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Nombre de missions',
                        data: data.values,
                        borderColor: '#27ae60',
                        backgroundColor: 'rgba(39, 174, 96, 0.1)',
                        tension: 0.3,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Missions réalisées par mois'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            stepSize: 1,
                            title: {
                                display: true,
                                text: 'Nombre de missions'
                            }
                        }
                    }
                }
            });
        })
        .catch(error => console.error('Erreur:', error));
}

/**
 * Rafraîchit les graphiques
 */
function rafraichirGraphiques() {
    initStatutVehicules();
    initConsommationCarburant();
    initCoutMensuel();
    initMissionsParMois();
}

/**
 * Initialisation au chargement de la page
 */
document.addEventListener('DOMContentLoaded', function() {
    initGraphiques();
});