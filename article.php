<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$slug = trim($_GET['slug'] ?? '');
$id   = (int)($_GET['id'] ?? 0);

if ($slug !== '') {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE slug = ? AND publie = 1');
    $stmt->execute([$slug]);
} elseif ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ? AND publie = 1');
    $stmt->execute([$id]);
} else {
    header('Location: ' . app_url('articles.php'));
    exit;
}

$article = $stmt->fetch();
if (!$article) {
    header('Location: ' . app_url('articles.php'));
    exit;
}

// Articles similaires
$stmtRel = $pdo->prepare(
    'SELECT id, titre, slug, categorie, temps_lecture, created_at
     FROM articles
     WHERE publie = 1 AND id != ?
     ORDER BY (categorie = ?) DESC, created_at DESC
     LIMIT 3'
);
$stmtRel->execute([(int)$article['id'], $article['categorie']]);
$related = $stmtRel->fetchAll();

// Nettoyage léger du HTML autorisé (balises éditoriales sûres)
$safeHtml = strip_tags($article['contenu'], '<p><h2><h3><h4><ul><ol><li><strong><b><em><i><blockquote><a><br>');

$pageTitle = $article['titre'];
include __DIR__ . '/includes/header.php';
?>

<section class="bg-clair min-h-screen py-8 sm:py-12 px-4">
    <div class="max-w-4xl mx-auto">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs sm:text-sm text-gray-500 mb-6" aria-label="Fil d'Ariane">
            <a href="<?= app_url() ?>" class="hover:text-elec">Accueil</a>
            <span>/</span>
            <a href="<?= app_url('articles.php') ?>" class="hover:text-elec">Articles &amp; Conseils</a>
            <span>/</span>
            <span class="text-nuit font-medium truncate"><?= htmlspecialchars($article['categorie']) ?></span>
        </nav>

        <!-- Main Article Card -->
        <article class="cm-card overflow-hidden">
            <div class="p-6 sm:p-10 lg:p-12">
                <div class="flex flex-wrap items-center gap-3 mb-4">
                    <span class="px-3 py-1 rounded-lg bg-blue-50 text-elec border border-blue-100 text-xs font-semibold">
                        <?= htmlspecialchars($article['categorie']) ?>
                    </span>
                    <span class="text-xs text-gray-500 font-medium">
                        <?= (int)$article['temps_lecture'] ?> min de lecture
                    </span>
                    <span class="text-xs text-gray-400">·</span>
                    <span class="text-xs text-gray-500">
                        Publié le <?= date('d/m/Y', strtotime($article['created_at'])) ?>
                    </span>
                </div>

                <h1 class="text-2xl sm:text-4xl font-extrabold text-nuit leading-tight mb-4">
                    <?= htmlspecialchars($article['titre']) ?>
                </h1>

                <p class="text-base sm:text-lg text-gray-600 leading-relaxed mb-6 pb-6 border-b border-gray-100">
                    <?= htmlspecialchars($article['resume']) ?>
                </p>

                <div class="flex flex-wrap items-center justify-between gap-3 mb-8 text-xs text-gray-500">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-nuit text-white flex items-center justify-center font-bold text-xs">
                            <?= strtoupper(mb_substr($article['auteur'], 0, 1)) ?>
                        </div>
                        <span>Par <strong class="text-nuit"><?= htmlspecialchars($article['auteur']) ?></strong></span>
                    </div>
                    <button type="button" onclick="copyArticleLink(this)"
                            class="px-3.5 py-1.5 rounded-lg border border-gray-200 hover:border-elec text-gray-600 hover:text-elec font-medium transition-colors">
                        Copier le lien
                    </button>
                </div>

                <!-- Prose Body -->
                <div class="article-prose max-w-none">
                    <?= $safeHtml ?>
                </div>

                <!-- CTA Box -->
                <div class="mt-10 p-6 sm:p-8 rounded-2xl bg-gradient-to-r from-nuit to-slate-800 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold mb-1">Passez de la théorie à la pratique</h2>
                        <p class="text-sm text-gray-300">Testez immédiatement vos connaissances avec nos QCM corrigés et examens blancs.</p>
                    </div>
                    <a href="<?= app_url('concours.php') ?>" class="px-5 py-3 rounded-xl bg-elec hover:bg-blue-600 text-white text-sm font-semibold text-center whitespace-nowrap transition-colors">
                        Accéder aux QCM &rarr;
                    </a>
                </div>
            </div>
        </article>

        <!-- Related Articles -->
        <?php if (!empty($related)): ?>
        <div class="mt-10">
            <h2 class="text-xl font-bold text-nuit mb-4">À lire également</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <?php foreach ($related as $rel): ?>
                <a href="<?= app_url('article.php?slug=' . urlencode($rel['slug'])) ?>" class="cm-card cm-card-hover p-5 block">
                    <span class="inline-block px-2.5 py-0.5 rounded-md bg-blue-50 text-elec text-xs font-semibold mb-2">
                        <?= htmlspecialchars($rel['categorie']) ?>
                    </span>
                    <h3 class="font-bold text-nuit text-sm leading-snug mb-2">
                        <?= htmlspecialchars($rel['titre']) ?>
                    </h3>
                    <p class="text-xs text-gray-400">
                        <?= (int)$rel['temps_lecture'] ?> min · <?= date('d/m/Y', strtotime($rel['created_at'])) ?>
                    </p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</section>

<script>
function copyArticleLink(btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(window.location.href).then(() => {
            const old = btn.textContent;
            btn.textContent = 'Lien copié !';
            setTimeout(() => { btn.textContent = old; }, 2000);
        });
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
