<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_login();

$user = current_user($pdo);
$userId = (int)$user['id'];

$stmt = $pdo->prepare(
    'SELECT COUNT(*) AS attempts_count,
            COALESCE(AVG(CASE WHEN total > 0 THEN (score * 100.0 / total) END), 0) AS avg_score,
            COALESCE(SUM(total), 0) AS total_questions
     FROM attempts WHERE user_id = ?'
);
$stmt->execute([$userId]);
$stats = $stmt->fetch();

$roleLabels = [
    'admin'    => ['Administrateur', 'bg-purple-100 text-violet'],
    'editeur'  => ['Éditeur', 'bg-blue-100 text-elec'],
    'etudiant' => ['Candidat', 'bg-green-100 text-reussite'],
];
$roleInfo = $roleLabels[$user['role']] ?? ['Candidat', 'bg-gray-100 text-gray-600'];

$pageTitle = 'Mon Profil';
include __DIR__ . '/includes/header.php';
?>

<section class="bg-clair min-h-screen py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl mx-auto space-y-6">

        <!-- Profile Header Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8 flex flex-col sm:flex-row items-center gap-6">
            <div class="w-20 h-20 rounded-full bg-gradient-to-br from-elec to-violet flex items-center justify-center text-white text-3xl font-extrabold shadow-lg flex-shrink-0" id="avatarInitial">
                <?= strtoupper(mb_substr($user['pseudo'], 0, 1)) ?>
            </div>
            <div class="text-center sm:text-left flex-1">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-1">
                    <h1 class="text-2xl font-extrabold text-nuit" id="displayPseudo"><?= htmlspecialchars($user['pseudo']) ?></h1>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $roleInfo[1] ?>"><?= $roleInfo[0] ?></span>
                </div>
                <p class="text-sm text-gray-500"><?= htmlspecialchars($user['email']) ?></p>
                <p class="text-xs text-gray-400 mt-1">Membre depuis le <?= date('d/m/Y', strtotime($user['created_at'])) ?></p>
            </div>
            <a href="<?= app_url('api/logout.php') ?>"
               class="px-4 py-2.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-sm font-semibold transition-colors">
                Déconnexion
            </a>
        </div>

        <!-- Stats Summary -->
        <div class="grid grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 text-center">
                <p class="text-2xl font-extrabold text-nuit"><?= (int)$stats['attempts_count'] ?></p>
                <p class="text-xs text-gray-500 mt-1">QCM réalisés</p>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 text-center">
                <p class="text-2xl font-extrabold text-elec"><?= round((float)$stats['avg_score'], 1) ?> %</p>
                <p class="text-xs text-gray-500 mt-1">Score moyen</p>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 text-center">
                <p class="text-2xl font-extrabold text-violet"><?= (int)$stats['total_questions'] ?></p>
                <p class="text-xs text-gray-500 mt-1">Questions traitées</p>
            </div>
        </div>

        <!-- Edit Pseudo -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
            <h2 class="text-lg font-bold text-nuit mb-4">Informations personnelles</h2>
            <div id="pseudoMsg" class="hidden mb-4 p-3 rounded-xl text-sm font-medium"></div>
            <form onsubmit="updatePseudo(event)" class="space-y-4">
                <div>
                    <label for="pseudoInput" class="block text-sm font-medium text-gray-700 mb-1.5">Pseudonyme</label>
                    <input type="text" id="pseudoInput" required minlength="2" maxlength="100"
                           value="<?= htmlspecialchars($user['pseudo']) ?>"
                           class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit outline-none focus:border-elec focus:ring-2 focus:ring-elec/10">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Adresse e-mail (non modifiable)</label>
                    <input type="email" readonly value="<?= htmlspecialchars($user['email']) ?>"
                           class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm text-gray-500 cursor-not-allowed">
                </div>
                <button type="submit" class="px-6 py-3 rounded-xl bg-elec hover:bg-blue-700 text-white text-sm font-semibold transition-all shadow-sm">
                    Enregistrer le pseudo
                </button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
            <h2 class="text-lg font-bold text-nuit mb-4">Sécurité — Changer le mot de passe</h2>
            <div id="pwdMsg" class="hidden mb-4 p-3 rounded-xl text-sm font-medium"></div>
            <form onsubmit="updatePassword(event)" class="space-y-4">
                <div>
                    <label for="currentPwd" class="block text-sm font-medium text-gray-700 mb-1.5">Mot de passe actuel</label>
                    <input type="password" id="currentPwd" required
                           class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit outline-none focus:border-elec focus:ring-2 focus:ring-elec/10">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="newPwd" class="block text-sm font-medium text-gray-700 mb-1.5">Nouveau mot de passe (8+ car.)</label>
                        <input type="password" id="newPwd" required minlength="8"
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit outline-none focus:border-elec focus:ring-2 focus:ring-elec/10">
                    </div>
                    <div>
                        <label for="confirmPwd" class="block text-sm font-medium text-gray-700 mb-1.5">Confirmer</label>
                        <input type="password" id="confirmPwd" required minlength="8"
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit outline-none focus:border-elec focus:ring-2 focus:ring-elec/10">
                    </div>
                </div>
                <button type="submit" class="px-6 py-3 rounded-xl bg-nuit hover:bg-slate-800 text-white text-sm font-semibold transition-all shadow-sm">
                    Mettre à jour le mot de passe
                </button>
            </form>
        </div>

    </div>
</section>

<script>
const BASE = <?= json_encode(app_base()) ?>;

function showAlert(id, text, ok) {
    const el = document.getElementById(id);
    el.classList.remove('hidden');
    el.textContent = text;
    el.className = ok
        ? 'mb-4 p-3 rounded-xl text-sm font-medium bg-green-50 text-reussite border border-green-200'
        : 'mb-4 p-3 rounded-xl text-sm font-medium bg-red-50 text-red-700 border border-red-200';
}

async function updatePseudo(e) {
    e.preventDefault();
    const pseudo = document.getElementById('pseudoInput').value.trim();
    try {
        const res = await fetch(BASE + '/api/profile.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ action: 'pseudo', pseudo })
        });
        const data = await res.json();
        showAlert('pseudoMsg', data.message || 'Opération terminée.', data.success);
        if (data.success) {
            document.getElementById('displayPseudo').textContent = pseudo;
            document.getElementById('avatarInitial').textContent = pseudo.charAt(0).toUpperCase();
        }
    } catch (err) {
        showAlert('pseudoMsg', 'Erreur réseau.', false);
    }
}

async function updatePassword(e) {
    e.preventDefault();
    const current_password = document.getElementById('currentPwd').value;
    const new_password = document.getElementById('newPwd').value;
    const confirm = document.getElementById('confirmPwd').value;

    if (new_password !== confirm) {
        showAlert('pwdMsg', 'Les nouveaux mots de passe ne correspondent pas.', false);
        return;
    }

    try {
        const res = await fetch(BASE + '/api/profile.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ action: 'password', current_password, new_password })
        });
        const data = await res.json();
        showAlert('pwdMsg', data.message || 'Opération terminée.', data.success);
        if (data.success) {
            e.target.reset();
        }
    } catch (err) {
        showAlert('pwdMsg', 'Erreur réseau.', false);
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
