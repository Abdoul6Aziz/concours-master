<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
$currentUser = current_user($pdo);
$isAdmin = $currentUser && in_array($currentUser['role'], ['admin', 'editeur'], true);
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$titleText = isset($pageTitle) ? ($pageTitle . ' — Concours Master') : 'Concours Master — Préparation aux concours';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Concours Master — Préparez vos concours au Burkina Faso avec des QCM, examens blancs, articles de méthode et suivi de progression.">
    <title><?= htmlspecialchars($titleText) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        nuit: '#101B35',
                        elec: '#3563F6',
                        violet: '#7657F6',
                        clair: '#F5F7FB',
                        reussite: '#16A36A'
                    },
                    fontFamily: {
                        inter: ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="<?= app_url('assets/css/style.css?v=2') ?>">
</head>
<body class="bg-clair font-inter text-nuit min-h-screen flex flex-col">

<header class="sticky top-0 z-50 cm-header">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-4">
            <!-- Logo -->
            <a href="<?= app_url() ?>" class="flex items-center gap-2.5 group flex-shrink-0">
                <span class="w-9 h-9 rounded-xl bg-elec/10 text-elec flex items-center justify-center text-lg font-bold" aria-hidden="true">🎓</span>
                <span class="text-lg sm:text-xl font-extrabold tracking-tight text-nuit group-hover:text-elec transition-colors">
                    Concours <span class="text-elec">Master</span>
                </span>
            </a>

            <!-- Desktop Nav -->
            <nav class="hidden md:flex items-center gap-1" aria-label="Navigation principale">
                <a href="<?= app_url() ?>"
                   class="nav-link px-3.5 py-2 text-sm font-medium rounded-lg hover:bg-clair <?= $currentPage === 'index' ? 'active text-elec font-semibold' : 'text-gray-600' ?>">
                    Accueil
                </a>
                <a href="<?= app_url('concours.php') ?>"
                   class="nav-link px-3.5 py-2 text-sm font-medium rounded-lg hover:bg-clair <?= in_array($currentPage, ['concours', 'qcm'], true) ? 'active text-elec font-semibold' : 'text-gray-600' ?>">
                    Concours &amp; QCM
                </a>
                <a href="<?= app_url('articles.php') ?>"
                   class="nav-link px-3.5 py-2 text-sm font-medium rounded-lg hover:bg-clair <?= in_array($currentPage, ['articles', 'article'], true) ? 'active text-elec font-semibold' : 'text-gray-600' ?>">
                    Articles &amp; Conseils
                </a>
                <?php if ($currentUser): ?>
                    <a href="<?= app_url('dashboard.php') ?>"
                       class="nav-link px-3.5 py-2 text-sm font-medium rounded-lg hover:bg-clair <?= $currentPage === 'dashboard' ? 'active text-elec font-semibold' : 'text-gray-600' ?>">
                        Tableau de bord
                    </a>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <a href="<?= app_url('admin.php') ?>"
                       class="nav-link px-3.5 py-2 text-sm font-medium rounded-lg hover:bg-clair <?= $currentPage === 'admin' ? 'active text-elec font-semibold' : 'text-gray-600' ?>">
                        Administration
                    </a>
                <?php endif; ?>
            </nav>

            <!-- Desktop Auth -->
            <div class="hidden md:flex items-center gap-3 flex-shrink-0">
                <?php if ($currentUser): ?>
                    <a href="<?= app_url('profile.php') ?>" class="flex items-center gap-2 group px-2 py-1 rounded-xl hover:bg-clair transition-colors">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-elec to-violet flex items-center justify-center text-white text-xs font-bold shadow-sm">
                            <?= strtoupper(mb_substr($currentUser['pseudo'], 0, 1)) ?>
                        </div>
                        <span class="text-sm font-semibold text-nuit group-hover:text-elec transition-colors">
                            <?= htmlspecialchars($currentUser['pseudo']) ?>
                        </span>
                    </a>
                    <a href="<?= app_url('api/logout.php') ?>"
                       class="text-sm font-medium text-gray-500 hover:text-red-600 transition-colors px-3 py-2 rounded-lg hover:bg-red-50">
                        Déconnexion
                    </a>
                <?php else: ?>
                    <a href="<?= app_url('login.php') ?>"
                       class="text-sm font-semibold text-gray-600 hover:text-elec transition-colors px-3 py-2">
                        Connexion
                    </a>
                    <a href="<?= app_url('login.php?mode=inscription') ?>"
                       class="text-sm font-semibold text-white bg-elec hover:bg-blue-700 px-4 py-2.5 rounded-xl transition-all shadow-sm">
                        S'inscrire
                    </a>
                <?php endif; ?>
            </div>

            <!-- Mobile Hamburger -->
            <button id="menuToggle" type="button" class="md:hidden p-2 rounded-xl border border-gray-200 hover:bg-clair transition-colors" aria-label="Menu" aria-expanded="false">
                <svg id="menuIcon" class="w-5 h-5 text-nuit" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg id="closeIcon" class="w-5 h-5 text-nuit hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Mobile Menu -->
        <div id="mobileMenu" class="mobile-menu closed md:hidden">
            <nav class="py-3 space-y-1 border-t border-gray-100" aria-label="Navigation mobile">
                <a href="<?= app_url() ?>" class="block px-4 py-2.5 text-sm font-medium rounded-xl <?= $currentPage === 'index' ? 'text-elec bg-blue-50 font-semibold' : 'text-gray-600 hover:bg-clair' ?>">
                    Accueil
                </a>
                <a href="<?= app_url('concours.php') ?>" class="block px-4 py-2.5 text-sm font-medium rounded-xl <?= in_array($currentPage, ['concours', 'qcm'], true) ? 'text-elec bg-blue-50 font-semibold' : 'text-gray-600 hover:bg-clair' ?>">
                    Concours &amp; QCM
                </a>
                <a href="<?= app_url('articles.php') ?>" class="block px-4 py-2.5 text-sm font-medium rounded-xl <?= in_array($currentPage, ['articles', 'article'], true) ? 'text-elec bg-blue-50 font-semibold' : 'text-gray-600 hover:bg-clair' ?>">
                    Articles &amp; Conseils
                </a>
                <?php if ($currentUser): ?>
                    <a href="<?= app_url('dashboard.php') ?>" class="block px-4 py-2.5 text-sm font-medium rounded-xl <?= $currentPage === 'dashboard' ? 'text-elec bg-blue-50 font-semibold' : 'text-gray-600 hover:bg-clair' ?>">
                        Tableau de bord
                    </a>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <a href="<?= app_url('admin.php') ?>" class="block px-4 py-2.5 text-sm font-medium rounded-xl <?= $currentPage === 'admin' ? 'text-elec bg-blue-50 font-semibold' : 'text-gray-600 hover:bg-clair' ?>">
                        Administration
                    </a>
                <?php endif; ?>
                <div class="pt-3 mt-2 border-t border-gray-100">
                    <?php if ($currentUser): ?>
                        <a href="<?= app_url('profile.php') ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-clair">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-elec to-violet flex items-center justify-center text-white text-xs font-bold">
                                <?= strtoupper(mb_substr($currentUser['pseudo'], 0, 1)) ?>
                            </div>
                            <span class="text-sm font-semibold text-nuit"><?= htmlspecialchars($currentUser['pseudo']) ?></span>
                        </a>
                        <a href="<?= app_url('api/logout.php') ?>" class="block px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50 rounded-xl">
                            Déconnexion
                        </a>
                    <?php else: ?>
                        <a href="<?= app_url('login.php') ?>" class="block px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-clair rounded-xl">
                            Se connecter
                        </a>
                        <a href="<?= app_url('login.php?mode=inscription') ?>" class="block mx-2 mt-2 text-center text-sm font-semibold text-white bg-elec hover:bg-blue-700 px-5 py-3 rounded-xl">
                            Créer un compte gratuit
                        </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('menuToggle');
    const menu = document.getElementById('mobileMenu');
    const menuIcon = document.getElementById('menuIcon');
    const closeIcon = document.getElementById('closeIcon');

    if (!toggle || !menu) return;
    toggle.addEventListener('click', function() {
        const isOpen = menu.classList.contains('open');
        menu.classList.toggle('open', !isOpen);
        menu.classList.toggle('closed', isOpen);
        menuIcon.classList.toggle('hidden', !isOpen);
        closeIcon.classList.toggle('hidden', isOpen);
        toggle.setAttribute('aria-expanded', String(!isOpen));
    });
});
</script>

<main class="flex-1">
