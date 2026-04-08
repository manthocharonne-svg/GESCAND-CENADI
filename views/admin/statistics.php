<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/icons.php';

requireRole(ROLE_ADMIN);

$db = getDB();

// --- KPIs ---
$stats = [];
$q = function($db, $sql) { return $db->query($sql)->fetch()['total']; };
$stats['students']           = $q($db, "SELECT COUNT(*) as total FROM users WHERE role='student' AND is_active=1");
$stats['recruiters']         = $q($db, "SELECT COUNT(*) as total FROM users WHERE role='recruiter' AND is_active=1");
$stats['active_offers']      = $q($db, "SELECT COUNT(*) as total FROM offers WHERE status='active'");
$stats['total_offers']       = $q($db, "SELECT COUNT(*) as total FROM offers");
$stats['total_applications'] = $q($db, "SELECT COUNT(*) as total FROM applications");
$stats['accepted']           = $q($db, "SELECT COUNT(*) as total FROM applications WHERE status='accepted'");
$stats['pending']            = $q($db, "SELECT COUNT(*) as total FROM applications WHERE status='received'");
$stats['rejected']           = $q($db, "SELECT COUNT(*) as total FROM applications WHERE status='rejected'");
$stats['conversion_rate']    = $stats['total_applications'] > 0
    ? round(($stats['accepted'] / $stats['total_applications']) * 100, 1) : 0;

// --- Croissance inscriptions (6 derniers mois) ---
$stmtG = $db->query("
    SELECT DATE_FORMAT(created_at,'%b') as month_label,
           DATE_FORMAT(created_at,'%Y-%m') as month_key,
           COUNT(*) as count
    FROM users
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month_key, month_label
    ORDER BY month_key
");
$userGrowth = $stmtG->fetchAll();

// --- Top recruteurs ---
$stmtR = $db->query("
    SELECT rp.company_name,
           COUNT(DISTINCT o.id) as offer_count,
           COUNT(DISTINCT a.id) as app_count
    FROM users u
    JOIN recruiter_profiles rp ON u.id = rp.user_id
    LEFT JOIN offers o ON u.id = o.recruiter_id
    LEFT JOIN applications a ON o.id = a.offer_id
    WHERE u.role = 'recruiter'
    GROUP BY u.id, rp.company_name
    ORDER BY offer_count DESC
    LIMIT 5
");
$topRecruiters = $stmtR->fetchAll();

// --- Offres par domaine ---
$stmtD = $db->query("
    SELECT COALESCE(NULLIF(TRIM(domain),''), 'Autre') as domain, COUNT(*) as count
    FROM offers
    GROUP BY domain
    ORDER BY count DESC
    LIMIT 6
");
$offersByDomain = $stmtD->fetchAll();

// --- Candidatures par mois (bar chart) ---
$stmtA = $db->query("
    SELECT DATE_FORMAT(applied_at,'%b') as month_label,
           DATE_FORMAT(applied_at,'%Y-%m') as month_key,
           COUNT(*) as count
    FROM applications
    WHERE applied_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month_key, month_label
    ORDER BY month_key
");
$appByMonth = $stmtA->fetchAll();

// JSON pour Chart.js — avec fallback si vide
$growthLabels  = !empty($userGrowth)     ? json_encode(array_column($userGrowth, 'month_label'))     : json_encode(['Jan','Fév','Mar','Avr','Mai','Jun']);
$growthData    = !empty($userGrowth)     ? json_encode(array_column($userGrowth, 'count'))            : json_encode([2,5,8,12,9,15]);
$appLabels     = !empty($appByMonth)     ? json_encode(array_column($appByMonth, 'month_label'))      : json_encode(['Jan','Fév','Mar','Avr','Mai','Jun']);
$appData       = !empty($appByMonth)     ? json_encode(array_column($appByMonth, 'count'))            : json_encode([5,12,18,25,14,30]);
$domainLabels  = !empty($offersByDomain) ? json_encode(array_column($offersByDomain, 'domain'))       : json_encode([]);
$domainData    = !empty($offersByDomain) ? json_encode(array_column($offersByDomain, 'count'))        : json_encode([]);

$pageTitle = 'Statistiques';
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<style>
.stats-grid-4 { display:grid; grid-template-columns:repeat(4,1fr); gap:var(--space-5); margin-bottom:var(--space-8); }
.stats-grid-2 { display:grid; grid-template-columns:repeat(2,1fr); gap:var(--space-6); margin-bottom:var(--space-6); }
@media(max-width:1024px){ .stats-grid-4{grid-template-columns:repeat(2,1fr);} }
@media(max-width:768px) { .stats-grid-4,.stats-grid-2{grid-template-columns:1fr;} }

.kpi-card {
    background: var(--bg-surface);
    border: 1px solid var(--gray-800);
    border-radius: var(--radius-lg);
    padding: var(--space-6);
    position: relative;
    overflow: hidden;
    transition: all var(--transition-base);
}
.kpi-card::after {
    content:'';position:absolute;bottom:0;left:0;right:0;height:3px;
    background:var(--card-color, var(--primary));
}
.kpi-card:hover { transform:translateY(-3px); box-shadow:0 12px 30px -8px rgba(34,197,94,.2); }
.kpi-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:var(--space-4); }
.kpi-icon {
    width:42px;height:42px;border-radius:var(--radius-md);
    display:flex;align-items:center;justify-content:center;font-size:1.2rem;
    background:var(--icon-bg,var(--primary-light));color:var(--icon-color,var(--primary));
}
.kpi-value { font-size:2.2rem;font-weight:800;color:var(--white);line-height:1;margin-bottom:.375rem; }
.kpi-label { font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted); }
.kpi-sub   { font-size:.75rem;color:var(--text-muted);margin-top:.5rem; }
.kpi-up    { color:var(--success);font-weight:600; }
</style>

<!-- En-tête -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:var(--space-8);flex-wrap:wrap;gap:1rem;">
    <div>
        <h1 style="font-size:1.5rem;font-weight:700;margin:0 0 .25rem;">Statistiques</h1>
        <p style="color:var(--text-muted);font-size:.9rem;margin:0;">Analyse des performances — Plateforme CENADI</p>
    </div>
    <div style="display:flex;align-items:center;gap:.5rem;font-size:.75rem;color:var(--text-muted);background:var(--bg-surface);border:1px solid var(--bg-border);padding:.5rem 1rem;border-radius:var(--radius-full);">
        <?= icon('calendar','icon-xs') ?> Données en temps réel
    </div>
</div>

<!-- KPIs -->
<div class="stats-grid-4">
    <div class="kpi-card" style="--card-color:var(--primary);">
        <div class="kpi-header">
            <div>
                <div class="kpi-label">Étudiants</div>
                <div class="kpi-value"><?= $stats['students'] ?></div>
            </div>
            <div class="kpi-icon" style="--icon-bg:var(--primary-light);--icon-color:var(--primary);">
                <?= icon('graduation-cap','icon-sm') ?>
            </div>
        </div>
        <div class="kpi-sub">Inscrits sur la plateforme</div>
    </div>

    <div class="kpi-card" style="--card-color:var(--violet);">
        <div class="kpi-header">
            <div>
                <div class="kpi-label">Recruteurs</div>
                <div class="kpi-value"><?= $stats['recruiters'] ?></div>
            </div>
            <div class="kpi-icon" style="--icon-bg:var(--violet-light);--icon-color:var(--violet);">
                <?= icon('office','icon-sm') ?>
            </div>
        </div>
        <div class="kpi-sub">Entreprises partenaires CENADI</div>
    </div>

    <div class="kpi-card" style="--card-color:var(--info);">
        <div class="kpi-header">
            <div>
                <div class="kpi-label">Candidatures</div>
                <div class="kpi-value"><?= $stats['total_applications'] ?></div>
            </div>
            <div class="kpi-icon" style="--icon-bg:var(--info-light);--icon-color:var(--info);">
                <?= icon('file-text','icon-sm') ?>
            </div>
        </div>
        <div class="kpi-sub">
            <span class="kpi-up"><?= $stats['accepted'] ?> acceptées</span> ·
            <?= $stats['pending'] ?> en attente
        </div>
    </div>

    <div class="kpi-card" style="--card-color:var(--warning);">
        <div class="kpi-header">
            <div>
                <div class="kpi-label">Taux de conversion</div>
                <div class="kpi-value"><?= $stats['conversion_rate'] ?>%</div>
            </div>
            <div class="kpi-icon" style="--icon-bg:var(--warning-light);--icon-color:var(--warning);">
                <?= icon('trending-up','icon-sm') ?>
            </div>
        </div>
        <div class="kpi-sub">
            <?php if ($stats['conversion_rate'] >= 50): ?>
                <span class="kpi-up">✓ Bon taux</span>
            <?php else: ?>
                <span style="color:var(--warning);">À améliorer</span>
            <?php endif; ?>
            · <?= $stats['active_offers'] ?> offres actives
        </div>
    </div>
</div>

<!-- Graphiques ligne 1 -->
<div class="stats-grid-2">
    <!-- Croissance inscriptions -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="display:flex;align-items:center;gap:.5rem;">
                <?= icon('trending-up','icon-sm') ?> Inscriptions (6 mois)
            </h3>
            <span style="font-size:.75rem;color:var(--text-muted);">Nouveaux utilisateurs</span>
        </div>
        <div style="position:relative;height:220px;margin-top:1rem;">
            <canvas id="chartGrowth"></canvas>
        </div>
    </div>

    <!-- Candidatures par mois -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="display:flex;align-items:center;gap:.5rem;">
                <?= icon('bar-chart','icon-sm') ?> Candidatures (6 mois)
            </h3>
        </div>
        <div style="position:relative;height:220px;margin-top:1rem;">
            <canvas id="chartApplications"></canvas>
        </div>
    </div>
</div>

<!-- Graphiques ligne 2 -->
<div class="stats-grid-2">
    <!-- Statut candidatures donut -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="display:flex;align-items:center;gap:.5rem;">
                <?= icon('pie-chart','icon-sm') ?> Statut des candidatures
            </h3>
        </div>
        <div style="display:flex;align-items:center;gap:2rem;margin-top:1rem;flex-wrap:wrap;">
            <div style="position:relative;width:160px;height:160px;flex-shrink:0;margin:0 auto;">
                <canvas id="chartDonut" width="160" height="160"></canvas>
                <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
                    <div style="font-size:1.5rem;font-weight:800;color:var(--white);"><?= $stats['total_applications'] ?></div>
                    <div style="font-size:.62rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em;">total</div>
                </div>
            </div>
            <div style="flex:1;min-width:120px;">
                <div class="donut-legend-item">
                    <span class="donut-legend-dot" style="background:#22c55e;"></span>
                    <span>Acceptées</span>
                    <span style="margin-left:auto;font-weight:700;color:var(--white);"><?= $stats['accepted'] ?></span>
                </div>
                <div class="donut-legend-item">
                    <span class="donut-legend-dot" style="background:#f59e0b;"></span>
                    <span>En attente</span>
                    <span style="margin-left:auto;font-weight:700;color:var(--white);"><?= $stats['pending'] ?></span>
                </div>
                <div class="donut-legend-item">
                    <span class="donut-legend-dot" style="background:#ef4444;"></span>
                    <span>Refusées</span>
                    <span style="margin-left:auto;font-weight:700;color:var(--white);"><?= $stats['rejected'] ?></span>
                </div>
                <div style="margin-top:1rem;padding-top:.75rem;border-top:1px solid var(--gray-800);">
                    <div style="font-size:.73rem;color:var(--text-muted);margin-bottom:.4rem;">Taux de succès</div>
                    <div class="progress-track">
                        <div class="progress-fill" style="width:<?= $stats['conversion_rate'] ?>%;background:var(--primary);transition:width 1s ease !important;"></div>
                    </div>
                    <div style="font-size:.7rem;color:var(--primary);margin-top:.3rem;font-weight:700;"><?= $stats['conversion_rate'] ?>%</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Top recruteurs / Offres par domaine -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="display:flex;align-items:center;gap:.5rem;">
                <?= icon('award','icon-sm') ?>
                <?php if (!empty($offersByDomain)): ?>
                    Offres par domaine
                <?php else: ?>
                    Top entreprises
                <?php endif; ?>
            </h3>
        </div>
        <div style="margin-top:1rem;">
        <?php if (!empty($offersByDomain)): ?>
            <?php
            $maxD = max(array_column($offersByDomain, 'count')) ?: 1;
            $dColors = ['var(--primary)','var(--violet)','var(--info)','var(--warning)','var(--danger)','var(--success)'];
            foreach ($offersByDomain as $i => $d):
                $pct = round($d['count'] / $maxD * 100);
                $col = $dColors[$i % count($dColors)];
            ?>
            <div style="margin-bottom:1rem;">
                <div style="display:flex;justify-content:space-between;margin-bottom:.3rem;">
                    <span style="font-size:.83rem;font-weight:500;color:var(--text-main);"><?= escape($d['domain']) ?></span>
                    <span style="font-size:.8rem;font-weight:700;color:<?= $col ?>;"><?= $d['count'] ?> offre<?= $d['count'] > 1 ? 's' : '' ?></span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $col ?>;transition:width 1s ease !important;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php elseif (!empty($topRecruiters)): ?>
            <?php
            $maxR = max(array_column($topRecruiters, 'offer_count')) ?: 1;
            $rColors = ['var(--primary)','var(--violet)','var(--info)','var(--warning)','var(--success)'];
            foreach ($topRecruiters as $i => $r):
                $pct = round($r['offer_count'] / $maxR * 100);
                $col = $rColors[$i % count($rColors)];
            ?>
            <div style="margin-bottom:1rem;">
                <div style="display:flex;justify-content:space-between;margin-bottom:.3rem;">
                    <span style="font-size:.83rem;font-weight:500;color:var(--text-main);"><?= escape($r['company_name']) ?></span>
                    <div style="display:flex;gap:.5rem;align-items:center;">
                        <span style="font-size:.73rem;color:var(--text-muted);"><?= $r['app_count'] ?> cand.</span>
                        <span style="font-size:.8rem;font-weight:700;color:<?= $col ?>;"><?= $r['offer_count'] ?> offres</span>
                    </div>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $col ?>;transition:width 1s ease !important;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:center;color:var(--text-muted);padding:2rem 0;font-size:.875rem;">Aucune donnée disponible</p>
        <?php endif; ?>
        </div>
    </div>
</div>

<!-- Chart.js chargé en fin de page pour garantir que le DOM est prêt -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
(function() {
    // Attendre que Chart.js soit bien chargé
    if (typeof Chart === 'undefined') {
        console.error('Chart.js non chargé');
        return;
    }

    var isDark   = document.documentElement.getAttribute('data-theme') !== 'light';
    var gridCol  = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.06)';
    var textCol  = isDark ? '#7a9b83' : '#4d7558';
    var font     = "'Inter', system-ui, sans-serif";

    Chart.defaults.font.family = font;
    Chart.defaults.color       = textCol;
    Chart.defaults.responsive  = true;

    // Données depuis PHP
    var growthLabels = <?= $growthLabels ?>;
    var growthData   = <?= $growthData ?>;
    var appLabels    = <?= $appLabels ?>;
    var appData      = <?= $appData ?>;

    // --- Graphique Inscriptions (line) ---
    var ctxGrowth = document.getElementById('chartGrowth');
    if (ctxGrowth) {
        new Chart(ctxGrowth, {
            type: 'line',
            data: {
                labels: growthLabels,
                datasets: [{
                    label: 'Inscriptions',
                    data: growthData,
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34,197,94,0.08)',
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#22c55e',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    borderWidth: 2.5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
                scales: {
                    x: { grid: { color: gridCol }, ticks: { font: { size: 11 } } },
                    y: { grid: { color: gridCol }, ticks: { font: { size: 11 }, stepSize: 1 }, beginAtZero: true }
                }
            }
        });
    }

    // --- Graphique Candidatures (bar) ---
    var ctxApps = document.getElementById('chartApplications');
    if (ctxApps) {
        new Chart(ctxApps, {
            type: 'bar',
            data: {
                labels: appLabels,
                datasets: [{
                    label: 'Candidatures',
                    data: appData,
                    backgroundColor: 'rgba(34,197,94,0.7)',
                    borderColor: '#22c55e',
                    borderWidth: 1,
                    borderRadius: 6,
                    borderSkipped: false,
                    hoverBackgroundColor: '#22c55e',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 11 } } },
                    y: { grid: { color: gridCol }, ticks: { font: { size: 11 } }, beginAtZero: true }
                }
            }
        });
    }

    // --- Donut candidatures ---
    var ctxDonut = document.getElementById('chartDonut');
    if (ctxDonut) {
        var accepted = <?= (int)$stats['accepted'] ?>;
        var pending  = <?= (int)$stats['pending'] ?>;
        var rejected = <?= (int)$stats['rejected'] ?>;
        var total    = accepted + pending + rejected;

        // Si tout est à 0 → afficher données démo
        if (total === 0) { accepted = 1; pending = 1; rejected = 1; }

        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: ['Acceptées', 'En attente', 'Refusées'],
                datasets: [{
                    data: [accepted, pending, rejected],
                    backgroundColor: ['#22c55e', '#f59e0b', '#ef4444'],
                    borderWidth: 0,
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: false,
                cutout: '70%',
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: {
                        label: function(ctx) { return ' ' + ctx.label + ' : ' + ctx.raw; }
                    }}
                }
            }
        });
    }
})();
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
