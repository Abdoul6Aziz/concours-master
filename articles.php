<?php
$pageTitle = 'Articles & Conseils';
include __DIR__ . '/includes/header.php';

$activeCat = trim($_GET['categorie'] ?? '');
$searchQ   = trim($_GET['q'] ?? '');

try {
    $cats = $pdo->query('SELECT DISTINCT categorie FROM articles WHERE publie = 1 ORDER BY categorie ASC')->fetchAll(PDO::FETCH_COLUMN);

    $sql = 'SELECT id, titre, slug, categorie, resume, temps_lecture, auteur, created_at FROM articles WHERE publie = 1';
    $params = [];
    if ($activeCat !== '') {
        $sql .= ' AND categorie = ?';
        $params[] = $activeCat;
    }
    if ($searchQ !== '') {
        $sql .= ' AND (titre LIKE ? OR resume LIKE ?)';
        $params[] = '%' . $searchQ . '%';
        $params[] = '%' . $searchQ . '%';
    }
    $sql .= ' ORDER BY created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $articles = $stmt->fetchAll();
} catch (Throwable $e) {
    $cats = [];
    $articles = [];
}

$catColors = [
    'Guides Concours'    => 'bg-blue-50 text-elec border-blue-100',
    'Fiches de révision' => 'bg-purple-50 text-violet border-purple-100',
    'Méthodologie'       => 'bg-green-50 text-reussite border-green-100',
    'Stratégie QCM'      => 'bg-amber-50 text-amber-700 border-amber-100',
];
?>

<section class="bg-clair min-h-screen pb-16">
    <!-- Hero Header -->
    <div class="hero-gradient py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="inline-block px-3 py-1 rounded-full bg-white/10 text-blue-200 text-xs font-semibold mb-3 border border-white/10">
                Ressources &amp; Guides pratiques
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white mb-3">
                Articles &amp; Conseils de préparation
            </h1>
            <p class="text-gray-300 text-base sm:text-lg max-w-2xl">
                Fiches de révision, méthodes d'organisation et décryptage des concours pour optimiser vos chances de réussite.
            </p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Search & Category Filters -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-8">
            <div class="flex flex-wrap gap-2">
                <a href="<?= app_url('articles.php' . ($searchQ !== '' ? '?q=' . urlencode($searchQ) : '')) ?>"
                   class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-colors <?= $activeCat === '' ? 'bg-elec text-white border-elec shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:border-elec' ?>">
                    Tous les articles
                </a>
                <?php foreach ($cats as $cat): ?>
                <a href="<?= app_url('articles.php?categorie=' . urlencode($cat) . ($searchQ !== '' ? '&q=' . urlencode($searchQ) : '')) ?>"
                   class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-colors <?= $activeCat === $cat ? 'bg-elec text-white border-elec shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:border-elec' ?>">
                    <?= htmlspecialchars($cat) ?>
                </a>
                <?php endforeach; ?>
            </div>

            <form method="get" action="<?= app_url('articles.php') ?>" class="relative w-full lg:w-72">
                <?php if ($activeCat !== ''): ?>
                    <input type="hidden" name="categorie" value="<?= htmlspecialchars($activeCat) ?>">
                <?php endif; ?>
                <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="search" name="q" value="<?= htmlspecialchars($searchQ) ?>" placeholder="Rechercher un article..."
                       class="cm-input pl-10 pr-4 py-2.5 text-sm">
            </form>
        </div>

        <?php if (empty($articles)): ?>
        <div class="cm-card p-14 text-center">
            <h2 class="text-lg font-bold text-nuit mb-2">Aucun article trouvé</h2>
            <p class="text-sm text-gray-500 mb-5">Essayez une autre catégorie ou réinitialisez votre recherche.</p>
            <a href="<?= app_url('articles.php') ?>" class="inline-flex items-center px-5 py-2.5 cm-btn-primary text-sm">
                Voir tous les articles
            </a>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($articles as $art):
                $badgeCls = $catColors[$art['categorie']] ?? 'bg-gray-100 text-gray-700 border-gray-200';
            ?>
            <article class="cm-card cm-card-hover flex flex-col overflow-hidden">
                <div class="p-6 flex-1 flex flex-col">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold border <?= $badgeCls ?>">
                            <?= htmlspecialchars($art['categorie']) ?>
                        </span>
                        <span class="text-xs text-gray-400 font-medium">
                            <?= (int)$art['temps_lecture'] ?> min de lecture
                        </span>
                    </div>

                    <h2 class="text-lg font-bold text-nuit mb-2.5 leading-snug">
                        <a href="<?= app_url('article.php?slug=' . urlencode($art['slug'])) ?>" class="hover:text-elec transition-colors">
                            <?= htmlspecialchars($art['titre']) ?>
                        </a>
                    </h2>

                    <p class="text-sm text-gray-600 leading-relaxed flex-1 mb-5">
                        <?= htmlspecialchars($art['resume']) ?>
                    </p>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-between gap-3 text-xs">
                        <span class="text-gray-400">
                            <?= htmlspecialchars($art['auteur']) ?> · <?= date('d/m/Y', strtotime($art['created_at'])) ?>
                        </span>
                        <a href="<?= app_url('article.php?slug=' . urlencode($art['slug'])) ?>" class="font-semibold text-elec hover:underline whitespace-nowrap">
                            Lire l'article &rarr;
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
