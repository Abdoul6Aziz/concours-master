<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_admin($pdo);

$currentAdmin = current_user($pdo);
$pageTitle = 'Administration';
include __DIR__ . '/includes/header.php';
?>

<style>
    .admin-tab.active { background-color: #3563F6; color: #ffffff; box-shadow: 0 4px 14px rgba(53,99,246,0.25); }
    .modal-backdrop { transition: opacity 0.2s ease; }
</style>

<section class="bg-clair min-h-screen py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Header -->
        <div class="bg-gradient-to-r from-nuit to-slate-800 rounded-2xl p-6 sm:p-8 text-white shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-xs font-semibold text-blue-200 mb-2">
                    Panneau de contrôle · <?= ucfirst($currentAdmin['role']) ?>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold">Administration Concours Master</h1>
                <p class="text-gray-300 text-sm mt-1">Gérez les concours, matières, questions QCM et comptes utilisateurs.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="<?= app_url('concours.php') ?>" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-sm font-semibold transition-colors">
                    Voir le site public
                </a>
            </div>
        </div>

        <!-- Tabs Navigation -->
        <div class="bg-white rounded-2xl p-2 shadow-sm border border-gray-100 flex flex-wrap gap-2">
            <button type="button" onclick="switchAdminTab('overview')" id="tab-overview" class="admin-tab active flex-1 sm:flex-none px-4 py-2.5 rounded-xl text-sm font-semibold transition-all">
                Vue d'ensemble
            </button>
            <button type="button" onclick="switchAdminTab('concours')" id="tab-concours" class="admin-tab flex-1 sm:flex-none px-4 py-2.5 rounded-xl text-sm font-semibold text-gray-600 hover:bg-clair transition-all">
                Concours &amp; Matières
            </button>
            <button type="button" onclick="switchAdminTab('questions')" id="tab-questions" class="admin-tab flex-1 sm:flex-none px-4 py-2.5 rounded-xl text-sm font-semibold text-gray-600 hover:bg-clair transition-all">
                Questions QCM
            </button>
            <button type="button" onclick="switchAdminTab('articles')" id="tab-articles" class="admin-tab flex-1 sm:flex-none px-4 py-2.5 rounded-xl text-sm font-semibold text-gray-600 hover:bg-clair transition-all">
                Articles &amp; Guides
            </button>
            <button type="button" onclick="switchAdminTab('users')" id="tab-users" class="admin-tab flex-1 sm:flex-none px-4 py-2.5 rounded-xl text-sm font-semibold text-gray-600 hover:bg-clair transition-all">
                Utilisateurs
            </button>
        </div>

        <!-- Global Toast -->
        <div id="adminToast" class="hidden fixed bottom-5 right-5 z-50 px-5 py-3.5 rounded-xl shadow-xl text-sm font-semibold text-white"></div>

        <!-- ==================== TAB 1 : OVERVIEW ==================== -->
        <div id="panel-overview" class="space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <p class="text-xs font-medium text-gray-500">Utilisateurs</p>
                    <p id="stat-users" class="text-3xl font-extrabold text-nuit mt-2">—</p>
                </div>
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <p class="text-xs font-medium text-gray-500">Concours</p>
                    <p id="stat-concours" class="text-3xl font-extrabold text-elec mt-2">—</p>
                </div>
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <p class="text-xs font-medium text-gray-500">Questions</p>
                    <p id="stat-questions" class="text-3xl font-extrabold text-violet mt-2">—</p>
                </div>
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <p class="text-xs font-medium text-gray-500">Tentatives QCM</p>
                    <p id="stat-attempts" class="text-3xl font-extrabold text-reussite mt-2">—</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Attempts -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h2 class="font-bold text-nuit">Activité récente</h2>
                    </div>
                    <div id="recentAttemptsList" class="divide-y divide-gray-100 text-sm">
                        <p class="p-6 text-gray-400 text-center">Chargement...</p>
                    </div>
                </div>

                <!-- Top Scores -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h2 class="font-bold text-nuit">Meilleurs scores</h2>
                    </div>
                    <div id="topScoresList" class="divide-y divide-gray-100 text-sm">
                        <p class="p-6 text-gray-400 text-center">Chargement...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== TAB 2 : CONCOURS ==================== -->
        <div id="panel-concours" class="hidden space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-nuit">Gestion des concours</h2>
                    <p class="text-xs text-gray-500">Créez, modifiez, publiez des concours et gérez leurs matières</p>
                </div>
                <button type="button" onclick="openConcoursModal()" class="px-5 py-2.5 rounded-xl bg-elec hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition-all">
                    + Ajouter un concours
                </button>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-clair text-xs uppercase text-gray-500 font-semibold">
                                <th class="px-5 py-3.5">Nom</th>
                                <th class="px-5 py-3.5">Domaine</th>
                                <th class="px-5 py-3.5">Matières</th>
                                <th class="px-5 py-3.5">Questions</th>
                                <th class="px-5 py-3.5">Statut</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="concoursTableBody" class="divide-y divide-gray-100 text-sm">
                            <tr><td colspan="6" class="p-6 text-center text-gray-400">Chargement...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ==================== TAB 3 : QUESTIONS ==================== -->
        <div id="panel-questions" class="hidden space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-1">
                    <select id="qConcoursFilter" onchange="loadQuestions()" class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm text-nuit outline-none focus:border-elec min-w-[220px]">
                        <option value="0">Tous les concours</option>
                    </select>
                    <input type="text" id="qSearchInput" oninput="renderQuestionsTable()" placeholder="Filtrer par énoncé..."
                           class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm text-nuit outline-none focus:border-elec flex-1">
                </div>
                <button type="button" onclick="openQuestionModal()" class="px-5 py-2.5 rounded-xl bg-elec hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition-all">
                    + Ajouter une question
                </button>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-clair text-xs uppercase text-gray-500 font-semibold">
                                <th class="px-5 py-3.5">Énoncé</th>
                                <th class="px-5 py-3.5">Matière</th>
                                <th class="px-5 py-3.5">Type / Diff.</th>
                                <th class="px-5 py-3.5">Options</th>
                                <th class="px-5 py-3.5">Statut</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="questionsTableBody" class="divide-y divide-gray-100 text-sm">
                            <tr><td colspan="6" class="p-6 text-center text-gray-400">Chargement...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ==================== TAB 4 : ARTICLES ==================== -->
        <div id="panel-articles" class="hidden space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-nuit">Articles &amp; Guides</h2>
                    <p class="text-xs text-gray-500">Publiez des fiches de révision, actualités et conseils méthodologiques</p>
                </div>
                <button type="button" onclick="openArticleModal()" class="px-5 py-2.5 rounded-xl bg-elec hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition-all">
                    + Nouvel article
                </button>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-clair text-xs uppercase text-gray-500 font-semibold">
                                <th class="px-5 py-3.5">Titre</th>
                                <th class="px-5 py-3.5">Catégorie</th>
                                <th class="px-5 py-3.5">Auteur</th>
                                <th class="px-5 py-3.5">Statut</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="articlesTableBody" class="divide-y divide-gray-100 text-sm">
                            <tr><td colspan="5" class="p-6 text-center text-gray-400">Chargement...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ==================== TAB 5 : USERS ==================== -->
        <div id="panel-users" class="hidden space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-nuit">Gestion des utilisateurs</h2>
                    <p class="text-xs text-gray-500">Modifiez les rôles ou gérez les comptes inscrits</p>
                </div>
                <input type="text" id="uSearchInput" oninput="renderUsersTable()" placeholder="Rechercher pseudo ou e-mail..."
                       class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm text-nuit outline-none focus:border-elec sm:w-72">
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-clair text-xs uppercase text-gray-500 font-semibold">
                                <th class="px-5 py-3.5">Utilisateur</th>
                                <th class="px-5 py-3.5">E-mail</th>
                                <th class="px-5 py-3.5">Tentatives</th>
                                <th class="px-5 py-3.5">Rôle</th>
                                <th class="px-5 py-3.5">Inscrit le</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody" class="divide-y divide-gray-100 text-sm">
                            <tr><td colspan="6" class="p-6 text-center text-gray-400">Chargement...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- ==================== MODAL CONCOURS ==================== -->
<div id="concoursModal" class="hidden fixed inset-0 z-50 bg-nuit/50 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 id="cModalTitle" class="text-lg font-bold text-nuit">Ajouter un concours</h3>
            <button type="button" onclick="closeModal('concoursModal')" class="text-gray-400 hover:text-nuit text-2xl leading-none">&times;</button>
        </div>
        <form id="concoursForm" onsubmit="saveConcours(event)" class="space-y-4">
            <input type="hidden" id="cId">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nom du concours *</label>
                <input type="text" id="cNom" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Domaine</label>
                <input type="text" id="cDomaine" placeholder="Ex : Administration publique, Finances..." class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea id="cDesc" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Conditions d'accès</label>
                <textarea id="cCond" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec"></textarea>
            </div>
            <label class="flex items-center gap-2 text-sm font-medium text-nuit cursor-pointer">
                <input type="checkbox" id="cPublie" class="w-4 h-4 rounded text-elec">
                Publier ce concours (visible au grand public)
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('concoursModal')" class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50">Annuler</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-elec hover:bg-blue-700 text-white text-sm font-semibold">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL MATIERES ==================== -->
<div id="matieresModal" class="hidden fixed inset-0 z-50 bg-nuit/50 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 id="mModalTitle" class="text-lg font-bold text-nuit">Matières</h3>
            <button type="button" onclick="closeModal('matieresModal')" class="text-gray-400 hover:text-nuit text-2xl leading-none">&times;</button>
        </div>
        <form onsubmit="addMatiere(event)" class="flex gap-2 mb-4">
            <input type="hidden" id="mConcoursId">
            <input type="text" id="mNom" required placeholder="Nouvelle matière..." class="flex-1 px-3.5 py-2 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec">
            <button type="submit" class="px-4 py-2 rounded-xl bg-elec text-white text-sm font-semibold hover:bg-blue-700">Ajouter</button>
        </form>
        <div id="matieresList" class="space-y-2 max-h-64 overflow-y-auto text-sm"></div>
    </div>
</div>

<!-- ==================== MODAL QUESTION ==================== -->
<div id="questionModal" class="hidden fixed inset-0 z-50 bg-nuit/50 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 id="qModalTitle" class="text-lg font-bold text-nuit">Ajouter une question</h3>
            <button type="button" onclick="closeModal('questionModal')" class="text-gray-400 hover:text-nuit text-2xl leading-none">&times;</button>
        </div>
        <form id="questionForm" onsubmit="saveQuestion(event)" class="space-y-4">
            <input type="hidden" id="qId">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Concours *</label>
                    <select id="qConcoursId" required onchange="loadMatieresDropdown(this.value)" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec"></select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Matière</label>
                    <select id="qMatiereId" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec">
                        <option value="">Aucune matière</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Énoncé de la question *</label>
                <textarea id="qEnonce" rows="3" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec"></textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Difficulté</label>
                    <select id="qDifficulte" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec">
                        <option value="1">1 — Facile</option>
                        <option value="2">2 — Moyen</option>
                        <option value="3">3 — Difficile</option>
                    </select>
                </div>
                <label class="flex items-center gap-2 text-sm font-medium text-nuit pt-5 cursor-pointer">
                    <input type="checkbox" id="qMultiple" class="w-4 h-4 rounded text-elec">
                    Choix multiples
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-nuit pt-5 cursor-pointer">
                    <input type="checkbox" id="qPublie" checked class="w-4 h-4 rounded text-elec">
                    Question publiée
                </label>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="text-sm font-medium text-gray-700">Options de réponse * (cochez la ou les bonnes réponses)</label>
                    <button type="button" onclick="addOptionRow()" class="text-xs font-semibold text-elec hover:underline">+ Ajouter une option</button>
                </div>
                <div id="qOptionsList" class="space-y-2"></div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Explication pédagogique (affichée lors de la correction)</label>
                <textarea id="qExplication" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('questionModal')" class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50">Annuler</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-elec hover:bg-blue-700 text-white text-sm font-semibold">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL ARTICLE ==================== -->
<div id="articleModal" class="hidden fixed inset-0 z-50 bg-nuit/50 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 id="aModalTitle" class="text-lg font-bold text-nuit">Nouvel article</h3>
            <button type="button" onclick="closeModal('articleModal')" class="text-gray-400 hover:text-nuit text-2xl leading-none">&times;</button>
        </div>
        <form onsubmit="saveArticle(event)" class="space-y-4">
            <input type="hidden" id="aId">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Titre de l'article *</label>
                <input type="text" id="aTitre" required class="cm-input px-3.5 py-2.5 text-sm">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie</label>
                    <select id="aCategorie" class="cm-input px-3.5 py-2.5 text-sm">
                        <option value="Guides Concours">Guides Concours</option>
                        <option value="Fiches de révision">Fiches de révision</option>
                        <option value="Méthodologie">Méthodologie</option>
                        <option value="Stratégie QCM">Stratégie QCM</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Temps lecture (min)</label>
                    <input type="number" id="aTemps" min="1" max="60" value="4" class="cm-input px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Auteur</label>
                    <input type="text" id="aAuteur" value="Rédaction Concours Master" class="cm-input px-3.5 py-2.5 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Résumé (affiché sur la carte) *</label>
                <textarea id="aResume" rows="2" required class="cm-input px-3.5 py-2.5 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Contenu (HTML simple accepté : &lt;p&gt;, &lt;h2&gt;, &lt;ul&gt;, &lt;li&gt;, &lt;blockquote&gt;) *</label>
                <textarea id="aContenu" rows="7" required class="cm-input px-3.5 py-2.5 text-sm font-mono"></textarea>
            </div>
            <label class="flex items-center gap-2 text-sm font-medium text-nuit cursor-pointer">
                <input type="checkbox" id="aPublie" checked class="w-4 h-4 rounded text-elec">
                Publier cet article
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('articleModal')" class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50">Annuler</button>
                <button type="submit" class="px-5 py-2.5 cm-btn-primary text-sm">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
const BASE = <?= json_encode(app_base()) ?>;
const CURRENT_USER_ID = <?= (int)$currentAdmin['id'] ?>;

let concoursCache = [];
let questionsCache = [];
let articlesCache = [];
let usersCache = [];

function esc(str) {
    const d = document.createElement('div');
    d.textContent = str ?? '';
    return d.innerHTML;
}

function toast(msg, ok = true) {
    const el = document.getElementById('adminToast');
    el.textContent = msg;
    el.className = `fixed bottom-5 right-5 z-50 px-5 py-3.5 rounded-xl shadow-xl text-sm font-semibold text-white ${ok ? 'bg-reussite' : 'bg-red-600'}`;
    el.classList.remove('hidden');
    setTimeout(() => el.classList.add('hidden'), 3200);
}

function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
}

function switchAdminTab(tab) {
    ['overview', 'concours', 'questions', 'articles', 'users'].forEach(t => {
        document.getElementById('panel-' + t).classList.toggle('hidden', t !== tab);
        const btn = document.getElementById('tab-' + t);
        if (t === tab) {
            btn.classList.add('active');
            btn.classList.remove('text-gray-600');
        } else {
            btn.classList.remove('active');
            btn.classList.add('text-gray-600');
        }
    });

    if (tab === 'overview') loadStats();
    if (tab === 'concours') loadConcours();
    if (tab === 'questions') loadQuestions();
    if (tab === 'articles') loadArticles();
    if (tab === 'users') loadUsers();
}

// ==================== STATS ====================
async function loadStats() {
    try {
        const res = await fetch(BASE + '/api/admin/stats.php', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (!data.success) return;

        document.getElementById('stat-users').textContent = data.totals.users ?? 0;
        document.getElementById('stat-concours').textContent = data.totals.concours ?? 0;
        document.getElementById('stat-questions').textContent = data.totals.questions ?? 0;
        document.getElementById('stat-attempts').textContent = data.totals.attempts ?? 0;

        const recEl = document.getElementById('recentAttemptsList');
        if (!data.recent_attempts || data.recent_attempts.length === 0) {
            recEl.innerHTML = '<p class="p-6 text-gray-400 text-center">Aucune tentative enregistrée.</p>';
        } else {
            recEl.innerHTML = data.recent_attempts.map(a => `
                <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-nuit">${esc(a.pseudo)} <span class="text-gray-400 font-normal">· ${esc(a.concours_nom)}</span></p>
                        <p class="text-xs text-gray-400">${esc(a.mode)} · ${esc(a.created_at)}</p>
                    </div>
                    <span class="font-bold text-elec">${a.score ?? 0}/${a.total ?? 0}</span>
                </div>
            `).join('');
        }

        const topEl = document.getElementById('topScoresList');
        if (!data.top_scores || data.top_scores.length === 0) {
            topEl.innerHTML = '<p class="p-6 text-gray-400 text-center">Aucun score disponible.</p>';
        } else {
            topEl.innerHTML = data.top_scores.map((s, idx) => `
                <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-6 h-6 rounded-full bg-clair text-xs font-bold text-nuit flex items-center justify-center">${idx + 1}</span>
                        <div>
                            <p class="font-semibold text-nuit">${esc(s.pseudo)}</p>
                            <p class="text-xs text-gray-400">${esc(s.concours_nom)}</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-green-50 text-reussite font-bold text-xs">${s.pct}% (${s.score}/${s.total})</span>
                </div>
            `).join('');
        }
    } catch (e) {}
}

// ==================== CONCOURS ====================
async function loadConcours() {
    try {
        const res = await fetch(BASE + '/api/admin/concours.php', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (!data.success) return;
        concoursCache = data.data || [];
        renderConcoursTable();
        populateConcoursSelects();
    } catch (e) {}
}

function populateConcoursSelects() {
    const filterSel = document.getElementById('qConcoursFilter');
    const modalSel = document.getElementById('qConcoursId');
    const curFilter = filterSel.value;

    filterSel.innerHTML = '<option value="0">Tous les concours</option>' +
        concoursCache.map(c => `<option value="${c.id}">${esc(c.nom)}</option>`).join('');
    filterSel.value = curFilter || '0';

    modalSel.innerHTML = concoursCache.map(c => `<option value="${c.id}">${esc(c.nom)}</option>`).join('');
}

function renderConcoursTable() {
    const tbody = document.getElementById('concoursTableBody');
    if (concoursCache.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-gray-400">Aucun concours créé.</td></tr>';
        return;
    }

    tbody.innerHTML = concoursCache.map(c => `
        <tr class="hover:bg-clair/50">
            <td class="px-5 py-4 font-semibold text-nuit">${esc(c.nom)}</td>
            <td class="px-5 py-4 text-gray-500">${esc(c.domaine || '—')}</td>
            <td class="px-5 py-4">
                <button type="button" onclick="openMatieresModal(${c.id}, ${JSON.stringify(c.nom)})" class="text-xs font-semibold text-violet hover:underline">
                    ${c.matieres_count} matière(s)
                </button>
            </td>
            <td class="px-5 py-4 text-gray-600">${c.questions_count}</td>
            <td class="px-5 py-4">
                <button type="button" onclick="toggleConcoursPublish(${c.id}, ${c.publie ? 0 : 1})"
                        class="px-2.5 py-1 rounded-full text-xs font-semibold ${c.publie ? 'bg-green-100 text-reussite' : 'bg-gray-100 text-gray-500'}">
                    ${c.publie ? 'Publié' : 'Brouillon'}
                </button>
            </td>
            <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                <button type="button" onclick="editConcours(${c.id})" class="text-xs font-semibold text-elec hover:underline">Modifier</button>
                <button type="button" onclick="deleteConcours(${c.id})" class="text-xs font-semibold text-red-500 hover:underline">Supprimer</button>
            </td>
        </tr>
    `).join('');
}

function openConcoursModal() {
    document.getElementById('cModalTitle').textContent = 'Ajouter un concours';
    document.getElementById('cId').value = '';
    document.getElementById('cNom').value = '';
    document.getElementById('cDomaine').value = '';
    document.getElementById('cDesc').value = '';
    document.getElementById('cCond').value = '';
    document.getElementById('cPublie').checked = true;
    document.getElementById('concoursModal').classList.remove('hidden');
}

function editConcours(id) {
    const c = concoursCache.find(x => Number(x.id) === Number(id));
    if (!c) return;
    document.getElementById('cModalTitle').textContent = 'Modifier le concours';
    document.getElementById('cId').value = c.id;
    document.getElementById('cNom').value = c.nom || '';
    document.getElementById('cDomaine').value = c.domaine || '';
    document.getElementById('cDesc').value = c.description || '';
    document.getElementById('cCond').value = c.conditions || '';
    document.getElementById('cPublie').checked = Boolean(Number(c.publie));
    document.getElementById('concoursModal').classList.remove('hidden');
}

async function saveConcours(e) {
    e.preventDefault();
    const id = document.getElementById('cId').value;
    const payload = {
        nom: document.getElementById('cNom').value.trim(),
        domaine: document.getElementById('cDomaine').value.trim(),
        description: document.getElementById('cDesc').value.trim(),
        conditions: document.getElementById('cCond').value.trim(),
        publie: document.getElementById('cPublie').checked ? 1 : 0
    };
    if (id) payload.id = Number(id);

    const res = await fetch(BASE + '/api/admin/concours.php', {
        method: id ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    toast(data.message || 'Terminé', data.success);
    if (data.success) {
        closeModal('concoursModal');
        await loadConcours();
    }
}

async function toggleConcoursPublish(id, publie) {
    const res = await fetch(BASE + '/api/admin/concours.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ id, publie })
    });
    const data = await res.json();
    toast(data.message || 'Statut mis à jour', data.success);
    if (data.success) loadConcours();
}

async function deleteConcours(id) {
    if (!confirm('Supprimer ce concours et toutes ses questions ?')) return;
    const res = await fetch(BASE + '/api/admin/concours.php?id=' + id, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json' }
    });
    const data = await res.json();
    toast(data.message || 'Supprimé', data.success);
    if (data.success) loadConcours();
}

// ==================== MATIERES ====================
async function openMatieresModal(concoursId, concoursNom) {
    document.getElementById('mModalTitle').textContent = 'Matières — ' + concoursNom;
    document.getElementById('mConcoursId').value = concoursId;
    document.getElementById('mNom').value = '';
    document.getElementById('matieresModal').classList.remove('hidden');
    await loadMatieresList(concoursId);
}

async function loadMatieresList(concoursId) {
    const listEl = document.getElementById('matieresList');
    listEl.innerHTML = '<p class="text-gray-400 text-center py-4">Chargement...</p>';
    const res = await fetch(BASE + '/api/admin/matieres.php?concours_id=' + concoursId, { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    const rows = data.data || [];
    if (rows.length === 0) {
        listEl.innerHTML = '<p class="text-gray-400 text-center py-4">Aucune matière pour ce concours.</p>';
        return;
    }
    listEl.innerHTML = rows.map(m => `
        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-clair">
            <span class="font-medium text-nuit">${esc(m.nom)} <span class="text-xs text-gray-400">(${m.questions_count} q.)</span></span>
            <button type="button" onclick="deleteMatiere(${m.id}, ${concoursId})" class="text-xs font-semibold text-red-500 hover:underline">Supprimer</button>
        </div>
    `).join('');
}

async function addMatiere(e) {
    e.preventDefault();
    const concours_id = Number(document.getElementById('mConcoursId').value);
    const nom = document.getElementById('mNom').value.trim();
    const res = await fetch(BASE + '/api/admin/matieres.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ concours_id, nom })
    });
    const data = await res.json();
    toast(data.message || 'Ajoutée', data.success);
    if (data.success) {
        document.getElementById('mNom').value = '';
        await loadMatieresList(concours_id);
        loadConcours();
    }
}

async function deleteMatiere(id, concoursId) {
    if (!confirm('Supprimer cette matière ?')) return;
    const res = await fetch(BASE + '/api/admin/matieres.php?id=' + id, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json' }
    });
    const data = await res.json();
    toast(data.message || 'Supprimée', data.success);
    if (data.success) {
        await loadMatieresList(concoursId);
        loadConcours();
    }
}

// ==================== QUESTIONS ====================
async function loadQuestions() {
    if (concoursCache.length === 0) await loadConcours();
    const cid = document.getElementById('qConcoursFilter').value || 0;
    const url = BASE + '/api/admin/questions.php' + (Number(cid) > 0 ? '?concours_id=' + cid : '');
    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    if (!data.success) return;
    questionsCache = data.data || [];
    renderQuestionsTable();
}

function renderQuestionsTable() {
    const tbody = document.getElementById('questionsTableBody');
    const q = (document.getElementById('qSearchInput').value || '').toLowerCase().trim();
    const rows = questionsCache.filter(item => !q || (item.enonce || '').toLowerCase().includes(q));

    if (rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-gray-400">Aucune question trouvée.</td></tr>';
        return;
    }

    const diffMap = { 1: 'Facile', 2: 'Moyen', 3: 'Difficile' };
    tbody.innerHTML = rows.map(item => `
        <tr class="hover:bg-clair/50">
            <td class="px-5 py-4 max-w-md">
                <p class="font-medium text-nuit line-clamp-2">${esc(item.enonce)}</p>
            </td>
            <td class="px-5 py-4 text-gray-500">${esc(item.matiere_nom || '—')}</td>
            <td class="px-5 py-4 text-xs">
                <span class="px-2 py-1 rounded bg-blue-50 text-elec font-semibold">${item.multiple ? 'Multiple' : 'Unique'}</span>
                <span class="ml-1 text-gray-500">${diffMap[item.difficulte] || 'Facile'}</span>
            </td>
            <td class="px-5 py-4 text-gray-600">${(item.options || []).length}</td>
            <td class="px-5 py-4">
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold ${item.publie ? 'bg-green-100 text-reussite' : 'bg-gray-100 text-gray-500'}">
                    ${item.publie ? 'Publiée' : 'Brouillon'}
                </span>
            </td>
            <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                <button type="button" onclick="editQuestion(${item.id})" class="text-xs font-semibold text-elec hover:underline">Modifier</button>
                <button type="button" onclick="deleteQuestion(${item.id})" class="text-xs font-semibold text-red-500 hover:underline">Supprimer</button>
            </td>
        </tr>
    `).join('');
}

async function loadMatieresDropdown(concoursId, selectedMatiereId = '') {
    const sel = document.getElementById('qMatiereId');
    sel.innerHTML = '<option value="">Aucune matière</option>';
    if (!concoursId) return;
    const res = await fetch(BASE + '/api/admin/matieres.php?concours_id=' + concoursId, { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    (data.data || []).forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.id;
        opt.textContent = m.nom;
        if (String(m.id) === String(selectedMatiereId)) opt.selected = true;
        sel.appendChild(opt);
    });
}

function addOptionRow(texte = '', isCorrect = false) {
    const list = document.getElementById('qOptionsList');
    const row = document.createElement('div');
    row.className = 'flex items-center gap-2 option-row';
    row.innerHTML = `
        <input type="checkbox" class="opt-correct w-4 h-4 rounded text-reussite flex-shrink-0" title="Bonne réponse" ${isCorrect ? 'checked' : ''}>
        <input type="text" required placeholder="Texte de la réponse..." value="${esc(texte)}"
               class="opt-text flex-1 px-3 py-2 rounded-xl border border-gray-200 text-sm outline-none focus:border-elec">
        <button type="button" onclick="this.parentElement.remove()" class="px-2.5 py-2 text-red-500 hover:bg-red-50 rounded-lg text-sm font-bold" title="Retirer">&times;</button>
    `;
    list.appendChild(row);
}

async function openQuestionModal() {
    if (concoursCache.length === 0) await loadConcours();
    if (concoursCache.length === 0) {
        toast('Créez d\'abord un concours.', false);
        return;
    }
    document.getElementById('qModalTitle').textContent = 'Ajouter une question';
    document.getElementById('qId').value = '';
    const filterCid = document.getElementById('qConcoursFilter').value;
    const defaultCid = Number(filterCid) > 0 ? filterCid : concoursCache[0].id;
    document.getElementById('qConcoursId').value = defaultCid;
    await loadMatieresDropdown(defaultCid);
    document.getElementById('qEnonce').value = '';
    document.getElementById('qExplication').value = '';
    document.getElementById('qDifficulte').value = '1';
    document.getElementById('qMultiple').checked = false;
    document.getElementById('qPublie').checked = true;
    document.getElementById('qOptionsList').innerHTML = '';
    addOptionRow('', true);
    addOptionRow('', false);
    addOptionRow('', false);
    addOptionRow('', false);
    document.getElementById('questionModal').classList.remove('hidden');
}

async function editQuestion(id) {
    const q = questionsCache.find(x => Number(x.id) === Number(id));
    if (!q) return;
    document.getElementById('qModalTitle').textContent = 'Modifier la question';
    document.getElementById('qId').value = q.id;
    document.getElementById('qConcoursId').value = q.concours_id;
    await loadMatieresDropdown(q.concours_id, q.matiere_id || '');
    document.getElementById('qEnonce').value = q.enonce || '';
    document.getElementById('qExplication').value = q.explication || '';
    document.getElementById('qDifficulte').value = String(q.difficulte || 1);
    document.getElementById('qMultiple').checked = Boolean(Number(q.multiple));
    document.getElementById('qPublie').checked = Boolean(Number(q.publie));

    const list = document.getElementById('qOptionsList');
    list.innerHTML = '';
    (q.options || []).forEach(opt => addOptionRow(opt.texte, Boolean(Number(opt.is_correct))));
    if ((q.options || []).length === 0) {
        addOptionRow('', true);
        addOptionRow('', false);
    }
    document.getElementById('questionModal').classList.remove('hidden');
}

async function saveQuestion(e) {
    e.preventDefault();
    const id = document.getElementById('qId').value;
    const rows = document.querySelectorAll('#qOptionsList .option-row');
    const options = [];
    rows.forEach(r => {
        const texte = r.querySelector('.opt-text').value.trim();
        const is_correct = r.querySelector('.opt-correct').checked ? 1 : 0;
        if (texte) options.push({ texte, is_correct });
    });

    if (options.length < 2) {
        toast('Veuillez saisir au moins 2 options.', false);
        return;
    }
    if (!options.some(o => o.is_correct === 1)) {
        toast('Cochez au moins une bonne réponse.', false);
        return;
    }

    const matVal = document.getElementById('qMatiereId').value;
    const payload = {
        concours_id: Number(document.getElementById('qConcoursId').value),
        matiere_id: matVal ? Number(matVal) : null,
        enonce: document.getElementById('qEnonce').value.trim(),
        explication: document.getElementById('qExplication').value.trim(),
        difficulte: Number(document.getElementById('qDifficulte').value),
        multiple: document.getElementById('qMultiple').checked ? 1 : 0,
        publie: document.getElementById('qPublie').checked ? 1 : 0,
        options
    };
    if (id) payload.id = Number(id);

    const res = await fetch(BASE + '/api/admin/questions.php', {
        method: id ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    toast(data.message || 'Question enregistrée', data.success);
    if (data.success) {
        closeModal('questionModal');
        await loadQuestions();
        loadConcours();
    }
}

async function deleteQuestion(id) {
    if (!confirm('Supprimer cette question ?')) return;
    const res = await fetch(BASE + '/api/admin/questions.php?id=' + id, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json' }
    });
    const data = await res.json();
    toast(data.message || 'Supprimée', data.success);
    if (data.success) {
        loadQuestions();
        loadConcours();
    }
}

// ==================== ARTICLES ====================
async function loadArticles() {
    const res = await fetch(BASE + '/api/admin/articles.php', { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    if (!data.success) return;
    articlesCache = data.data || [];
    renderArticlesTable();
}

function renderArticlesTable() {
    const tbody = document.getElementById('articlesTableBody');
    if (articlesCache.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-gray-400">Aucun article créé.</td></tr>';
        return;
    }
    tbody.innerHTML = articlesCache.map(a => `
        <tr class="hover:bg-clair/50">
            <td class="px-5 py-4 font-semibold text-nuit max-w-md">${esc(a.titre)}</td>
            <td class="px-5 py-4"><span class="px-2.5 py-1 rounded-lg bg-blue-50 text-elec text-xs font-semibold">${esc(a.categorie)}</span></td>
            <td class="px-5 py-4 text-gray-500">${esc(a.auteur)}</td>
            <td class="px-5 py-4">
                <button type="button" onclick="toggleArticlePublish(${a.id}, ${a.publie ? 0 : 1})"
                        class="px-2.5 py-1 rounded-full text-xs font-semibold ${a.publie ? 'bg-green-100 text-reussite' : 'bg-gray-100 text-gray-500'}">
                    ${a.publie ? 'Publié' : 'Brouillon'}
                </button>
            </td>
            <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                <button type="button" onclick="editArticle(${a.id})" class="text-xs font-semibold text-elec hover:underline">Modifier</button>
                <button type="button" onclick="deleteArticle(${a.id})" class="text-xs font-semibold text-red-500 hover:underline">Supprimer</button>
            </td>
        </tr>
    `).join('');
}

function openArticleModal() {
    document.getElementById('aModalTitle').textContent = 'Nouvel article';
    document.getElementById('aId').value = '';
    document.getElementById('aTitre').value = '';
    document.getElementById('aCategorie').value = 'Guides Concours';
    document.getElementById('aTemps').value = '4';
    document.getElementById('aAuteur').value = 'Rédaction Concours Master';
    document.getElementById('aResume').value = '';
    document.getElementById('aContenu').value = '<p></p>';
    document.getElementById('aPublie').checked = true;
    document.getElementById('articleModal').classList.remove('hidden');
}

function editArticle(id) {
    const a = articlesCache.find(x => Number(x.id) === Number(id));
    if (!a) return;
    document.getElementById('aModalTitle').textContent = 'Modifier l\'article';
    document.getElementById('aId').value = a.id;
    document.getElementById('aTitre').value = a.titre || '';
    document.getElementById('aCategorie').value = a.categorie || 'Méthodologie';
    document.getElementById('aTemps').value = String(a.temps_lecture || 4);
    document.getElementById('aAuteur').value = a.auteur || 'Rédaction Concours Master';
    document.getElementById('aResume').value = a.resume || '';
    document.getElementById('aContenu').value = a.contenu || '';
    document.getElementById('aPublie').checked = Boolean(Number(a.publie));
    document.getElementById('articleModal').classList.remove('hidden');
}

async function saveArticle(e) {
    e.preventDefault();
    const id = document.getElementById('aId').value;
    const payload = {
        titre: document.getElementById('aTitre').value.trim(),
        categorie: document.getElementById('aCategorie').value,
        temps_lecture: Number(document.getElementById('aTemps').value) || 4,
        auteur: document.getElementById('aAuteur').value.trim(),
        resume: document.getElementById('aResume').value.trim(),
        contenu: document.getElementById('aContenu').value.trim(),
        publie: document.getElementById('aPublie').checked ? 1 : 0
    };
    if (id) payload.id = Number(id);

    const res = await fetch(BASE + '/api/admin/articles.php', {
        method: id ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    toast(data.message || 'Article enregistré', data.success);
    if (data.success) {
        closeModal('articleModal');
        loadArticles();
    }
}

async function toggleArticlePublish(id, publie) {
    const res = await fetch(BASE + '/api/admin/articles.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ id, publie })
    });
    const data = await res.json();
    toast(data.message || 'Statut mis à jour', data.success);
    if (data.success) loadArticles();
}

async function deleteArticle(id) {
    if (!confirm('Supprimer définitivement cet article ?')) return;
    const res = await fetch(BASE + '/api/admin/articles.php?id=' + id, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json' }
    });
    const data = await res.json();
    toast(data.message || 'Article supprimé', data.success);
    if (data.success) loadArticles();
}

// ==================== USERS ====================
async function loadUsers() {
    const res = await fetch(BASE + '/api/admin/users.php', { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    if (!data.success) return;
    usersCache = data.data || [];
    renderUsersTable();
}

function renderUsersTable() {
    const tbody = document.getElementById('usersTableBody');
    const q = (document.getElementById('uSearchInput').value || '').toLowerCase().trim();
    const rows = usersCache.filter(u => !q || u.pseudo.toLowerCase().includes(q) || u.email.toLowerCase().includes(q));

    if (rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-gray-400">Aucun utilisateur trouvé.</td></tr>';
        return;
    }

    tbody.innerHTML = rows.map(u => {
        const isSelf = Number(u.id) === CURRENT_USER_ID;
        return `
        <tr class="hover:bg-clair/50">
            <td class="px-5 py-4 font-semibold text-nuit">${esc(u.pseudo)} ${isSelf ? '<span class="text-xs text-elec">(vous)</span>' : ''}</td>
            <td class="px-5 py-4 text-gray-500">${esc(u.email)}</td>
            <td class="px-5 py-4 text-gray-600">${u.attempts_count}</td>
            <td class="px-5 py-4">
                <select ${isSelf ? 'disabled' : ''} onchange="changeUserRole(${u.id}, this.value)"
                        class="px-2.5 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-nuit disabled:opacity-60">
                    <option value="etudiant" ${u.role === 'etudiant' ? 'selected' : ''}>Étudiant</option>
                    <option value="editeur" ${u.role === 'editeur' ? 'selected' : ''}>Éditeur</option>
                    <option value="admin" ${u.role === 'admin' ? 'selected' : ''}>Admin</option>
                </select>
            </td>
            <td class="px-5 py-4 text-gray-500">${esc((u.created_at || '').slice(0, 10))}</td>
            <td class="px-5 py-4 text-right">
                ${isSelf ? '<span class="text-xs text-gray-300">—</span>' : `<button type="button" onclick="deleteUser(${u.id})" class="text-xs font-semibold text-red-500 hover:underline">Supprimer</button>`}
            </td>
        </tr>`;
    }).join('');
}

async function changeUserRole(id, role) {
    const res = await fetch(BASE + '/api/admin/users.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ id, role })
    });
    const data = await res.json();
    toast(data.message || 'Rôle mis à jour', data.success);
    if (!data.success) loadUsers();
}

async function deleteUser(id) {
    if (!confirm('Supprimer définitivement cet utilisateur et son historique ?')) return;
    const res = await fetch(BASE + '/api/admin/users.php?id=' + id, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json' }
    });
    const data = await res.json();
    toast(data.message || 'Utilisateur supprimé', data.success);
    if (data.success) {
        loadUsers();
        loadStats();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadStats();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
