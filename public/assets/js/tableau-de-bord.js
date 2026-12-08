// Graphique en barres "Prêts par mois" du tableau de bord (Chart.js).
// Les données viennent du bloc JSON #donnees-prets-par-mois rendu par la vue.
(function () {
    const source = document.getElementById('donnees-prets-par-mois');
    const canvas = document.getElementById('graphique-prets');

    if (!source || !canvas || typeof Chart === 'undefined') {
        return;
    }

    const donnees = JSON.parse(source.textContent || '[]');
    const styles = getComputedStyle(document.documentElement);
    const accent = styles.getPropertyValue('--app-accent').trim() || '#2f6fed';
    const discret = styles.getPropertyValue('--app-discret').trim() || '#6b7489';

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: donnees.map(function (ligne) { return ligne.libelle; }),
            datasets: [{
                label: 'Prêts',
                data: donnees.map(function (ligne) { return ligne.total; }),
                backgroundColor: accent,
                hoverBackgroundColor: '#e6a23c',
                borderRadius: 8,
                maxBarThickness: 42
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (contexte) {
                            const n = contexte.parsed.y;
                            return n + (n > 1 ? ' prêts' : ' prêt');
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: discret }
                },
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, color: discret },
                    grid: { color: 'rgba(22, 33, 58, .06)' }
                }
            }
        }
    });
})();
