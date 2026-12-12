<?php
require_once __DIR__ . '/config/auth.php';
if (is_logged_in()) {
    header('Location: ' . app_url('dashboard.php'));
    exit;
}
$pageTitle = 'Connexion & Inscription';
include __DIR__ . '/includes/header.php';
?>

<style>
    .tab-btn.active { color: #3563F6; border-color: #3563F6; }
    .tab-btn { transition: all 0.3s ease; }
    .form-panel { display: none; }
    .form-panel.active { display: block; animation: fadeIn 0.3s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .input-field:focus { border-color: #3563F6; box-shadow: 0 0 0 3px rgba(53, 99, 246, 0.1); }
    .shake { animation: shake 0.5s ease; }
    @keyframes shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-5px); } 75% { transform: translateX(5px); } }
    .spinner { border: 2px solid rgba(255,255,255,0.3); border-top-color: white; border-radius: 50%; width: 18px; height: 18px; animation: spin 0.6s linear infinite; display: inline-block; }
    @keyframes spin { to { transform: rotate(360deg); } }
</style>

<section class="min-h-[calc(100vh-4rem)] flex items-center justify-center py-12 px-4" style="background: linear-gradient(135deg, #F4F6FA 0%, #e8ecf5 50%, #f0eefa 100%);">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="text-center mb-8">
            <a href="<?= app_url() ?>" class="inline-flex items-center gap-2">
                <span class="text-3xl">🎓</span>
                <span class="text-2xl font-bold text-nuit">Concours <span class="text-elec">Master</span></span>
            </a>
            <p class="text-sm text-gray-500 mt-2">Accédez à vos QCM, examens blancs et statistiques</p>
        </div>

        <!-- Card -->
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <!-- Tabs -->
            <div class="flex border-b border-gray-100">
                <button id="tabLogin" type="button" class="tab-btn flex-1 py-4 text-sm font-semibold border-b-2 border-transparent active" onclick="switchTab('login')">
                    Se connecter
                </button>
                <button id="tabRegister" type="button" class="tab-btn flex-1 py-4 text-sm font-semibold border-b-2 border-transparent text-gray-400" onclick="switchTab('register')">
                    Créer un compte
                </button>
            </div>

            <!-- Messages -->
            <div id="messageBox" class="hidden px-6 pt-4">
                <div id="messageContent" class="p-4 rounded-xl text-sm font-medium"></div>
            </div>

            <!-- Login Form -->
            <div id="panelLogin" class="form-panel active p-6 sm:p-8">
                <form id="loginForm" onsubmit="handleLogin(event)" novalidate>
                    <div class="space-y-5">
                        <div>
                            <label for="loginEmail" class="block text-sm font-medium text-gray-700 mb-1.5">Adresse e-mail</label>
                            <input type="email" id="loginEmail" name="email" required autocomplete="email"
                                   class="input-field w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit placeholder-gray-400 outline-none transition-all"
                                   placeholder="votre@email.com">
                            <p id="loginEmailError" class="text-xs text-red-500 mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="loginPassword" class="block text-sm font-medium text-gray-700 mb-1.5">Mot de passe</label>
                            <div class="relative">
                                <input type="password" id="loginPassword" name="password" required autocomplete="current-password"
                                       class="input-field w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit placeholder-gray-400 outline-none transition-all pr-12"
                                       placeholder="••••••••">
                                <button type="button" onclick="togglePassword('loginPassword', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors" aria-label="Afficher le mot de passe">
                                    <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                            <p id="loginPasswordError" class="text-xs text-red-500 mt-1 hidden"></p>
                        </div>
                        <div class="flex items-center justify-end">
                            <button type="button" onclick="openInfoModal('resetModal')" class="text-sm text-elec hover:text-blue-700 font-medium transition-colors">Mot de passe oublié ?</button>
                        </div>
                        <button type="submit" id="loginBtn"
                                class="w-full bg-elec hover:bg-blue-700 text-white font-semibold py-3.5 rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed">
                            <span class="btn-text">Se connecter</span>
                            <span class="btn-spinner hidden"><span class="spinner"></span></span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Register Form -->
            <div id="panelRegister" class="form-panel p-6 sm:p-8">
                <form id="registerForm" onsubmit="handleRegister(event)" novalidate>
                    <div class="space-y-5">
                        <div>
                            <label for="regPseudo" class="block text-sm font-medium text-gray-700 mb-1.5">Pseudo</label>
                            <input type="text" id="regPseudo" name="pseudo" required autocomplete="username"
                                   class="input-field w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit placeholder-gray-400 outline-none transition-all"
                                   placeholder="Votre pseudo" minlength="2" maxlength="50">
                            <p id="regPseudoError" class="text-xs text-red-500 mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="regEmail" class="block text-sm font-medium text-gray-700 mb-1.5">Adresse e-mail</label>
                            <input type="email" id="regEmail" name="email" required autocomplete="email"
                                   class="input-field w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit placeholder-gray-400 outline-none transition-all"
                                   placeholder="votre@email.com">
                            <p id="regEmailError" class="text-xs text-red-500 mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="regPassword" class="block text-sm font-medium text-gray-700 mb-1.5">Mot de passe</label>
                            <div class="relative">
                                <input type="password" id="regPassword" name="password" required autocomplete="new-password"
                                       class="input-field w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit placeholder-gray-400 outline-none transition-all pr-12"
                                       placeholder="Minimum 8 caractères" minlength="8">
                                <button type="button" onclick="togglePassword('regPassword', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors" aria-label="Afficher le mot de passe">
                                    <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                            <p id="regPasswordError" class="text-xs text-red-500 mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="regPasswordConfirm" class="block text-sm font-medium text-gray-700 mb-1.5">Confirmer le mot de passe</label>
                            <input type="password" id="regPasswordConfirm" name="password_confirm" required autocomplete="new-password"
                                   class="input-field w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-nuit placeholder-gray-400 outline-none transition-all"
                                   placeholder="Retapez votre mot de passe">
                            <p id="regPasswordConfirmError" class="text-xs text-red-500 mt-1 hidden"></p>
                        </div>
                        <button type="submit" id="registerBtn"
                                class="w-full bg-elec hover:bg-blue-700 text-white font-semibold py-3.5 rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed">
                            <span class="btn-text">Créer mon compte</span>
                            <span class="btn-spinner hidden"><span class="spinner"></span></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <p class="text-center text-sm text-gray-500 mt-6">
            En vous inscrivant, vous acceptez nos 
            <button type="button" onclick="openInfoModal('termsModal')" class="text-elec hover:underline font-medium">conditions d'utilisation</button>.
        </p>
    </div>
</section>

<!-- Modal Mot de passe oublié -->
<div id="resetModal" class="hidden fixed inset-0 z-50 bg-nuit/50 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-nuit">Réinitialisation du mot de passe</h3>
            <button type="button" onclick="closeInfoModal('resetModal')" class="text-gray-400 hover:text-nuit p-1">&times;</button>
        </div>
        <p class="text-sm text-gray-600 leading-relaxed mb-4">
            Sur cet environnement local, l'envoi automatique d'e-mails n'est pas activé. Si vous avez oublié votre mot de passe, contactez l'administrateur de la plateforme ou modifiez-le directement depuis votre page <strong>Profil</strong> une fois connecté.
        </p>
        <button type="button" onclick="closeInfoModal('resetModal')" class="w-full py-2.5 rounded-xl bg-elec text-white text-sm font-semibold hover:bg-blue-700 transition-colors">Compris</button>
    </div>
</div>

<!-- Modal Conditions d'utilisation -->
<div id="termsModal" class="hidden fixed inset-0 z-50 bg-nuit/50 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-nuit">Conditions d'utilisation</h3>
            <button type="button" onclick="closeInfoModal('termsModal')" class="text-gray-400 hover:text-nuit p-1">&times;</button>
        </div>
        <p class="text-sm text-gray-600 leading-relaxed mb-4">
            Concours Master est une plateforme d'entraînement aux concours administratifs et professionnels. Les questions proposées sont destinées à la révision personnelle ; les sujets marqués d'entraînement ne constituent pas des sujets officiels d'examen.
        </p>
        <button type="button" onclick="closeInfoModal('termsModal')" class="w-full py-2.5 rounded-xl bg-elec text-white text-sm font-semibold hover:bg-blue-700 transition-colors">Fermer</button>
    </div>
</div>

<script>
const BASE = <?= json_encode(app_base()) ?>;
const REDIRECT_URL = (() => {
    const p = new URLSearchParams(window.location.search).get('redirect');
    if (p && p.startsWith('/') && !p.startsWith('//')) return p;
    return BASE + '/dashboard.php';
})();

function openInfoModal(id) { document.getElementById(id).classList.remove('hidden'); }
function closeInfoModal(id) { document.getElementById(id).classList.add('hidden'); }

function switchTab(tab) {
    const loginTab = document.getElementById('tabLogin');
    const registerTab = document.getElementById('tabRegister');
    const loginPanel = document.getElementById('panelLogin');
    const registerPanel = document.getElementById('panelRegister');
    
    hideMessage();
    clearErrors();

    if (tab === 'login') {
        loginTab.classList.add('active');
        loginTab.classList.remove('text-gray-400');
        registerTab.classList.remove('active');
        registerTab.classList.add('text-gray-400');
        loginPanel.classList.add('active');
        registerPanel.classList.remove('active');
    } else {
        registerTab.classList.add('active');
        registerTab.classList.remove('text-gray-400');
        loginTab.classList.remove('active');
        loginTab.classList.add('text-gray-400');
        registerPanel.classList.add('active');
        loginPanel.classList.remove('active');
    }
}

function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.querySelector('.eye-open').classList.toggle('hidden', isPassword);
    btn.querySelector('.eye-closed').classList.toggle('hidden', !isPassword);
}

function showMessage(text, type) {
    const box = document.getElementById('messageBox');
    const content = document.getElementById('messageContent');
    box.classList.remove('hidden');
    content.textContent = text;
    if (type === 'error') {
        content.className = 'p-4 rounded-xl text-sm font-medium bg-red-50 text-red-700 border border-red-200';
    } else {
        content.className = 'p-4 rounded-xl text-sm font-medium bg-green-50 text-green-700 border border-green-200';
    }
}

function hideMessage() {
    document.getElementById('messageBox').classList.add('hidden');
}

function showFieldError(id, msg) {
    const el = document.getElementById(id);
    el.textContent = msg;
    el.classList.remove('hidden');
}

function clearErrors() {
    document.querySelectorAll('[id$="Error"]').forEach(el => { el.classList.add('hidden'); el.textContent = ''; });
}

function setLoading(btn, loading) {
    const text = btn.querySelector('.btn-text');
    const spinner = btn.querySelector('.btn-spinner');
    btn.disabled = loading;
    text.classList.toggle('hidden', loading);
    spinner.classList.toggle('hidden', !loading);
}

function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

async function handleLogin(e) {
    e.preventDefault();
    clearErrors();
    hideMessage();

    const email = document.getElementById('loginEmail').value.trim();
    const password = document.getElementById('loginPassword').value;
    let valid = true;

    if (!email) { showFieldError('loginEmailError', 'L\'e-mail est requis.'); valid = false; }
    else if (!validateEmail(email)) { showFieldError('loginEmailError', 'Format d\'e-mail invalide.'); valid = false; }
    if (!password) { showFieldError('loginPasswordError', 'Le mot de passe est requis.'); valid = false; }

    if (!valid) {
        document.querySelector('#panelLogin form').classList.add('shake');
        setTimeout(() => document.querySelector('#panelLogin form').classList.remove('shake'), 500);
        return;
    }

    const btn = document.getElementById('loginBtn');
    setLoading(btn, true);

    try {
        const res = await fetch(BASE + '/api/login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ email, password })
        });
        const data = await res.json();

        if (data.success) {
            showMessage('Connexion réussie ! Redirection...', 'success');
            const target = (data.user && (data.user.role === 'admin' || data.user.role === 'editeur') && !new URLSearchParams(window.location.search).get('redirect'))
                ? BASE + '/admin.php'
                : REDIRECT_URL;
            setTimeout(() => window.location.href = target, 600);
        } else {
            showMessage(data.message || 'Identifiants incorrects.', 'error');
            setLoading(btn, false);
        }
    } catch (err) {
        showMessage('Erreur de connexion au serveur.', 'error');
        setLoading(btn, false);
    }
}

async function handleRegister(e) {
    e.preventDefault();
    clearErrors();
    hideMessage();

    const pseudo = document.getElementById('regPseudo').value.trim();
    const email = document.getElementById('regEmail').value.trim();
    const password = document.getElementById('regPassword').value;
    const confirm = document.getElementById('regPasswordConfirm').value;
    let valid = true;

    if (!pseudo || pseudo.length < 2) { showFieldError('regPseudoError', 'Le pseudo doit contenir au moins 2 caractères.'); valid = false; }
    if (!email) { showFieldError('regEmailError', 'L\'e-mail est requis.'); valid = false; }
    else if (!validateEmail(email)) { showFieldError('regEmailError', 'Format d\'e-mail invalide.'); valid = false; }
    if (!password || password.length < 8) { showFieldError('regPasswordError', 'Le mot de passe doit contenir au moins 8 caractères.'); valid = false; }
    if (password !== confirm) { showFieldError('regPasswordConfirmError', 'Les mots de passe ne correspondent pas.'); valid = false; }

    if (!valid) {
        document.querySelector('#panelRegister form').classList.add('shake');
        setTimeout(() => document.querySelector('#panelRegister form').classList.remove('shake'), 500);
        return;
    }

    const btn = document.getElementById('registerBtn');
    setLoading(btn, true);

    try {
        const res = await fetch(BASE + '/api/register.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ pseudo, email, password })
        });
        const data = await res.json();

        if (data.success) {
            showMessage('Compte créé avec succès ! Redirection...', 'success');
            setTimeout(() => window.location.href = REDIRECT_URL, 700);
        } else {
            showMessage(data.message || 'Erreur lors de l\'inscription.', 'error');
            setLoading(btn, false);
        }
    } catch (err) {
        showMessage('Erreur de connexion au serveur.', 'error');
        setLoading(btn, false);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    if (params.get('mode') === 'inscription') {
        switchTab('register');
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
