<?php
$pageTitle = 'Concours';
include __DIR__ . '/includes/header.php';

try {
    $stmt = $pdo->query("
        SELECT c.*,
               c.domaine AS domaine_nom,
               (SELECT COUNT(*) FROM questions q WHERE q.concours_id = c.id AND q.publie = 1) AS questions_count,
               (SELECT COUNT(*) FROM matieres m WHERE m.concours_id = c.id) AS matieres_count
        FROM concours c
        WHERE c.publie = 1
        ORDER BY c.created_at DESC
    ");
    $concoursList = $stmt->fetchAll();
} catch (PDOException $e) {
    $concoursList = [];
}

$domaines = [];
foreach ($concoursList as $c) {
    if (!empty($c['domaine_nom']) && !in_array($c['domaine_nom'], $domaines, true)) {
        $domaines[] = $c['domaine_nom'];
    }
}

$domainColors = [
    'bg-blue-100 text-blue-700',
    'bg-purple-100 text-purple-700',
    'bg-green-100 text-green-700',
    'bg-orange-100 text-orange-700',
    'bg-pink-100 text-pink-700',
    'bg-teal-100 text-teal-700',
    'bg-indigo-100 text-indigo-700',
    'bg-yellow-100 text-yellow-700',
];

function getDomainColor(string $domain, array $colors): string {
    $index = abs(crc32($domain)) % count($colors);
    return $colors[$index];
}
?>

<section class="bg-clair min-h-screen">
    <!-- Page Header -->
    <div class="bg-gradient-to-r from-nuit to-violet py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="text-2xl sm:text-4xl font-extrabold text-white mb-3">
                Catalogue des concours
            </h1>
            <p class="text-gray-300 text-base sm:text-lg max-w-2xl">
                Choisissez votre concours et lancez une session en mode apprentissage, entraînement ou examen blanc.
            </p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Filters -->
        <div class="flex flex-col sm:flex-row gap-4 mb-8">
            <div class="relative flex-1">
                <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" id="searchInput" placeholder="Rechercher un concours (ENAM, Douanes, ENAREF...)"
                       class="w-full pl-12 pr-4 py-3 rounded-xl border border-gray-200 bg-white text-sm text-nuit placeholder-gray-400 outline-none focus:border-elec focus:ring-2 focus:ring-elec/10 transition-all"
                       oninput="filterConcours()">
            </div>

            <?php if (!empty($domaines)): ?>
            <select id="domainFilter" onchange="filterConcours()"
                    class="px-4 py-3 rounded-xl border border-gray-200 bg-white text-sm text-nuit outline-none focus:border-elec focus:ring-2 focus:ring-elec/10 transition-all min-w-[210px]">
                <option value="">Tous les domaines</option>
                <?php foreach ($domaines as $dom): ?>
                    <option value="<?= htmlspecialchars($dom) ?>"><?= htmlspecialchars($dom) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
        </div>

        <?php if (empty($concoursList)): ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm text-center py-20 px-6">
            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <h3 class="text-xl font-bold text-nuit mb-2">Aucun concours disponible</h3>
            <p class="text-gray-500 max-w-md mx-auto">
                Les concours sont en cours de préparation. Revenez bientôt ou connectez-vous en tant qu'administrateur pour en publier.
            </p>
        </div>
        <?php else: ?>

        <!-- Concours Grid -->
        <div id="concoursGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($concoursList as $concours): ?>
            <div class="concours-card bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-xl transition-all duration-300 hover:-translate-y-1 flex flex-col"
                 data-name="<?= htmlspecialchars(mb_strtolower($concours['nom'] . ' ' . ($concours['description'] ?? ''))) ?>"
                 data-domain="<?= htmlspecialchars($concours['domaine_nom'] ?? '') ?>">
                
                <div class="p-6 flex-1">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <?php if (!empty($concours['domaine_nom'])): ?>
                        <span class="inline-block px-3 py-1 rounded-lg text-xs font-semibold <?= getDomainColor($concours['domaine_nom'], $domainColors) ?>">
                            <?= htmlspecialchars($concours['domaine_nom']) ?>
                        </span>
                        <?php else: ?>
                        <span></span>
                        <?php endif; ?>

                        <?php if (!empty($concours['conditions'])): ?>
                        <button type="button"
                                onclick='showConditions(<?= json_encode($concours["nom"]) ?>, <?= json_encode($concours["conditions"]) ?>)'
                                class="text-xs font-medium text-elec hover:underline">
                            Conditions
                        </button>
                        <?php endif; ?>
                    </div>

                    <h2 class="text-lg font-bold text-nuit mb-2">
                        <?= htmlspecialchars($concours['nom']) ?>
                    </h2>
                    
                    <?php if (!empty($concours['description'])): ?>
                    <p class="text-sm text-gray-500 mb-4 leading-relaxed">
                        <?= htmlspecialchars($concours['description']) ?>
                    </p>
                    <?php endif; ?>

                    <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-gray-500 pt-2">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-elec" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <?= (int)$concours['questions_count'] ?> question<?= (int)$concours['questions_count'] > 1 ? 's' : '' ?>
                        </span>
                        <span class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-violet" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <?= (int)$concours['matieres_count'] ?> matière<?= (int)$concours['matieres_count'] > 1 ? 's' : '' ?>
                        </span>
                    </div>
                </div>

                <div class="p-4 pt-0">
                    <div class="border-t border-gray-100 pt-4">
                        <?php if ((int)$concours['questions_count'] > 0): ?>
                        <div class="grid grid-cols-3 gap-2">
                            <a href="<?= app_url('qcm.php?concours_id=' . (int)$concours['id'] . '&mode=apprentissage&n=10') ?>"
                               class="text-center px-2 py-2.5 rounded-xl bg-blue-50 text-elec text-xs font-semibold hover:bg-elec hover:text-white transition-all"
                               title="Correction immédiate avec explications">
                                <svg class="w-4 h-4 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                Apprendre
                            </a>
                            <a href="<?= app_url('qcm.php?concours_id=' . (int)$concours['id'] . '&mode=entrainement&n=15') ?>"
                               class="text-center px-2 py-2.5 rounded-xl bg-purple-50 text-violet text-xs font-semibold hover:bg-violet hover:text-white transition-all"
                               title="Entraînement libre sans limite de temps">
                                <svg class="w-4 h-4 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Entraîner
                            </a>
                            <a href="<?= app_url('qcm.php?concours_id=' . (int)$concours['id'] . '&mode=examen&n=25') ?>"
                               class="text-center px-2 py-2.5 rounded-xl bg-green-50 text-reussite text-xs font-semibold hover:bg-reussite hover:text-white transition-all"
                               title="Examen blanc chronométré">
                                <svg class="w-4 h-4 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Examen
                            </a>
                        </div>
                        <?php else: ?>
                        <p class="text-center text-sm text-gray-400 py-2">
                            Aucune question publiée pour le moment.
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div id="noResults" class="hidden text-center py-16">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <h3 class="text-lg font-bold text-nuit mb-2">Aucun résultat</h3>
            <p class="text-gray-500">Essayez de modifier vos critères de recherche.</p>
        </div>

        <?php endif; ?>
    </div>
</section>

<!-- Modal Conditions -->
<div id="conditionsModal" class="hidden fixed inset-0 z-50 bg-nuit/50 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-3">
            <h3 id="condTitle" class="text-lg font-bold text-nuit">Conditions d'accès</h3>
            <button type="button" onclick="document.getElementById('conditionsModal').classList.add('hidden')" class="text-gray-400 hover:text-nuit text-xl leading-none">&times;</button>
        </div>
        <p id="condBody" class="text-sm text-gray-600 leading-relaxed mb-5"></p>
        <button type="button" onclick="document.getElementById('conditionsModal').classList.add('hidden')" class="w-full py-2.5 rounded-xl bg-elec text-white text-sm font-semibold hover:bg-blue-700 transition-colors">Fermer</button>
    </div>
</div>

<script>
function showConditions(nom, text) {
    document.getElementById('condTitle').textContent = 'Conditions — ' + nom;
    document.getElementById('condBody').textContent = text;
    document.getElementById('conditionsModal').classList.remove('hidden');
}

function filterConcours() {
    const search = document.getElementById('searchInput').value.toLowerCase().trim();
    const domainFilter = document.getElementById('domainFilter');
    const domain = domainFilter ? domainFilter.value : '';
    const cards = document.querySelectorAll('.concours-card');
    let visible = 0;

    cards.forEach(function(card) {
        const name = card.dataset.name || '';
        const cardDomain = card.dataset.domain || '';
        const matchSearch = !search || name.includes(search);
        const matchDomain = !domain || cardDomain === domain;
        
        if (matchSearch && matchDomain) {
            card.style.display = '';
            visible++;
        } else {
            card.style.display = 'none';
        }
    });

    const noResults = document.getElementById('noResults');
    if (noResults) {
        noResults.classList.toggle('hidden', visible > 0);
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
