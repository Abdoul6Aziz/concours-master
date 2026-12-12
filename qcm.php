<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$isLoggedIn = is_logged_in();

$concoursId = (int)($_GET['concours_id'] ?? 0);
$matiereId  = (int)($_GET['matiere_id'] ?? 0);
$mode = $_GET['mode'] ?? 'entrainement';
$n    = (int)($_GET['n'] ?? 15);

if (!in_array($mode, ['apprentissage', 'entrainement', 'examen'], true)) {
    $mode = 'entrainement';
}
if ($n < 1) $n = 10;
if ($n > 100) $n = 100;

$stmt = $pdo->prepare('SELECT * FROM concours WHERE id = ? AND publie = 1');
$stmt->execute([$concoursId]);
$concours = $stmt->fetch();

if (!$concours) {
    header('Location: ' . app_url('concours.php'));
    exit;
}

// Fetch matieres for optional filtering
$stmtMat = $pdo->prepare('SELECT id, nom FROM matieres WHERE concours_id = ? ORDER BY nom ASC');
$stmtMat->execute([$concoursId]);
$matieres = $stmtMat->fetchAll();

// Fetch published questions (use PDO::PARAM_INT for LIMIT!)
if ($matiereId > 0) {
    $stmt = $pdo->prepare(
        'SELECT q.id, q.enonce, q.multiple, q.difficulte, m.nom AS matiere_nom
         FROM questions q
         LEFT JOIN matieres m ON m.id = q.matiere_id
         WHERE q.concours_id = ? AND q.matiere_id = ? AND q.publie = 1
         ORDER BY RAND()
         LIMIT ?'
    );
    $stmt->bindValue(1, $concoursId, PDO::PARAM_INT);
    $stmt->bindValue(2, $matiereId, PDO::PARAM_INT);
    $stmt->bindValue(3, $n, PDO::PARAM_INT);
} else {
    $stmt = $pdo->prepare(
        'SELECT q.id, q.enonce, q.multiple, q.difficulte, m.nom AS matiere_nom
         FROM questions q
         LEFT JOIN matieres m ON m.id = q.matiere_id
         WHERE q.concours_id = ? AND q.publie = 1
         ORDER BY RAND()
         LIMIT ?'
    );
    $stmt->bindValue(1, $concoursId, PDO::PARAM_INT);
    $stmt->bindValue(2, $n, PDO::PARAM_INT);
}
$stmt->execute();
$questions = $stmt->fetchAll();

// Fetch public options (never send is_correct to the browser!)
$stmtOpt = $pdo->prepare('SELECT id, texte FROM options_qcm WHERE question_id = ? ORDER BY RAND()');
$jsQuestions = [];
foreach ($questions as $q) {
    $stmtOpt->execute([(int)$q['id']]);
    $opts = $stmtOpt->fetchAll();
    $jsQuestions[] = [
        'id'          => (int)$q['id'],
        'enonce'      => $q['enonce'],
        'multiple'    => (bool)$q['multiple'],
        'difficulte'  => (int)($q['difficulte'] ?? 1),
        'matiere_nom' => $q['matiere_nom'] ?? '',
        'options'     => array_map(fn($o) => [
            'id'    => (int)$o['id'],
            'texte' => $o['texte'],
        ], $opts),
    ];
}

$timeLimit = ($mode === 'examen' && count($jsQuestions) > 0) ? count($jsQuestions) * 60 : 0;
$pageTitle = $concours['nom'] . ' — QCM';
include __DIR__ . '/includes/header.php';
?>

<style>
    .score-ring { transition: stroke-dashoffset 1s ease; }
    .results-enter { animation: slideUp 0.4s ease; }
    @keyframes slideUp { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: translateY(0); } }
</style>

<section class="bg-clair min-h-screen py-6 px-4">
    <div class="max-w-3xl mx-auto">

        <?php if (!$isLoggedIn): ?>
        <div class="mb-4 rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-nuit">
            <span><strong>Mode découverte (invité) :</strong> vous pouvez faire le QCM librement. Connectez-vous pour enregistrer votre score dans votre tableau de bord.</span>
            <a href="<?= app_url('login.php?mode=inscription&redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? app_url('concours.php'))) ?>" class="font-semibold text-elec hover:underline whitespace-nowrap">Créer un compte &rarr;</a>
        </div>
        <?php endif; ?>

        <?php if (!empty($matieres)): ?>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= app_url('concours.php') ?>" class="text-gray-500 hover:text-elec font-medium flex items-center gap-1">
                    &larr; Tous les concours
                </a>
            </div>
            <form method="get" class="flex items-center gap-2">
                <input type="hidden" name="concours_id" value="<?= $concoursId ?>">
                <input type="hidden" name="mode" value="<?= htmlspecialchars($mode) ?>">
                <input type="hidden" name="n" value="<?= $n ?>">
                <label for="matiereSelect" class="text-gray-500 font-medium">Matière :</label>
                <select id="matiereSelect" name="matiere_id" onchange="this.form.submit()" class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-nuit outline-none focus:border-elec">
                    <option value="0">Toutes les matières</option>
                    <?php foreach ($matieres as $m): ?>
                        <option value="<?= (int)$m['id'] ?>" <?= $matiereId === (int)$m['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <?php endif; ?>

        <!-- Quiz Container -->
        <div id="quizContainer">
            <!-- Top bar -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 mb-5">
                <div class="flex items-center justify-between gap-4 mb-3">
                    <div>
                        <h1 class="text-lg font-bold text-nuit"><?= htmlspecialchars($concours['nom']) ?></h1>
                        <p class="text-sm text-gray-500">
                            Mode :
                            <span class="font-semibold <?= $mode === 'apprentissage' ? 'text-elec' : ($mode === 'examen' ? 'text-reussite' : 'text-violet') ?>">
                                <?= ucfirst($mode) ?>
                            </span>
                        </p>
                    </div>
                    <div class="text-right">
                        <div id="questionCounter" class="text-sm font-semibold text-nuit">Question 1/<?= count($jsQuestions) ?></div>
                        <?php if ($mode === 'examen'): ?>
                        <div id="timer" class="text-lg font-bold text-red-500 tabular-nums mt-0.5"></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div id="progressBar" class="progress-fill h-full bg-gradient-to-r from-elec to-violet rounded-full" style="width: 0%"></div>
                </div>
            </div>

            <!-- Question pills -->
            <div class="mb-5 overflow-x-auto pb-2">
                <div id="pillsContainer" class="flex gap-2 min-w-max"></div>
            </div>

            <!-- Question Card -->
            <div id="questionCard" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8 mb-6 fade-in">
                <div id="questionMeta" class="flex flex-wrap items-center gap-2 mb-3"></div>
                <h2 id="questionText" class="text-lg sm:text-xl font-bold text-nuit mb-2 leading-relaxed"></h2>
                <p id="multipleHint" class="hidden text-xs font-medium text-violet mb-4">Plusieurs réponses possibles — cochez vos choix puis validez.</p>
                <div id="optionsContainer" class="space-y-3 mt-4"></div>
                <div id="validateWrap" class="hidden mt-5">
                    <button type="button" onclick="validateCurrentMultiple()" class="px-5 py-2.5 rounded-xl bg-violet hover:bg-purple-700 text-white text-sm font-semibold transition-all shadow-sm">
                        Valider ma réponse
                    </button>
                </div>
                <div id="feedback" class="hidden mt-6 p-4 rounded-xl border"></div>
            </div>

            <!-- Navigation -->
            <div class="flex items-center justify-between gap-4">
                <button id="prevBtn" type="button" onclick="navigateQuestion(-1)"
                        class="flex items-center gap-2 px-5 py-3 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-600 hover:bg-gray-50 transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    Précédent
                </button>

                <button id="finishBtn" type="button" onclick="finishQuiz(false)"
                        class="hidden items-center gap-2 px-6 py-3 rounded-xl bg-reussite hover:bg-green-700 text-white text-sm font-semibold transition-all shadow-md hover:shadow-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Terminer et corriger
                </button>

                <button id="nextBtn" type="button" onclick="navigateQuestion(1)"
                        class="flex items-center gap-2 px-5 py-3 rounded-xl bg-elec hover:bg-blue-700 text-white text-sm font-semibold transition-all shadow-md hover:shadow-lg disabled:opacity-40 disabled:cursor-not-allowed">
                    Suivant
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </div>

        <!-- Results Container -->
        <div id="resultsContainer" class="hidden"></div>

    </div>
</section>

<script>
const BASE = <?= json_encode(app_base()) ?>;
const IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;
const MODE = '<?= $mode ?>';
const CONCOURS_ID = <?= $concoursId ?>;
const TIME_LIMIT = <?= $timeLimit ?>;
const STORAGE_KEY = 'qcm_<?= $concoursId ?>_<?= $mode ?>_<?= $matiereId ?>_answers';

const questions = <?= json_encode($jsQuestions, JSON_UNESCAPED_UNICODE) ?>;
let currentIndex = 0;
let answers = {};      // { questionId: [optionId, ...] }
let liveFeedback = {}; // { questionId: { correct, bonnes, explication } }
let timerInterval = null;
let timeRemaining = TIME_LIMIT;
const startTime = Date.now();
let quizFinished = false;

function loadSavedAnswers() {
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved) {
            const parsed = JSON.parse(saved);
            if (parsed && typeof parsed === 'object') {
                answers = parsed;
            }
        }
    } catch (e) {}
}

function saveAnswers() {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(answers)); } catch (e) {}
}

function clearSavedAnswers() {
    try { localStorage.removeItem(STORAGE_KEY); } catch (e) {}
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function renderPills() {
    const container = document.getElementById('pillsContainer');
    container.innerHTML = '';
    questions.forEach(function(q, i) {
        const pill = document.createElement('button');
        pill.type = 'button';
        pill.className = 'pill w-9 h-9 rounded-lg text-xs font-semibold flex items-center justify-center border border-gray-200 bg-white text-gray-500 hover:border-elec';
        pill.textContent = i + 1;
        if (i === currentIndex) pill.classList.add('active');
        else if (Array.isArray(answers[q.id]) && answers[q.id].length > 0) pill.classList.add('answered');
        pill.onclick = function() { goToQuestion(i); };
        container.appendChild(pill);
    });
}

function renderQuestion() {
    const q = questions[currentIndex];
    if (!q) return;

    document.getElementById('questionCounter').textContent = `Question ${currentIndex + 1}/${questions.length}`;
    document.getElementById('progressBar').style.width = `${((currentIndex + 1) / questions.length) * 100}%`;

    const metaEl = document.getElementById('questionMeta');
    const diffColors = { 1: 'bg-green-100 text-green-700', 2: 'bg-yellow-100 text-yellow-700', 3: 'bg-red-100 text-red-700' };
    const diffLabel  = { 1: 'Facile', 2: 'Moyen', 3: 'Difficile' };
    let metaHtml = `<span class="inline-block px-2.5 py-1 rounded-lg text-xs font-semibold ${diffColors[q.difficulte] || diffColors[1]}">${diffLabel[q.difficulte] || 'Facile'}</span>`;
    if (q.matiere_nom) {
        metaHtml += `<span class="inline-block px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 text-elec">${escapeHtml(q.matiere_nom)}</span>`;
    }
    metaEl.innerHTML = metaHtml;

    document.getElementById('questionText').textContent = q.enonce;
    document.getElementById('multipleHint').classList.toggle('hidden', !q.multiple);

    const optContainer = document.getElementById('optionsContainer');
    optContainer.innerHTML = '';

    const selected = Array.isArray(answers[q.id]) ? answers[q.id] : [];
    const fb = liveFeedback[q.id] || null;

    q.options.forEach(function(opt, idx) {
        const isSel = selected.includes(opt.id);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'option-btn w-full text-left px-4 sm:px-5 py-3.5 sm:py-4 rounded-xl border-2 border-gray-200 text-sm font-medium text-nuit flex items-center gap-3';
        btn.setAttribute('aria-pressed', isSel ? 'true' : 'false');

        const letter = document.createElement('span');
        letter.className = 'w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center text-xs font-bold text-gray-500 flex-shrink-0';
        letter.textContent = String.fromCharCode(65 + idx);

        const text = document.createElement('span');
        text.className = 'flex-1';
        text.textContent = opt.texte;

        btn.appendChild(letter);
        btn.appendChild(text);

        if (fb) {
            btn.classList.add('disabled');
            const isBonne = fb.bonnes.includes(opt.id);
            if (isBonne) {
                btn.classList.add('correct');
                letter.className = 'w-8 h-8 rounded-lg bg-reussite flex items-center justify-center text-xs font-bold text-white flex-shrink-0';
                btn.insertAdjacentHTML('beforeend', '<svg class="w-5 h-5 text-reussite flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>');
            } else if (isSel) {
                btn.classList.add('incorrect');
                letter.className = 'w-8 h-8 rounded-lg bg-red-500 flex items-center justify-center text-xs font-bold text-white flex-shrink-0';
                btn.insertAdjacentHTML('beforeend', '<svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>');
            }
        } else {
            if (isSel) {
                btn.classList.add('selected');
                letter.className = 'w-8 h-8 rounded-lg bg-elec flex items-center justify-center text-xs font-bold text-white flex-shrink-0';
            }
            btn.onclick = function() { selectOption(q, opt.id); };
        }

        optContainer.appendChild(btn);
    });

    const validateWrap = document.getElementById('validateWrap');
    validateWrap.classList.toggle('hidden', !(MODE === 'apprentissage' && q.multiple && !fb && selected.length > 0));

    const feedbackEl = document.getElementById('feedback');
    if (MODE === 'apprentissage' && fb) {
        feedbackEl.classList.remove('hidden');
        if (fb.correct) {
            feedbackEl.className = 'mt-6 p-4 rounded-xl border bg-green-50 border-green-200';
            feedbackEl.innerHTML = '<p class="font-semibold text-reussite mb-1">Bonne réponse !</p>' +
                (fb.explication ? '<p class="text-sm text-gray-600">' + escapeHtml(fb.explication) + '</p>' : '');
        } else {
            feedbackEl.className = 'mt-6 p-4 rounded-xl border bg-red-50 border-red-200';
            feedbackEl.innerHTML = '<p class="font-semibold text-red-600 mb-1">Réponse incorrecte</p>' +
                (fb.explication ? '<p class="text-sm text-gray-600">' + escapeHtml(fb.explication) + '</p>' : '');
        }
    } else {
        feedbackEl.classList.add('hidden');
    }

    document.getElementById('prevBtn').disabled = currentIndex === 0;
    const isLast = currentIndex === questions.length - 1;
    document.getElementById('nextBtn').classList.toggle('hidden', isLast);
    document.getElementById('finishBtn').classList.toggle('hidden', !isLast);
    document.getElementById('finishBtn').classList.toggle('flex', isLast);

    renderPills();

    const card = document.getElementById('questionCard');
    card.classList.remove('fade-in');
    void card.offsetWidth;
    card.classList.add('fade-in');
}

async function selectOption(q, optionId) {
    if (liveFeedback[q.id]) return;

    const current = Array.isArray(answers[q.id]) ? answers[q.id] : [];
    let next;
    if (q.multiple) {
        next = current.includes(optionId)
            ? current.filter(id => id !== optionId)
            : [...current, optionId];
    } else {
        next = [optionId];
    }

    answers[q.id] = next;
    saveAnswers();
    renderQuestion();

    if (MODE === 'apprentissage' && !q.multiple) {
        await checkQuestionServer(q.id, next);
    }
}

async function validateCurrentMultiple() {
    const q = questions[currentIndex];
    if (!q || liveFeedback[q.id]) return;
    const selected = Array.isArray(answers[q.id]) ? answers[q.id] : [];
    await checkQuestionServer(q.id, selected);
}

async function checkQuestionServer(questionId, selectedIds) {
    try {
        const res = await fetch(BASE + '/api/check_question.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ question_id: questionId, selected_ids: selectedIds })
        });
        const data = await res.json();
        if (data.success) {
            liveFeedback[questionId] = {
                correct: Boolean(data.correct),
                bonnes: (data.bonnes || []).map(Number),
                explication: data.explication || ''
            };
            renderQuestion();
        }
    } catch (e) {}
}

function navigateQuestion(dir) {
    const newIndex = currentIndex + dir;
    if (newIndex >= 0 && newIndex < questions.length) {
        currentIndex = newIndex;
        renderQuestion();
    }
}

function goToQuestion(index) {
    if (index >= 0 && index < questions.length) {
        currentIndex = index;
        renderQuestion();
    }
}

function startTimer() {
    if (MODE !== 'examen' || TIME_LIMIT <= 0) return;
    const timerEl = document.getElementById('timer');
    updateTimerDisplay(timerEl);

    timerInterval = setInterval(function() {
        timeRemaining--;
        updateTimerDisplay(timerEl);
        if (timeRemaining <= 0) {
            clearInterval(timerInterval);
            finishQuiz(true);
        }
    }, 1000);
}

function updateTimerDisplay(el) {
    if (!el) return;
    const safe = Math.max(0, timeRemaining);
    const mins = Math.floor(safe / 60);
    const secs = safe % 60;
    el.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    if (safe <= 60) {
        el.classList.add('animate-pulse');
    }
}

async function finishQuiz(autoSubmit) {
    if (quizFinished) return;

    if (!autoSubmit) {
        const answeredCount = questions.filter(q => Array.isArray(answers[q.id]) && answers[q.id].length > 0).length;
        if (!confirm(`Vous avez répondu à ${answeredCount}/${questions.length} question(s). Terminer et corriger ?`)) {
            return;
        }
    }

    quizFinished = true;
    if (timerInterval) clearInterval(timerInterval);

    // Ensure every question is included in answers payload so score/total matches total questions
    const fullAnswers = {};
    questions.forEach(function(q) {
        fullAnswers[q.id] = Array.isArray(answers[q.id]) ? answers[q.id] : [];
    });

    const dureeS = Math.max(1, Math.round((Date.now() - startTime) / 1000));

    const endpoint = IS_LOGGED_IN ? '/api/submit_attempt.php' : '/api/grade_quiz.php';
    const payload = IS_LOGGED_IN
        ? { concours_id: CONCOURS_ID, mode: MODE, duree_s: dureeS, answers: fullAnswers }
        : { answers: fullAnswers };

    try {
        const res = await fetch(BASE + endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();

        if (data.success) {
            clearSavedAnswers();
            showResults(data, dureeS);
        } else {
            alert(data.message || 'Erreur lors de la soumission.');
            quizFinished = false;
        }
    } catch (err) {
        alert('Erreur de connexion au serveur.');
        quizFinished = false;
    }
}

function formatDuration(sec) {
    const m = Math.floor(sec / 60);
    const s = sec % 60;
    return m > 0 ? `${m} min ${s} s` : `${s} s`;
}

function showResults(data, dureeS) {
    document.getElementById('quizContainer').classList.add('hidden');
    const container = document.getElementById('resultsContainer');
    container.classList.remove('hidden');

    const score = data.score ?? 0;
    const total = data.total ?? questions.length;
    const pct = total > 0 ? Math.round((score / total) * 100) : 0;
    const details = data.details || [];

    const circumference = 2 * Math.PI * 54;
    const offset = circumference - (pct / 100) * circumference;
    const color = pct >= 70 ? '#16A36A' : pct >= 50 ? '#f59e0b' : '#ef4444';

    let html = `
    <div class="results-enter">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center mb-6">
            <h2 class="text-2xl font-extrabold text-nuit mb-6">Résultats du QCM</h2>
            
            <div class="relative w-36 h-36 mx-auto mb-6">
                <svg class="transform -rotate-90 w-36 h-36" viewBox="0 0 120 120">
                    <circle cx="60" cy="60" r="54" stroke="#f3f4f6" stroke-width="8" fill="none"/>
                    <circle cx="60" cy="60" r="54" stroke="${color}" stroke-width="8" fill="none"
                            stroke-dasharray="${circumference}" stroke-dashoffset="${circumference}" stroke-linecap="round"
                            class="score-ring" id="scoreRing"/>
                </svg>
                <div class="absolute inset-0 flex items-center justify-center">
                    <span class="text-3xl font-extrabold text-nuit">${pct}%</span>
                </div>
            </div>

            <p class="text-lg font-semibold text-nuit mb-1">${score} / ${total} réponses correctes</p>
            <p class="text-sm text-gray-500 mb-6">Mode ${MODE.charAt(0).toUpperCase() + MODE.slice(1)} · Durée : ${formatDuration(dureeS)}</p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="${BASE}/qcm.php?concours_id=${CONCOURS_ID}&mode=${MODE}&n=${total}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-elec hover:bg-blue-700 text-white text-sm font-semibold transition-all">
                    Recommencer
                </a>
                ${IS_LOGGED_IN ? `
                <a href="${BASE}/dashboard.php"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-nuit hover:bg-slate-800 text-white text-sm font-semibold transition-all">
                    Mon tableau de bord
                </a>` : `
                <a href="${BASE}/login.php?mode=inscription"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-reussite hover:bg-green-700 text-white text-sm font-semibold transition-all">
                    Créer un compte pour sauvegarder
                </a>`}
                <a href="${BASE}/concours.php"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-600 hover:bg-gray-50 transition-all">
                    Autres concours
                </a>
            </div>
        </div>

        <h3 class="text-lg font-bold text-nuit mb-4">Correction détaillée</h3>
        <div class="space-y-4">`;

    questions.forEach(function(q, i) {
        const d = details.find(x => Number(x.question_id) === Number(q.id)) || {};
        const bonnes = (d.bonnes || []).map(Number);
        const userSel = Array.isArray(answers[q.id]) ? answers[q.id].map(Number) : [];
        const isCorrect = Boolean(d.correct);
        const borderClass = isCorrect ? 'border-green-200' : (userSel.length ? 'border-red-200' : 'border-gray-200');
        const bgClass = isCorrect ? 'bg-green-50' : (userSel.length ? 'bg-red-50' : 'bg-gray-50');
        const badge = isCorrect
            ? '<span class="text-reussite font-bold text-xs">Correct</span>'
            : (userSel.length ? '<span class="text-red-500 font-bold text-xs">Incorrect</span>' : '<span class="text-gray-400 font-bold text-xs">Non répondu</span>');

        html += `
        <div class="bg-white rounded-xl border ${borderClass} overflow-hidden shadow-sm">
            <div class="px-5 py-3 ${bgClass} flex items-center justify-between">
                <span class="text-sm font-semibold text-nuit">Question ${i + 1}</span>
                ${badge}
            </div>
            <div class="px-5 py-4">
                <p class="font-semibold text-nuit mb-3">${escapeHtml(q.enonce)}</p>
                <div class="space-y-2">`;

        q.options.forEach(function(opt) {
            const isBonne = bonnes.includes(opt.id);
            const isPicked = userSel.includes(opt.id);
            let optClass = 'border-gray-100 bg-white text-gray-700';
            let marker = '';
            if (isBonne) {
                optClass = 'border-green-200 bg-green-50 text-nuit font-medium';
                marker = '<span class="text-xs font-semibold text-reussite ml-auto">Bonne réponse</span>';
            } else if (isPicked) {
                optClass = 'border-red-200 bg-red-50 text-red-700';
                marker = '<span class="text-xs font-semibold text-red-500 ml-auto">Votre choix</span>';
            }
            html += `<div class="flex items-center gap-2 px-3 py-2.5 rounded-lg border ${optClass} text-sm"><span>${escapeHtml(opt.texte)}</span>${marker}</div>`;
        });

        html += '</div>';
        if (d.explication) {
            html += `<div class="mt-3 p-3 bg-blue-50 border border-blue-100 rounded-lg text-sm text-gray-700"><strong class="text-elec">Explication :</strong> ${escapeHtml(d.explication)}</div>`;
        }
        html += '</div></div>';
    });

    html += '</div></div>';
    container.innerHTML = html;

    setTimeout(function() {
        const ring = document.getElementById('scoreRing');
        if (ring) ring.style.strokeDashoffset = offset;
    }, 80);
}

document.addEventListener('DOMContentLoaded', function() {
    if (questions.length === 0) {
        document.getElementById('quizContainer').innerHTML = `
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                <h2 class="text-xl font-bold text-nuit mb-3">Aucune question disponible</h2>
                <p class="text-gray-500 mb-6">Ce concours ou cette matière ne contient pas encore de questions publiées.</p>
                <a href="${BASE}/concours.php" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-elec hover:bg-blue-700 text-white text-sm font-semibold transition-all">Retour aux concours</a>
            </div>`;
        return;
    }

    loadSavedAnswers();
    renderQuestion();
    startTimer();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
