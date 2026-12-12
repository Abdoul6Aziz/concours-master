<?php
$pageTitle = 'Accueil';
include __DIR__ . '/includes/header.php';

try {
    $qCount = (int)$pdo->query("SELECT COUNT(*) FROM questions WHERE publie = 1")->fetchColumn();
    $cCount = (int)$pdo->query("SELECT COUNT(*) FROM concours WHERE publie = 1")->fetchColumn();
    $uCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $latestArticles = $pdo->query("SELECT id, titre, slug, categorie, resume, temps_lecture, created_at FROM articles WHERE publie = 1 ORDER BY created_at DESC LIMIT 3")->fetchAll();
} catch (Throwable $e) {
    $qCount = 0; $cCount = 0; $uCount = 0; $latestArticles = [];
}
?>

<!-- Hero Section -->
<section class="hero-gradient relative overflow-hidden">
    <!-- Decorative elements -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-20 -right-20 w-96 h-96 bg-violet/20 rounded-full blur-3xl"></div>
        <div class="absolute bottom-10 -left-20 w-72 h-72 bg-elec/15 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[800px] bg-violet/5 rounded-full blur-3xl"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 sm:py-28 lg:py-36">
        <div class="text-center max-w-4xl mx-auto">
            <div class="animate-fade-up inline-flex items-center gap-2 bg-white/10 text-white/90 text-sm font-medium px-4 py-2 rounded-full mb-8 border border-white/10">
                <span class="w-2 h-2 bg-reussite rounded-full animate-pulse"></span>
                Plateforme de préparation aux concours du Burkina Faso
            </div>

            <h1 class="animate-fade-up-delay-1 text-3xl sm:text-5xl lg:text-6xl font-extrabold text-white leading-tight mb-6">
                Préparez votre concours,
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-violet">
                    question après question.
                </span>
            </h1>

            <p class="animate-fade-up-delay-2 text-lg sm:text-xl text-gray-300 max-w-2xl mx-auto mb-10 leading-relaxed">
                Entraînez-vous avec des QCM ciblés, passez des examens blancs chronométrés 
                et suivez votre progression pour maximiser vos chances de réussite.
            </p>

            <div class="animate-fade-up-delay-3 flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="<?= app_url('concours.php') ?>"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-elec hover:bg-blue-600 text-white font-semibold px-8 py-4 rounded-2xl text-lg shadow-lg shadow-elec/30 hover:shadow-xl hover:shadow-elec/40 transition-all hover:-translate-y-0.5">
                    Commencer gratuitement
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                </a>
                <a href="<?= app_url('login.php?mode=inscription') ?>"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 glass-card text-white font-semibold px-8 py-4 rounded-2xl text-lg hover:bg-white/10 transition-all">
                    Créer un compte
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Stats Bar -->
<section class="bg-white border-b border-gray-100 relative -mt-1">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-3 gap-4 sm:gap-8">
            <div class="text-center animate-scale">
                <p class="text-2xl sm:text-4xl font-extrabold text-nuit"><?= $qCount > 0 ? $qCount : '500+' ?></p>
                <p class="text-xs sm:text-sm text-gray-500 mt-1 font-medium">Questions publiées</p>
            </div>
            <div class="text-center animate-scale" style="animation-delay: 0.1s;">
                <p class="text-2xl sm:text-4xl font-extrabold text-elec"><?= $cCount > 0 ? $cCount : '10+' ?></p>
                <p class="text-xs sm:text-sm text-gray-500 mt-1 font-medium">Concours disponibles</p>
            </div>
            <div class="text-center animate-scale" style="animation-delay: 0.2s;">
                <p class="text-2xl sm:text-4xl font-extrabold text-violet"><?= $uCount > 0 ? $uCount : '1000+' ?></p>
                <p class="text-xs sm:text-sm text-gray-500 mt-1 font-medium">Candidats inscrits</p>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="bg-clair py-16 sm:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14 scroll-reveal">
            <h2 class="text-2xl sm:text-4xl font-extrabold text-nuit mb-4">
                Tout pour réussir vos concours
            </h2>
            <p class="text-gray-500 max-w-2xl mx-auto text-lg">
                Des outils pensés pour une préparation efficace et motivante.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
            <!-- Feature 1 -->
            <div class="scroll-reveal bg-white rounded-2xl p-8 shadow-sm hover:shadow-xl border border-gray-100 transition-all duration-300 hover:-translate-y-1 group">
                <div class="w-14 h-14 rounded-2xl bg-blue-50 group-hover:bg-elec flex items-center justify-center mb-6 transition-colors">
                    <svg class="w-7 h-7 text-elec group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </div>
                <h3 class="text-xl font-bold text-nuit mb-3">QCM en 3 modes</h3>
                <p class="text-gray-500 leading-relaxed">
                    <strong class="text-nuit">Apprentissage</strong> avec correction immédiate, 
                    <strong class="text-nuit">entraînement</strong> libre, ou 
                    <strong class="text-nuit">examen blanc</strong> chronométré. Choisissez votre rythme.
                </p>
            </div>

            <!-- Feature 2 -->
            <div class="scroll-reveal bg-white rounded-2xl p-8 shadow-sm hover:shadow-xl border border-gray-100 transition-all duration-300 hover:-translate-y-1 group" style="transition-delay: 0.1s;">
                <div class="w-14 h-14 rounded-2xl bg-purple-50 group-hover:bg-violet flex items-center justify-center mb-6 transition-colors">
                    <svg class="w-7 h-7 text-violet group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-xl font-bold text-nuit mb-3">Examens blancs chronométrés</h3>
                <p class="text-gray-500 leading-relaxed">
                    Simulez les conditions réelles avec un chronomètre. Soumission automatique 
                    à la fin du temps imparti pour vous préparer au stress du jour J.
                </p>
            </div>

            <!-- Feature 3 -->
            <div class="scroll-reveal bg-white rounded-2xl p-8 shadow-sm hover:shadow-xl border border-gray-100 transition-all duration-300 hover:-translate-y-1 group" style="transition-delay: 0.2s;">
                <div class="w-14 h-14 rounded-2xl bg-green-50 group-hover:bg-reussite flex items-center justify-center mb-6 transition-colors">
                    <svg class="w-7 h-7 text-reussite group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <h3 class="text-xl font-bold text-nuit mb-3">Suivi de progression</h3>
                <p class="text-gray-500 leading-relaxed">
                    Consultez votre score moyen, votre historique de tentatives et identifiez 
                    vos points faibles pour concentrer vos efforts.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- How it works -->
<section id="comment-ca-marche" class="bg-white py-16 sm:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14 scroll-reveal">
            <h2 class="text-2xl sm:text-4xl font-extrabold text-nuit mb-4">
                Comment ça marche ?
            </h2>
            <p class="text-gray-500 max-w-2xl mx-auto text-lg">
                Trois étapes simples pour commencer votre préparation.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 lg:gap-12 relative">
            <!-- Connecting line (desktop only) -->
            <div class="hidden md:block absolute top-16 left-1/6 right-1/6 h-0.5 bg-gradient-to-r from-elec via-violet to-reussite"></div>

            <!-- Step 1 -->
            <div class="scroll-reveal text-center relative">
                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-elec to-blue-700 text-white flex items-center justify-center text-2xl font-extrabold mx-auto mb-6 shadow-lg shadow-elec/30 relative z-10">
                    1
                </div>
                <h3 class="text-xl font-bold text-nuit mb-3">Inscrivez-vous</h3>
                <p class="text-gray-500">
                    Créez votre compte gratuitement en quelques secondes. 
                    Un pseudo, un e-mail et un mot de passe suffisent.
                </p>
            </div>

            <!-- Step 2 -->
            <div class="scroll-reveal text-center relative" style="transition-delay: 0.15s;">
                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-violet to-purple-700 text-white flex items-center justify-center text-2xl font-extrabold mx-auto mb-6 shadow-lg shadow-violet/30 relative z-10">
                    2
                </div>
                <h3 class="text-xl font-bold text-nuit mb-3">Choisissez un concours</h3>
                <p class="text-gray-500">
                    Parcourez notre catalogue de concours et sélectionnez 
                    celui que vous préparez. ENAM, ENAREF, Douane...
                </p>
            </div>

            <!-- Step 3 -->
            <div class="scroll-reveal text-center relative" style="transition-delay: 0.3s;">
                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-reussite to-green-700 text-white flex items-center justify-center text-2xl font-extrabold mx-auto mb-6 shadow-lg shadow-reussite/30 relative z-10">
                    3
                </div>
                <h3 class="text-xl font-bold text-nuit mb-3">Entraînez-vous</h3>
                <p class="text-gray-500">
                    Lancez des QCM, passez des examens blancs et suivez 
                    votre évolution jusqu'au jour du concours.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Latest Real Articles -->
<?php if (!empty($latestArticles)): ?>
<section class="bg-white py-16 sm:py-20 border-t border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10 scroll-reveal">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-blue-50 text-elec text-xs font-semibold mb-2">
                    Guides &amp; Fiches pratiques
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-nuit">
                    Articles &amp; Conseils pour réussir
                </h2>
            </div>
            <a href="<?= app_url('articles.php') ?>" class="text-sm font-semibold text-elec hover:underline">
                Tous les articles &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($latestArticles as $art): ?>
            <article class="cm-card cm-card-hover p-6 flex flex-col scroll-reveal">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-elec text-xs font-semibold">
                        <?= htmlspecialchars($art['categorie']) ?>
                    </span>
                    <span class="text-xs text-gray-400"><?= (int)$art['temps_lecture'] ?> min</span>
                </div>
                <h3 class="text-base sm:text-lg font-bold text-nuit mb-2 leading-snug">
                    <a href="<?= app_url('article.php?slug=' . urlencode($art['slug'])) ?>" class="hover:text-elec transition-colors">
                        <?= htmlspecialchars($art['titre']) ?>
                    </a>
                </h3>
                <p class="text-sm text-gray-600 leading-relaxed flex-1 mb-4">
                    <?= htmlspecialchars($art['resume']) ?>
                </p>
                <a href="<?= app_url('article.php?slug=' . urlencode($art['slug'])) ?>" class="text-xs font-semibold text-elec hover:underline">
                    Lire l'article &rarr;
                </a>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Testimonials -->
<section id="temoignages" class="bg-clair py-16 sm:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14 scroll-reveal">
            <h2 class="text-2xl sm:text-4xl font-extrabold text-nuit mb-4">
                Ils nous font confiance
            </h2>
            <p class="text-gray-500 max-w-2xl mx-auto text-lg">
                Des candidats qui ont amélioré leurs résultats grâce à Concours Master.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
            <!-- Testimonial 1 -->
            <div class="scroll-reveal bg-white rounded-2xl p-8 shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300">
                <div class="flex items-center gap-1 mb-4">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <?php endfor; ?>
                </div>
                <p class="text-gray-600 leading-relaxed mb-6">
                    "Grâce à Concours Master, j'ai pu m'entraîner régulièrement sur des QCM de culture générale. 
                    J'ai décroché mon concours de l'ENAM du premier coup !"
                </p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-elec to-violet flex items-center justify-center text-white font-bold text-sm">A</div>
                    <div>
                        <p class="font-semibold text-nuit text-sm">Aminata Ouédraogo</p>
                        <p class="text-xs text-gray-400">Admise au concours ENAM 2024</p>
                    </div>
                </div>
            </div>

            <!-- Testimonial 2 -->
            <div class="scroll-reveal bg-white rounded-2xl p-8 shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300" style="transition-delay: 0.1s;">
                <div class="flex items-center gap-1 mb-4">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <?php endfor; ?>
                </div>
                <p class="text-gray-600 leading-relaxed mb-6">
                    "Les examens blancs chronométrés m'ont vraiment aidé à gérer mon stress. 
                    Le mode apprentissage avec les explications est un vrai plus pour comprendre ses erreurs."
                </p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-reussite to-green-700 flex items-center justify-center text-white font-bold text-sm">I</div>
                    <div>
                        <p class="font-semibold text-nuit text-sm">Ibrahim Sawadogo</p>
                        <p class="text-xs text-gray-400">Admis au concours ENAREF 2024</p>
                    </div>
                </div>
            </div>

            <!-- Testimonial 3 -->
            <div class="scroll-reveal bg-white rounded-2xl p-8 shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300" style="transition-delay: 0.2s;">
                <div class="flex items-center gap-1 mb-4">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <?php endfor; ?>
                </div>
                <p class="text-gray-600 leading-relaxed mb-6">
                    "Interface simple et moderne. Je recommande à tous les candidats aux concours. 
                    Mon score moyen est passé de 45% à 78% en deux mois d'entraînement."
                </p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-violet to-purple-700 flex items-center justify-center text-white font-bold text-sm">F</div>
                    <div>
                        <p class="font-semibold text-nuit text-sm">Fatou Compaoré</p>
                        <p class="text-xs text-gray-400">Candidate au concours Douane 2025</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Final CTA -->
<section class="hero-gradient relative overflow-hidden">
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-20 -right-20 w-96 h-96 bg-elec/20 rounded-full blur-3xl"></div>
        <div class="absolute bottom-10 -left-20 w-72 h-72 bg-violet/20 rounded-full blur-3xl"></div>
    </div>
    <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24 text-center scroll-reveal">
        <h2 class="text-2xl sm:text-4xl font-extrabold text-white mb-6">
            Prêt à commencer votre préparation ?
        </h2>
        <p class="text-lg text-gray-300 mb-10 max-w-2xl mx-auto">
            Rejoignez des milliers de candidats qui se préparent chaque jour sur Concours Master. 
            C'est gratuit, sans engagement.
        </p>
        <a href="<?= app_url('login.php?mode=inscription') ?>"
           class="inline-flex items-center gap-2 bg-white text-nuit font-bold px-8 py-4 rounded-2xl text-lg hover:bg-gray-100 transition-all shadow-lg hover:shadow-xl hover:-translate-y-0.5">
            Créer mon compte gratuit
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
        </a>
    </div>
</section>

<script>
// Scroll reveal animation
document.addEventListener('DOMContentLoaded', function() {
    const reveals = document.querySelectorAll('.scroll-reveal');
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

    reveals.forEach(function(el) { observer.observe(el); });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
