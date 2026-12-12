<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_login();

$user = current_user($pdo);
$userId = (int)$user['id'];

// Fetch user attempts
$stmt = $pdo->prepare(
    'SELECT a.id, a.mode, a.score, a.total, a.duree_s, a.created_at, c.id AS concours_id, c.nom AS concours_nom
     FROM attempts a
     JOIN concours c ON c.id = a.concours_id
     WHERE a.user_id = ? AND a.total > 0
     ORDER BY a.created_at DESC
     LIMIT 50'
);
$stmt->execute([$userId]);
$attempts = $stmt->fetchAll();

$totalAttempts = count($attempts);
$totalQuestions = 0;
$sumPct = 0;
$bestPct = 0;
foreach ($attempts as $a) {
    $pct = $a['total'] > 0 ? ($a['score'] / $a['total']) * 100 : 0;
    $sumPct += $pct;
    if ($pct > $bestPct) $bestPct = $pct;
    $totalQuestions += (int)$a['total'];
}
$avgPct = $totalAttempts > 0 ? round($sumPct / $totalAttempts, 1) : null;
$bestPctRounded = $totalAttempts > 0 ? round($bestPct, 1) : null;

// Last 10 attempts in chronological order for chart
$chartAttempts = array_reverse(array_slice($attempts, 0, 10));

// Quick concours
$quickConcours = $pdo->query(
    'SELECT c.id, c.nom, c.domaine,
            (SELECT COUNT(*) FROM questions q WHERE q.concours_id = c.id AND q.publie = 1) AS q_count
     FROM concours c
     WHERE c.publie = 1
     HAVING q_count > 0
     ORDER BY c.created_at DESC
     LIMIT 4'
)->fetchAll();

$pageTitle = 'Tableau de bord';
include __DIR__ . '/includes/header.php';
?>

<section class="bg-clair min-h-screen py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto space-y-8">

        <?php if (($_GET['error'] ?? '') === 'acces_refuse'): ?>
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700 font-medium">
            Accès refusé : cette section est réservée aux administrateurs et éditeurs.
        </div>
        <?php endif; ?>

        <!-- Welcome Header -->
        <div class="bg-gradient-to-r from-nuit to-violet rounded-2xl p-6 sm:p-8 text-white shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-blue-200 text-sm font-medium mb-1">Espace candidat</p>
                <h1 class="text-2xl sm:text-3xl font-extrabold">
                    Bonjour, <?= htmlspecialchars($user['pseudo']) ?>
                </h1>
                <p class="text-gray-200 text-sm mt-1">
                    Suivez vos progrès et continuez votre entraînement vers la réussite.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <?php if (in_array($user['role'], ['admin', 'editeur'], true)): ?>
                <a href="<?= app_url('admin.php') ?>"
                   class="px-5 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white text-sm font-semibold border border-white/20 transition-all">
                    Espace Administration
                </a>
                <?php endif; ?>
                <a href="<?= app_url('concours.php') ?>"
                   class="px-5 py-3 rounded-xl bg-elec hover:bg-blue-600 text-white text-sm font-semibold shadow-md transition-all">
                    Lancer un QCM
                </a>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
            <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-gray-100">
                <p class="text-xs sm:text-sm font-medium text-gray-500">QCM réalisés</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-nuit mt-2"><?= $totalAttempts ?></p>
            </div>
            <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-gray-100">
                <p class="text-xs sm:text-sm font-medium text-gray-500">Score moyen</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-elec mt-2"><?= $avgPct === null ? '—' : $avgPct . ' %' ?></p>
            </div>
            <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-gray-100">
                <p class="text-xs sm:text-sm font-medium text-gray-500">Meilleur score</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-reussite mt-2"><?= $bestPctRounded === null ? '—' : $bestPctRounded . ' %' ?></p>
            </div>
            <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-gray-100">
                <p class="text-xs sm:text-sm font-medium text-gray-500">Questions traitées</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-violet mt-2"><?= $totalQuestions ?></p>
            </div>
        </div>

        <!-- Main Grid: Chart + Quick Start -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Score Evolution Chart -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-lg font-bold text-nuit">Évolution des scores</h2>
                        <p class="text-xs text-gray-500">Vos 10 dernières tentatives</p>
                    </div>
                </div>

                <?php if (empty($chartAttempts)): ?>
                <div class="py-12 text-center text-sm text-gray-400">
                    Réalisez votre premier QCM pour visualiser votre courbe de progression.
                </div>
                <?php else: ?>
                <div class="flex items-end gap-2 sm:gap-4 h-48 pt-6 pb-2 px-2 border-b border-gray-100">
                    <?php foreach ($chartAttempts as $idx => $ca):
                        $pct = $ca['total'] > 0 ? round(($ca['score'] / $ca['total']) * 100) : 0;
                        $barColor = $pct >= 70 ? 'bg-reussite' : ($pct >= 50 ? 'bg-elec' : 'bg-amber-500');
                    ?>
                    <div class="flex-1 flex flex-col items-center h-full justify-end group">
                        <span class="text-[11px] font-bold text-gray-600 mb-1"><?= $pct ?>%</span>
                        <div class="w-full max-w-[38px] <?= $barColor ?> rounded-t-lg transition-all duration-300 group-hover:opacity-85"
                             style="height: <?= max(8, $pct) ?>%"
                             title="<?= htmlspecialchars($ca['concours_nom']) ?> (<?= $ca['score'] ?>/<?= $ca['total'] ?>)">
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="flex gap-2 sm:gap-4 px-2 pt-2">
                    <?php foreach ($chartAttempts as $idx => $ca): ?>
                    <div class="flex-1 text-center text-[10px] text-gray-400 truncate">
                        #<?= $idx + 1 ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Quick Launch -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col">
                <h2 class="text-lg font-bold text-nuit mb-1">Démarrage rapide</h2>
                <p class="text-xs text-gray-500 mb-4">Concours populaires prêts pour l'entraînement</p>

                <?php if (empty($quickConcours)): ?>
                <p class="text-sm text-gray-400 py-8 text-center">Aucun concours publié.</p>
                <?php else: ?>
                <div class="space-y-3 flex-1">
                    <?php foreach ($quickConcours as $qc): ?>
                    <div class="p-3.5 rounded-xl border border-gray-100 hover:border-elec/40 hover:bg-clair/60 transition-all">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div>
                                <h3 class="text-sm font-bold text-nuit"><?= htmlspecialchars($qc['nom']) ?></h3>
                                <p class="text-xs text-gray-400"><?= (int)$qc['q_count'] ?> questions</p>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <a href="<?= app_url('qcm.php?concours_id=' . (int)$qc['id'] . '&mode=apprentissage&n=10') ?>"
                               class="flex-1 text-center py-1.5 rounded-lg bg-blue-50 text-elec text-xs font-semibold hover:bg-elec hover:text-white transition-colors">
                                Apprendre
                            </a>
                            <a href="<?= app_url('qcm.php?concours_id=' . (int)$qc['id'] . '&mode=examen&n=20') ?>"
                               class="flex-1 text-center py-1.5 rounded-lg bg-green-50 text-reussite text-xs font-semibold hover:bg-reussite hover:text-white transition-colors">
                                Examen
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <a href="<?= app_url('concours.php') ?>" class="mt-4 block text-center text-sm font-semibold text-elec hover:underline">
                    Voir tous les concours &rarr;
                </a>
            </div>
        </div>

        <!-- Attempts History -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-nuit">Historique des tentatives</h2>
                    <p class="text-xs text-gray-500">Détail de vos dernières sessions</p>
                </div>
            </div>

            <?php if (empty($attempts)): ?>
            <div class="p-10 text-center">
                <p class="text-gray-500 text-sm mb-4">Vous n'avez pas encore terminé de QCM.</p>
                <a href="<?= app_url('concours.php') ?>" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-elec text-white text-sm font-semibold hover:bg-blue-700 transition-colors">
                    Découvrir les concours
                </a>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-clair text-xs uppercase text-gray-500 font-semibold">
                            <th class="px-6 py-3.5">Concours</th>
                            <th class="px-6 py-3.5">Mode</th>
                            <th class="px-6 py-3.5">Score</th>
                            <th class="px-6 py-3.5">Réussite</th>
                            <th class="px-6 py-3.5">Durée</th>
                            <th class="px-6 py-3.5">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php foreach ($attempts as $a):
                            $pct = $a['total'] > 0 ? round(($a['score'] / $a['total']) * 100) : 0;
                            $badge = $pct >= 70 ? 'bg-green-100 text-reussite' : ($pct >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-600');
                            $modeBadge = $a['mode'] === 'apprentissage' ? 'bg-blue-50 text-elec' : ($a['mode'] === 'examen' ? 'bg-green-50 text-reussite' : 'bg-purple-50 text-violet');
                            $duree = (int)($a['duree_s'] ?? 0);
                            $dureeFmt = $duree >= 60 ? floor($duree / 60) . 'm ' . ($duree % 60) . 's' : $duree . 's';
                        ?>
                        <tr class="hover:bg-clair/50 transition-colors">
                            <td class="px-6 py-4 font-semibold text-nuit"><?= htmlspecialchars($a['concours_nom']) ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= $modeBadge ?>">
                                    <?= ucfirst($a['mode']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 font-bold text-nuit"><?= (int)$a['score'] ?> / <?= (int)$a['total'] ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold <?= $badge ?>"><?= $pct ?> %</span>
                            </td>
                            <td class="px-6 py-4 text-gray-500"><?= $duree > 0 ? $dureeFmt : '—' ?></td>
                            <td class="px-6 py-4 text-gray-500"><?= date('d/m/Y H:i', strtotime($a['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
