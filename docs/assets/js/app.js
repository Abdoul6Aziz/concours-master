/**
 * Concours Master — Moteur statique (GitHub Pages / HTML pur)
 * Données initialisées depuis seed-data.js et persistées dans localStorage.
 */
(function () {
    const DB_KEY = 'cm_static_v3_db';
    const SESSION_KEY = 'cm_static_v2_user_id';

    function clone(obj) {
        return JSON.parse(JSON.stringify(obj));
    }

    function buildInitialDB() {
        const seed = window.CM_SEED_DATA || { concours: [], matieres: [], questions: [], options: [], articles: [] };
        return {
            users: [],
            concours: clone(seed.concours),
            matieres: clone(seed.matieres),
            questions: clone(seed.questions),
            options: clone(seed.options),
            articles: clone(seed.articles),
            attempts: []
        };
    }

    function getDB() {
        try {
            const raw = localStorage.getItem(DB_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && Array.isArray(parsed.concours) && Array.isArray(parsed.articles)) {
                    return parsed;
                }
            }
        } catch (e) {}
        const init = buildInitialDB();
        saveDB(init);
        return init;
    }

    function saveDB(db) {
        localStorage.setItem(DB_KEY, JSON.stringify(db));
    }

    function resetDB() {
        const init = buildInitialDB();
        saveDB(init);
        return init;
    }

    function nextId(arr) {
        if (!arr || arr.length === 0) return 1;
        return Math.max(...arr.map(x => Number(x.id) || 0)) + 1;
    }

    function currentUser() {
        try {
            const uid = Number(localStorage.getItem(SESSION_KEY) || 0);
            if (!uid) return null;
            const db = getDB();
            return db.users.find(u => Number(u.id) === uid) || null;
        } catch (e) {
            return null;
        }
    }

    function isAdmin(user) {
        return Boolean(user && (user.role === 'admin' || user.role === 'editeur'));
    }

    async function sha256(text) {
        if (window.crypto && window.crypto.subtle) {
            const buf = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(text));
            return Array.from(new Uint8Array(buf)).map(b => b.toString(16).padStart(2, '0')).join('');
        }
        return text;
    }

    async function login(email, password) {
        const db = getDB();
        const u = db.users.find(x => x.email.toLowerCase() === email.trim().toLowerCase());
        const hash = await sha256(password);
        if (!u || (u.password_hash ? u.password_hash !== hash : u.password !== password)) {
            return { success: false, message: 'Email ou mot de passe incorrect.' };
        }
        localStorage.setItem(SESSION_KEY, String(u.id));
        return { success: true, user: { id: u.id, pseudo: u.pseudo, role: u.role } };
    }

    async function register(pseudo, email, password, asAdmin = false) {
        pseudo = pseudo.trim();
        email = email.trim();
        if (pseudo.length < 2) return { success: false, message: 'Le pseudo doit contenir au moins 2 caractères.' };
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return { success: false, message: 'Adresse email invalide.' };
        if (password.length < 8) return { success: false, message: 'Le mot de passe doit contenir au moins 8 caractères.' };

        const db = getDB();
        if (db.users.some(u => u.email.toLowerCase() === email.toLowerCase())) {
            return { success: false, message: 'Cet email est déjà utilisé.' };
        }
        if (db.users.some(u => u.pseudo.toLowerCase() === pseudo.toLowerCase())) {
            return { success: false, message: 'Ce pseudo est déjà pris.' };
        }

        const role = (asAdmin && db.users.length === 0) ? 'admin' : 'etudiant';
        const password_hash = await sha256(password);
        const newUser = {
            id: nextId(db.users),
            pseudo,
            email,
            password_hash,
            role,
            created_at: new Date().toISOString().slice(0, 19).replace('T', ' ')
        };
        db.users.push(newUser);
        saveDB(db);
        localStorage.setItem(SESSION_KEY, String(newUser.id));
        return { success: true, user: { id: newUser.id, pseudo: newUser.pseudo, role: newUser.role } };
    }

    function logout() {
        localStorage.removeItem(SESSION_KEY);
        window.location.href = 'login.html';
    }

    function escapeHtml(str) {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    }

    function formatDate(str) {
        if (!str) return '';
        const d = new Date(str.replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return str.slice(0, 10);
        return d.toLocaleDateString('fr-FR');
    }

    function gradeQuestion(questionId, selectedIds) {
        const db = getDB();
        const q = db.questions.find(x => Number(x.id) === Number(questionId));
        if (!q) return { correct: false, bonnes: [], explication: '' };
        const bonnes = db.options
            .filter(o => Number(o.question_id) === Number(questionId) && Number(o.is_correct) === 1)
            .map(o => Number(o.id))
            .sort((a, b) => a - b);
        const sel = (selectedIds || []).map(Number).sort((a, b) => a - b);
        const correct = bonnes.length === sel.length && bonnes.every((v, i) => v === sel[i]);
        return { correct, bonnes, explication: q.explication || '' };
    }

    function submitAttempt(concoursId, mode, dureeS, answersObj) {
        const user = currentUser();
        let score = 0;
        let total = 0;
        const details = [];

        Object.keys(answersObj || {}).forEach(qid => {
            const res = gradeQuestion(Number(qid), answersObj[qid]);
            if (res.correct) score++;
            total++;
            details.push({
                question_id: Number(qid),
                correct: res.correct,
                bonnes: res.bonnes,
                explication: res.explication
            });
        });

        let saved = false;
        if (user) {
            const db = getDB();
            db.attempts.unshift({
                id: nextId(db.attempts),
                user_id: Number(user.id),
                concours_id: Number(concoursId),
                mode,
                score,
                total,
                duree_s: Number(dureeS) || 0,
                created_at: new Date().toISOString().slice(0, 19).replace('T', ' ')
            });
            saveDB(db);
            saved = true;
        }

        return { success: true, saved, score, total, details };
    }

    function slugify(text) {
        return (text || '')
            .toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '') || ('article-' + Date.now());
    }

    function renderLayout(activePage) {
        const user = currentUser();
        const admin = isAdmin(user);

        const navCls = (pages) => pages.includes(activePage)
            ? 'nav-link px-3.5 py-2 text-sm rounded-lg hover:bg-clair active text-elec font-semibold'
            : 'nav-link px-3.5 py-2 text-sm font-medium rounded-lg hover:bg-clair text-gray-600';

        const mobCls = (pages) => pages.includes(activePage)
            ? 'block px-4 py-2.5 text-sm rounded-xl text-elec bg-blue-50 font-semibold'
            : 'block px-4 py-2.5 text-sm font-medium rounded-xl text-gray-600 hover:bg-clair';

        const headerEl = document.getElementById('cm-header');
        if (headerEl) {
            headerEl.innerHTML = `
            <header class="sticky top-0 z-50 cm-header">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center justify-between h-16 gap-4">
                        <a href="index.html" class="flex items-center gap-2.5 group flex-shrink-0">
                            <span class="w-9 h-9 rounded-xl bg-elec/10 text-elec flex items-center justify-center text-lg font-bold" aria-hidden="true">🎓</span>
                            <span class="text-lg sm:text-xl font-extrabold tracking-tight text-nuit group-hover:text-elec transition-colors">
                                Concours <span class="text-elec">Master</span>
                            </span>
                        </a>

                        <nav class="hidden md:flex items-center gap-1" aria-label="Navigation principale">
                            <a href="index.html" class="${navCls(['index'])}">Accueil</a>
                            <a href="concours.html" class="${navCls(['concours', 'qcm'])}">Concours &amp; QCM</a>
                            <a href="articles.html" class="${navCls(['articles', 'article'])}">Articles &amp; Conseils</a>
                            ${user ? `<a href="dashboard.html" class="${navCls(['dashboard'])}">Tableau de bord</a>` : ''}
                            ${admin ? `<a href="admin.html" class="${navCls(['admin'])}">Administration</a>` : ''}
                        </nav>

                        <div class="hidden md:flex items-center gap-3 flex-shrink-0">
                            ${user ? `
                                <a href="profile.html" class="flex items-center gap-2 group px-2 py-1 rounded-xl hover:bg-clair transition-colors">
                                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-elec to-violet flex items-center justify-center text-white text-xs font-bold shadow-sm">
                                        ${escapeHtml(user.pseudo.charAt(0).toUpperCase())}
                                    </div>
                                    <span class="text-sm font-semibold text-nuit group-hover:text-elec transition-colors">${escapeHtml(user.pseudo)}</span>
                                </a>
                                <button type="button" onclick="CM.logout()" class="text-sm font-medium text-gray-500 hover:text-red-600 transition-colors px-3 py-2 rounded-lg hover:bg-red-50">
                                    Déconnexion
                                </button>
                            ` : `
                                <a href="login.html" class="text-sm font-semibold text-gray-600 hover:text-elec transition-colors px-3 py-2">Connexion</a>
                                <a href="login.html?mode=inscription" class="text-sm font-semibold text-white bg-elec hover:bg-blue-700 px-4 py-2.5 rounded-xl transition-all shadow-sm">S'inscrire</a>
                            `}
                        </div>

                        <button id="menuToggle" type="button" class="md:hidden p-2 rounded-xl border border-gray-200 hover:bg-clair transition-colors" aria-label="Menu" aria-expanded="false">
                            <svg id="menuIcon" class="w-5 h-5 text-nuit" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            <svg id="closeIcon" class="w-5 h-5 text-nuit hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div id="mobileMenu" class="mobile-menu closed md:hidden">
                        <nav class="py-3 space-y-1 border-t border-gray-100" aria-label="Navigation mobile">
                            <a href="index.html" class="${mobCls(['index'])}">Accueil</a>
                            <a href="concours.html" class="${mobCls(['concours', 'qcm'])}">Concours &amp; QCM</a>
                            <a href="articles.html" class="${mobCls(['articles', 'article'])}">Articles &amp; Conseils</a>
                            ${user ? `<a href="dashboard.html" class="${mobCls(['dashboard'])}">Tableau de bord</a>` : ''}
                            ${admin ? `<a href="admin.html" class="${mobCls(['admin'])}">Administration</a>` : ''}
                            <div class="pt-3 mt-2 border-t border-gray-100">
                                ${user ? `
                                    <a href="profile.html" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-clair">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-elec to-violet flex items-center justify-center text-white text-xs font-bold">${escapeHtml(user.pseudo.charAt(0).toUpperCase())}</div>
                                        <span class="text-sm font-semibold text-nuit">${escapeHtml(user.pseudo)}</span>
                                    </a>
                                    <button type="button" onclick="CM.logout()" class="w-full text-left px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50 rounded-xl">Déconnexion</button>
                                ` : `
                                    <a href="login.html" class="block px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-clair rounded-xl">Se connecter</a>
                                    <a href="login.html?mode=inscription" class="block mx-2 mt-2 text-center text-sm font-semibold text-white bg-elec hover:bg-blue-700 px-5 py-3 rounded-xl">Créer un compte gratuit</a>
                                `}
                            </div>
                        </nav>
                    </div>
                </div>
            </header>`;

            const toggle = document.getElementById('menuToggle');
            const menu = document.getElementById('mobileMenu');
            const menuIcon = document.getElementById('menuIcon');
            const closeIcon = document.getElementById('closeIcon');
            if (toggle && menu) {
                toggle.addEventListener('click', function () {
                    const isOpen = menu.classList.contains('open');
                    menu.classList.toggle('open', !isOpen);
                    menu.classList.toggle('closed', isOpen);
                    menuIcon.classList.toggle('hidden', !isOpen);
                    closeIcon.classList.toggle('hidden', isOpen);
                    toggle.setAttribute('aria-expanded', String(!isOpen));
                });
            }
        }

        const footerEl = document.getElementById('cm-footer');
        if (footerEl) {
            footerEl.innerHTML = `
            <footer class="bg-nuit text-gray-300 mt-auto">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-12">
                        <div class="sm:col-span-2 lg:col-span-1">
                            <a href="index.html" class="flex items-center gap-2 mb-4">
                                <span class="text-2xl">🎓</span>
                                <span class="text-xl font-bold text-white">Concours <span class="text-elec">Master</span></span>
                            </a>
                            <p class="text-sm text-gray-400 leading-relaxed mb-4">
                                La plateforme de référence pour préparer vos concours au Burkina Faso : QCM, examens blancs, articles de méthode et suivi de progression.
                            </p>
                        </div>
                        <div>
                            <h3 class="text-white font-semibold mb-4 text-sm uppercase tracking-wider">Liens rapides</h3>
                            <ul class="space-y-3">
                                <li><a href="index.html" class="text-sm text-gray-400 hover:text-white transition-colors">Accueil</a></li>
                                <li><a href="concours.html" class="text-sm text-gray-400 hover:text-white transition-colors">Tous les concours</a></li>
                                <li><a href="login.html?mode=inscription" class="text-sm text-gray-400 hover:text-white transition-colors">S'inscrire</a></li>
                                <li><a href="login.html" class="text-sm text-gray-400 hover:text-white transition-colors">Se connecter</a></li>
                                <li><a href="dashboard.html" class="text-sm text-gray-400 hover:text-white transition-colors">Tableau de bord</a></li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="text-white font-semibold mb-4 text-sm uppercase tracking-wider">Ressources</h3>
                            <ul class="space-y-3">
                                <li><a href="articles.html" class="text-sm text-gray-400 hover:text-white transition-colors">Articles &amp; Conseils</a></li>
                                <li><a href="index.html#comment-ca-marche" class="text-sm text-gray-400 hover:text-white transition-colors">Guide d'utilisation</a></li>
                                <li><a href="concours.html" class="text-sm text-gray-400 hover:text-white transition-colors">Catalogue des concours</a></li>
                                <li><a href="profile.html" class="text-sm text-gray-400 hover:text-white transition-colors">Mon profil</a></li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="text-white font-semibold mb-4 text-sm uppercase tracking-wider">Contact</h3>
                            <ul class="space-y-3 text-sm text-gray-400">
                                <li>contact@concoursmaster.bf</li>
                                <li>+226 70 00 00 00</li>
                                <li>Ouagadougou, Burkina Faso</li>
                            </ul>
                        </div>
                    </div>
                    <div class="mt-12 pt-8 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-gray-500">
                        <p>&copy; ${new Date().getFullYear()} Concours Master. Tous droits réservés.</p>
                        <p>Fait avec <span class="text-red-400">&hearts;</span> au Burkina Faso</p>
                    </div>
                </div>
            </footer>`;
        }
    }

    window.CM = {
        getDB,
        saveDB,
        resetDB,
        nextId,
        currentUser,
        isAdmin,
        login,
        register,
        logout,
        escapeHtml,
        formatDate,
        gradeQuestion,
        submitAttempt,
        slugify,
        renderLayout
    };
})();
