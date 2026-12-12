<?php
/**
 * Script de peuplement de la base de données Concours Master.
 * Usage : php config/seed.php   (depuis la racine du projet)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Accès interdit : ce script doit être exécuté en ligne de commande (CLI).');
}

require __DIR__ . '/database.php';

echo "=== Seed Concours Master ===\n\n";

// -----------------------------------------------------------------
// 1. Utilisateur admin (mot de passe lu depuis ADMIN_INITIAL_PASSWORD ou saisi)
// -----------------------------------------------------------------
$adminEmail  = env_val('ADMIN_EMAIL', 'admin@concours.local');
$adminPseudo = 'Administrateur';
$rawAdminPwd = env_val('ADMIN_INITIAL_PASSWORD', '');

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$adminEmail]);

if (!$stmt->fetch()) {
    if (mb_strlen($rawAdminPwd) < 8) {
        echo "Mot de passe initial pour {$adminEmail} (8 caractères min.) : ";
        $rawAdminPwd = trim((string)fgets(STDIN));
    }
    if (mb_strlen($rawAdminPwd) < 8) {
        fwrite(STDERR, "Erreur : définissez ADMIN_INITIAL_PASSWORD (8+ caractères) ou saisissez un mot de passe valide.\n");
        exit(1);
    }
    $adminPassword = password_hash($rawAdminPwd, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users (pseudo, email, password_hash, role) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$adminPseudo, $adminEmail, $adminPassword, 'admin']);
    echo "✔ Admin créé : {$adminEmail}\n";
} else {
    echo "– Admin existe déjà.\n";
}

// -----------------------------------------------------------------
// 2. Concours
// -----------------------------------------------------------------
$concoursData = [
    [
        'nom'         => 'Concours ENAM',
        'domaine'     => 'Administration publique',
        'description' => 'Concours d\'entrée à l\'École Nationale d\'Administration et de Magistrature du Burkina Faso. Préparez-vous aux épreuves écrites et orales.',
        'conditions'  => 'Être de nationalité burkinabè, être titulaire d\'au moins une licence, avoir moins de 35 ans.',
        'publie'      => 1,
    ],
    [
        'nom'         => 'Concours Douanes',
        'domaine'     => 'Finances publiques',
        'description' => 'Concours de recrutement des agents des Douanes du Burkina Faso. Toutes catégories confondues.',
        'conditions'  => 'Être de nationalité burkinabè, être titulaire du BAC minimum, satisfaire aux conditions d\'aptitude physique.',
        'publie'      => 1,
    ],
    [
        'nom'         => 'Concours Archives, Documentation, Bibliothèque (2025)',
        'domaine'     => 'Documentation & Archives',
        'description' => 'Concours professionnels, session de 2025 (Niveaux A, B, C) — Sujet N°3 : Spécialité (ISBD, notices bibliographiques, catalogues, AFNOR/ISO/OIB).',
        'conditions'  => 'Concours professionnels du Burkina Faso — Niveaux A, B, C · Archives, Documentation, Bibliothèque.',
        'publie'      => 1,
    ],
];

$concoursIds = [];
foreach ($concoursData as $c) {
    $stmt = $pdo->prepare('SELECT id FROM concours WHERE nom = ?');
    $stmt->execute([$c['nom']]);
    $existing = $stmt->fetch();

    if ($existing) {
        $concoursIds[] = (int)$existing['id'];
        echo "– Concours « {$c['nom']} » existe déjà (id={$existing['id']}).\n";
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO concours (nom, domaine, description, conditions, publie) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$c['nom'], $c['domaine'], $c['description'], $c['conditions'], $c['publie']]);
        $concoursIds[] = (int)$pdo->lastInsertId();
        echo "✔ Concours « {$c['nom']} » créé.\n";
    }
}

// -----------------------------------------------------------------
// 3. Matières + Questions
// -----------------------------------------------------------------

$matieresQuestions = [
    // --- ENAM ---
    0 => [
        'Droit constitutionnel' => [
            [
                'enonce'      => 'Quelle est la date d\'adoption de la Constitution du Burkina Faso actuellement en vigueur ?',
                'explication' => 'La Constitution de la IVe République du Burkina Faso a été adoptée le 2 juin 1991 par référendum.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => '2 juin 1991', 'is_correct' => 1],
                    ['texte' => '4 août 1984', 'is_correct' => 0],
                    ['texte' => '15 octobre 1987', 'is_correct' => 0],
                    ['texte' => '11 décembre 1958', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quel organe est chargé du contrôle de la constitutionnalité des lois au Burkina Faso ?',
                'explication' => 'Le Conseil constitutionnel est l\'organe compétent pour vérifier la conformité des lois à la Constitution.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Le Conseil constitutionnel', 'is_correct' => 1],
                    ['texte' => 'La Cour de cassation', 'is_correct' => 0],
                    ['texte' => 'Le Conseil d\'État', 'is_correct' => 0],
                    ['texte' => 'L\'Assemblée nationale', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quels sont les pouvoirs reconnus par la Constitution du Burkina Faso ?',
                'explication' => 'La Constitution consacre la séparation des pouvoirs exécutif, législatif et judiciaire.',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Pouvoir exécutif', 'is_correct' => 1],
                    ['texte' => 'Pouvoir législatif', 'is_correct' => 1],
                    ['texte' => 'Pouvoir judiciaire', 'is_correct' => 1],
                    ['texte' => 'Pouvoir médiatique', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quelle est la durée du mandat présidentiel selon la Constitution du Burkina Faso ?',
                'explication' => 'Le mandat présidentiel est de 5 ans, renouvelable une seule fois.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => '5 ans', 'is_correct' => 1],
                    ['texte' => '4 ans', 'is_correct' => 0],
                    ['texte' => '7 ans', 'is_correct' => 0],
                    ['texte' => '6 ans', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Qui nomme le Premier Ministre au Burkina Faso ?',
                'explication' => 'Selon la Constitution, le Président du Faso nomme le Premier Ministre et met fin à ses fonctions.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Le Président du Faso', 'is_correct' => 1],
                    ['texte' => 'L\'Assemblée nationale', 'is_correct' => 0],
                    ['texte' => 'Le Conseil constitutionnel', 'is_correct' => 0],
                    ['texte' => 'Le peuple par référendum', 'is_correct' => 0],
                ],
            ],
        ],
        'Droit administratif' => [
            [
                'enonce'      => 'Quel est l\'organe suprême de la juridiction administrative au Burkina Faso ?',
                'explication' => 'Le Conseil d\'État est la plus haute juridiction administrative du Burkina Faso.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Le Conseil d\'État', 'is_correct' => 1],
                    ['texte' => 'La Cour de cassation', 'is_correct' => 0],
                    ['texte' => 'Le Tribunal administratif', 'is_correct' => 0],
                    ['texte' => 'La Cour des comptes', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Qu\'est-ce qu\'un acte administratif unilatéral ?',
                'explication' => 'C\'est une décision prise par l\'administration seule, sans le consentement de son destinataire, et qui modifie l\'ordonnancement juridique.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Une décision prise unilatéralement par l\'administration qui modifie l\'ordre juridique', 'is_correct' => 1],
                    ['texte' => 'Un contrat entre l\'administration et un particulier', 'is_correct' => 0],
                    ['texte' => 'Une loi votée par le Parlement', 'is_correct' => 0],
                    ['texte' => 'Un avis consultatif du Conseil d\'État', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quels sont les types de recours contentieux devant le juge administratif ?',
                'explication' => 'Les principaux recours sont : le recours pour excès de pouvoir et le recours de plein contentieux (pleine juridiction).',
                'multiple'    => 1,
                'difficulte'  => 3,
                'options'     => [
                    ['texte' => 'Recours pour excès de pouvoir', 'is_correct' => 1],
                    ['texte' => 'Recours de plein contentieux', 'is_correct' => 1],
                    ['texte' => 'Recours en interprétation', 'is_correct' => 0],
                    ['texte' => 'Recours en grâce', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Le principe de légalité signifie que l\'administration doit :',
                'explication' => 'Le principe de légalité impose à l\'administration d\'agir conformément au droit et de respecter la hiérarchie des normes.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Agir conformément aux règles de droit en vigueur', 'is_correct' => 1],
                    ['texte' => 'Appliquer uniquement les lois votées par le Parlement', 'is_correct' => 0],
                    ['texte' => 'Soumettre toutes ses décisions au juge', 'is_correct' => 0],
                    ['texte' => 'Consulter le peuple avant chaque décision', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quel est le délai de recours pour excès de pouvoir au Burkina Faso ?',
                'explication' => 'Le délai de recours pour excès de pouvoir est en principe de deux (2) mois à compter de la publication ou de la notification de l\'acte.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => '2 mois', 'is_correct' => 1],
                    ['texte' => '1 mois', 'is_correct' => 0],
                    ['texte' => '3 mois', 'is_correct' => 0],
                    ['texte' => '6 mois', 'is_correct' => 0],
                ],
            ],
        ],
        'Culture générale' => [
            [
                'enonce'      => 'Quelle est la capitale du Burkina Faso ?',
                'explication' => 'Ouagadougou est la capitale politique et administrative du Burkina Faso.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Ouagadougou', 'is_correct' => 1],
                    ['texte' => 'Bobo-Dioulasso', 'is_correct' => 0],
                    ['texte' => 'Koudougou', 'is_correct' => 0],
                    ['texte' => 'Banfora', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'En quelle année la Haute-Volta a-t-elle été renommée Burkina Faso ?',
                'explication' => 'Le 4 août 1984, le président Thomas Sankara a renommé la Haute-Volta en Burkina Faso, qui signifie « Pays des Hommes intègres ».',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => '1984', 'is_correct' => 1],
                    ['texte' => '1960', 'is_correct' => 0],
                    ['texte' => '1991', 'is_correct' => 0],
                    ['texte' => '1987', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Que signifie « Burkina Faso » ?',
                'explication' => '« Burkina » signifie « intègre / honorable » en mooré et « Faso » signifie « patrie / pays » en dioula. L\'ensemble se traduit par « Pays des Hommes intègres ».',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Pays des Hommes intègres', 'is_correct' => 1],
                    ['texte' => 'Terre de liberté', 'is_correct' => 0],
                    ['texte' => 'Nation du soleil', 'is_correct' => 0],
                    ['texte' => 'Peuple courageux', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Combien de régions administratives compte le Burkina Faso ?',
                'explication' => 'Le Burkina Faso est découpé en 13 régions administratives.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => '13', 'is_correct' => 1],
                    ['texte' => '10', 'is_correct' => 0],
                    ['texte' => '15', 'is_correct' => 0],
                    ['texte' => '45', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quelles sont les langues les plus parlées au Burkina Faso en plus du français ?',
                'explication' => 'Le mooré, le dioula et le fulfuldé sont les trois langues nationales les plus parlées au Burkina Faso.',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Mooré', 'is_correct' => 1],
                    ['texte' => 'Dioula', 'is_correct' => 1],
                    ['texte' => 'Swahili', 'is_correct' => 0],
                    ['texte' => 'Lingala', 'is_correct' => 0],
                ],
            ],
        ],
    ],
    // --- Douanes ---
    1 => [
        'Comptabilité' => [
            [
                'enonce'      => 'Quel document comptable présente la situation patrimoniale d\'une entreprise à une date donnée ?',
                'explication' => 'Le bilan est l\'état financier qui recense l\'actif et le passif de l\'entreprise à une date précise.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Le bilan', 'is_correct' => 1],
                    ['texte' => 'Le compte de résultat', 'is_correct' => 0],
                    ['texte' => 'Le journal', 'is_correct' => 0],
                    ['texte' => 'Le grand livre', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Dans le plan comptable OHADA, à quelle classe appartiennent les comptes de charges ?',
                'explication' => 'Dans le SYSCOHADA, les charges sont enregistrées dans les comptes de la classe 6.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Classe 6', 'is_correct' => 1],
                    ['texte' => 'Classe 7', 'is_correct' => 0],
                    ['texte' => 'Classe 4', 'is_correct' => 0],
                    ['texte' => 'Classe 5', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quel est le principe comptable qui impose d\'enregistrer les charges et les produits dès leur naissance ?',
                'explication' => 'Le principe de la comptabilité d\'engagement (ou comptabilité sur les droits constatés) impose d\'enregistrer les opérations dès la naissance du droit ou de l\'obligation.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Le principe de la comptabilité d\'engagement', 'is_correct' => 1],
                    ['texte' => 'Le principe de prudence', 'is_correct' => 0],
                    ['texte' => 'Le principe de continuité d\'exploitation', 'is_correct' => 0],
                    ['texte' => 'Le principe du coût historique', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Que représente le passif du bilan ?',
                'explication' => 'Le passif représente les ressources de l\'entreprise : capitaux propres et dettes.',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Les capitaux propres', 'is_correct' => 1],
                    ['texte' => 'Les dettes', 'is_correct' => 1],
                    ['texte' => 'Les immobilisations', 'is_correct' => 0],
                    ['texte' => 'La trésorerie', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Comment calcule-t-on le résultat net d\'un exercice ?',
                'explication' => 'Le résultat net = Total des produits – Total des charges de l\'exercice.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Produits – Charges', 'is_correct' => 1],
                    ['texte' => 'Actif – Passif', 'is_correct' => 0],
                    ['texte' => 'Recettes – Dépenses', 'is_correct' => 0],
                    ['texte' => 'Capital – Dettes', 'is_correct' => 0],
                ],
            ],
        ],
        'Mathématiques' => [
            [
                'enonce'      => 'Quelle est la dérivée de f(x) = 3x² + 2x – 5 ?',
                'explication' => 'En appliquant les règles de dérivation : f\'(x) = 6x + 2.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'f\'(x) = 6x + 2', 'is_correct' => 1],
                    ['texte' => 'f\'(x) = 6x – 5', 'is_correct' => 0],
                    ['texte' => 'f\'(x) = 3x + 2', 'is_correct' => 0],
                    ['texte' => 'f\'(x) = 6x² + 2', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Si un article coûte 15 000 FCFA et qu\'on applique une remise de 20 %, quel est le prix après remise ?',
                'explication' => 'Remise = 15 000 × 0,20 = 3 000 FCFA. Prix après remise = 15 000 – 3 000 = 12 000 FCFA.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => '12 000 FCFA', 'is_correct' => 1],
                    ['texte' => '13 000 FCFA', 'is_correct' => 0],
                    ['texte' => '10 000 FCFA', 'is_correct' => 0],
                    ['texte' => '11 500 FCFA', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Résoudre l\'équation : 2x + 7 = 15',
                'explication' => '2x = 15 – 7 = 8, donc x = 4.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'x = 4', 'is_correct' => 1],
                    ['texte' => 'x = 8', 'is_correct' => 0],
                    ['texte' => 'x = 3', 'is_correct' => 0],
                    ['texte' => 'x = 11', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quelle est la probabilité d\'obtenir un 6 en lançant un dé équilibré à 6 faces ?',
                'explication' => 'Un dé équilibré a 6 faces équiprobables. P(6) = 1/6.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => '1/6', 'is_correct' => 1],
                    ['texte' => '1/3', 'is_correct' => 0],
                    ['texte' => '1/2', 'is_correct' => 0],
                    ['texte' => '1/12', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quelles propriétés sont vraies pour un triangle rectangle ?',
                'explication' => 'Un triangle rectangle possède un angle droit (90°) et vérifie le théorème de Pythagore (a² + b² = c²).',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Il possède un angle de 90°', 'is_correct' => 1],
                    ['texte' => 'Il vérifie le théorème de Pythagore', 'is_correct' => 1],
                    ['texte' => 'Tous ses côtés sont égaux', 'is_correct' => 0],
                    ['texte' => 'La somme de ses angles fait 360°', 'is_correct' => 0],
                ],
            ],
        ],
        'Français' => [
            [
                'enonce'      => 'Quel est le pluriel du mot « journal » ?',
                'explication' => 'Les noms en -al forment généralement leur pluriel en -aux : un journal → des journaux.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Journaux', 'is_correct' => 1],
                    ['texte' => 'Journals', 'is_correct' => 0],
                    ['texte' => 'Journales', 'is_correct' => 0],
                    ['texte' => 'Journalles', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Dans la phrase « Les enfants jouent dans la cour », quel est le sujet ?',
                'explication' => 'Le sujet est « Les enfants » car c\'est le groupe nominal qui fait l\'action de jouer.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Les enfants', 'is_correct' => 1],
                    ['texte' => 'La cour', 'is_correct' => 0],
                    ['texte' => 'Jouent', 'is_correct' => 0],
                    ['texte' => 'Dans', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quelle figure de style consiste à exagérer la réalité ?',
                'explication' => 'L\'hyperbole est une figure de style qui consiste à exagérer l\'expression pour frapper l\'esprit.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'L\'hyperbole', 'is_correct' => 1],
                    ['texte' => 'La métaphore', 'is_correct' => 0],
                    ['texte' => 'L\'euphémisme', 'is_correct' => 0],
                    ['texte' => 'La litote', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quel temps verbal est utilisé dans « Il chantait sous la pluie » ?',
                'explication' => '« Chantait » est conjugué à l\'imparfait de l\'indicatif, temps utilisé pour décrire des actions habituelles ou des situations dans le passé.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Imparfait de l\'indicatif', 'is_correct' => 1],
                    ['texte' => 'Passé simple', 'is_correct' => 0],
                    ['texte' => 'Passé composé', 'is_correct' => 0],
                    ['texte' => 'Plus-que-parfait', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Quels mots sont des conjonctions de coordination en français ?',
                'explication' => 'Les conjonctions de coordination se retiennent grâce à la phrase mnémotechnique « Mais où et donc or ni car ».',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Mais', 'is_correct' => 1],
                    ['texte' => 'Or', 'is_correct' => 1],
                    ['texte' => 'Puisque', 'is_correct' => 0],
                    ['texte' => 'Lorsque', 'is_correct' => 0],
                ],
            ],
        ],
    ],
    // --- Archives, Documentation, Bibliothèque (Session 2025, Sujet N°3) ---
    2 => [
        'Spécialité : Catalogage & Normalisation' => [
            [
                'enonce'      => 'ISBD signifie :',
                'explication' => 'ISBD signifie International Standard Bibliographic Description (Description bibliographique internationale normalisée).',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'International Standard Boock Description', 'is_correct' => 0],
                    ['texte' => 'International Standard Bibliographic Description', 'is_correct' => 1],
                    ['texte' => 'International Standard Bibliothèque Description', 'is_correct' => 0],
                    ['texte' => 'Internale Standard Boock Description', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'AFNOR signifie :',
                'explication' => 'L\'AFNOR est l\'Association Française de Normalisation.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Association Française de Normalisation', 'is_correct' => 1],
                    ['texte' => 'Association Française de Nationalisation', 'is_correct' => 0],
                    ['texte' => 'Action Française de Normalisation', 'is_correct' => 0],
                    ['texte' => 'aucune bonne réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'La notice bibliographique est composée de :',
                'explication' => 'Selon la norme ISBD, la notice bibliographique est structurée en 9 zones (dont la zone 0 ajoutée lors de la révision consolidée).',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => '8 zones', 'is_correct' => 0],
                    ['texte' => '9 zones', 'is_correct' => 1],
                    ['texte' => '7 zones', 'is_correct' => 0],
                    ['texte' => 'aucune réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'La vedette auteur peut être :',
                'explication' => 'En catalogage, une vedette auteur peut désigner une personne physique ou une personne morale (collectivité).',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'une personne physique', 'is_correct' => 1],
                    ['texte' => 'une personne morale', 'is_correct' => 1],
                    ['texte' => 'une personne privée', 'is_correct' => 0],
                    ['texte' => 'aucune bonne réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Les fonctions du catalogue sont :',
                'explication' => 'Le catalogue sert d\'instrument de recherche (localisation), d\'instrument de communication et de référentiel d\'audit et de commande.',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'instrument de recherche (localisation)', 'is_correct' => 1],
                    ['texte' => 'instrument de communication', 'is_correct' => 1],
                    ['texte' => 'référentiel d\'audit et de commande', 'is_correct' => 1],
                    ['texte' => 'instrument de catalogage', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'La vedette auteur est :',
                'explication' => 'La vedette auteur correspond à l\'auteur principal du document et/ou au premier auteur mentionné sur la page de titre.',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'l\'auteur principal du document', 'is_correct' => 1],
                    ['texte' => 'le premier auteur sur la page de titre', 'is_correct' => 1],
                    ['texte' => 'la personne physique qui a écrit le document', 'is_correct' => 0],
                    ['texte' => 'la personne à qui appartient le document', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Le catalogue est :',
                'explication' => 'Un catalogue est un ensemble de notices bibliographiques de documents rédigées et présentées selon des normes, sur support papier ou électronique.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'un ensemble de notices bibliographiques de documents rédigées et présentées selon des normes dans un document sous forme papier ou électronique', 'is_correct' => 1],
                    ['texte' => 'une technique qui consiste à identifier les documents', 'is_correct' => 0],
                    ['texte' => 'une technique de gestion des documents', 'is_correct' => 0],
                    ['texte' => 'une technique de sauvegarde des documents', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Une notice d\'un document est :',
                'explication' => 'Une notice bibliographique est une fiche contenant l\'ensemble des données permettant l\'identification d\'un document.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'une fiche contenant l\'ensemble des données bibliographiques permettant l\'identification d\'un document', 'is_correct' => 1],
                    ['texte' => 'une fiche d\'inventaire d\'un document', 'is_correct' => 0],
                    ['texte' => 'une synthèse d\'un document', 'is_correct' => 0],
                    ['texte' => 'une fiche de communication des documents', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Une notice synthétique est :',
                'explication' => 'La notice synthétique contient les éléments nécessaires à l\'identification d\'un document.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'une notice qui contient les éléments nécessaires à l\'identification d\'un document', 'is_correct' => 1],
                    ['texte' => 'une notice qui fait la synthèse d\'un document', 'is_correct' => 0],
                    ['texte' => 'une notice qui décrit le document', 'is_correct' => 0],
                    ['texte' => 'aucune bonne réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Une notice analytique est :',
                'explication' => 'La notice analytique comprend une analyse ou un résumé objectif (sans jugement de valeur).',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'une notice qui comprend une analyse ou un résumé sans jugement de valeur', 'is_correct' => 1],
                    ['texte' => 'une notice qui comprend une analyse avec jugement de valeur', 'is_correct' => 0],
                    ['texte' => 'une notice analysée', 'is_correct' => 0],
                    ['texte' => 'rédaction d\'une notice', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Une notice descriptive est :',
                'explication' => 'La notice descriptive décrit matériellement l\'exemplaire : papier, reliure, illustrations, pagination, nombre de cahiers.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'une notice qui décrit matériellement l\'exemplaire : papier, reliure, illustrations, pagination, nombre de cahiers', 'is_correct' => 1],
                    ['texte' => 'une notice qui décrit le document', 'is_correct' => 0],
                    ['texte' => 'une notice qui fait la synthèse du document', 'is_correct' => 0],
                    ['texte' => 'aucune réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Le catalogue local est :',
                'explication' => 'Le catalogue local décrit les documents existant dans une seule bibliothèque.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'le catalogue qui décrit une localité', 'is_correct' => 0],
                    ['texte' => 'le catalogue d\'une bibliothèque', 'is_correct' => 0],
                    ['texte' => 'le catalogue qui décrit les documents existant dans une seule bibliothèque', 'is_correct' => 1],
                    ['texte' => 'le catalogue qui décrit les documents contenus dans plusieurs bibliothèques', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Le catalogue commun est :',
                'explication' => 'Le catalogue commun décrit les documents de plusieurs bibliothèques relevant d\'un même organisme ou d\'une même thématique.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'le catalogue qui décrit les documents de plusieurs bibliothèques relevant d\'un même organisme, d\'une même thématique', 'is_correct' => 1],
                    ['texte' => 'le catalogue qui décrit les documents existant dans une seule bibliothèque', 'is_correct' => 0],
                    ['texte' => 'le catalogue qui décrit les documents contenus dans plusieurs bibliothèques', 'is_correct' => 0],
                    ['texte' => 'aucune réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'Le catalogue collectif est :',
                'explication' => 'Le catalogue collectif regroupe et décrit les catalogues de plusieurs bibliothèques.',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'le catalogue qui décrit les catalogues de plusieurs bibliothèques', 'is_correct' => 1],
                    ['texte' => 'le catalogue qui décrit les documents existant dans une seule bibliothèque', 'is_correct' => 0],
                    ['texte' => 'le catalogue d\'une bibliothèque centrale', 'is_correct' => 0],
                    ['texte' => 'aucune réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'OIB signifie :',
                'explication' => 'OIB signifie Office International de Bibliographie.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Office International de Bibliothèque', 'is_correct' => 0],
                    ['texte' => 'Office International de Bibliographie', 'is_correct' => 1],
                    ['texte' => 'Office Interne de Bibliographie', 'is_correct' => 0],
                    ['texte' => 'Offre Interne de Bibliothèque', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'OIB a été créé par :',
                'explication' => 'L\'Office International de Bibliographie (OIB) a été fondé en 1895 à Bruxelles par Paul Otlet et Henri Lafontaine.',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'Paul Otlet', 'is_correct' => 1],
                    ['texte' => 'Henri Lafontaine', 'is_correct' => 1],
                    ['texte' => 'Paul HENRI', 'is_correct' => 0],
                    ['texte' => 'Paul LAFONTAINE', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'L\'institut qui s\'occupe de la normalisation au Burkina Faso est :',
                'explication' => 'Au Burkina Faso, l\'agence chargée de la normalisation et de la certification est ABNORMES (ABNORM).',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'Faso normes', 'is_correct' => 0],
                    ['texte' => 'ABNORMES', 'is_correct' => 1],
                    ['texte' => 'ABMARQUE', 'is_correct' => 0],
                    ['texte' => 'aucune réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'ISO signifie :',
                'explication' => 'ISO signifie International Standard Organisation (Organisation internationale de normalisation).',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'International Standard Organisation', 'is_correct' => 1],
                    ['texte' => 'International Standard Organe', 'is_correct' => 0],
                    ['texte' => 'Institut Standard Organisation', 'is_correct' => 0],
                    ['texte' => 'aucune bonne réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'ISO a été créé le :',
                'explication' => 'L\'ISO a été officiellement créée le 25 février 1947 (date retenue dans le corrigé du sujet).',
                'multiple'    => 0,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => '24 février 1947', 'is_correct' => 0],
                    ['texte' => '25 février 1947', 'is_correct' => 1],
                    ['texte' => '26 février 1947', 'is_correct' => 0],
                    ['texte' => 'aucune bonne réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'La zone d\'édition est :',
                'explication' => 'La zone 2 (zone d\'édition) comprend la mention d\'édition, de réédition et les mentions de mise à jour.',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'la deuxième zone dans la description', 'is_correct' => 1],
                    ['texte' => 'contient la mention d\'édition', 'is_correct' => 1],
                    ['texte' => 'la mention de réédition', 'is_correct' => 1],
                    ['texte' => 'les mentions de mise à jour', 'is_correct' => 1],
                ],
            ],
            [
                'enonce'      => 'La zone du titre contient :',
                'explication' => 'La zone 1 (zone du titre et de la mention de responsabilité) regroupe le titre du document, les mentions de responsabilité, le titre parallèle et le complément de titre.',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'le titre du document', 'is_correct' => 1],
                    ['texte' => 'les mentions de responsabilités', 'is_correct' => 1],
                    ['texte' => 'le titre parallèle', 'is_correct' => 1],
                    ['texte' => 'le complément de titre', 'is_correct' => 1],
                ],
            ],
            [
                'enonce'      => 'Le titre parallèle est :',
                'explication' => 'Le titre parallèle est le titre propre du document traduit ou présenté dans une autre langue.',
                'multiple'    => 0,
                'difficulte'  => 1,
                'options'     => [
                    ['texte' => 'le titre du document dans une autre langue', 'is_correct' => 1],
                    ['texte' => 'un complément de titre', 'is_correct' => 0],
                    ['texte' => 'un titre alternatif', 'is_correct' => 0],
                    ['texte' => 'aucune bonne réponse', 'is_correct' => 0],
                ],
            ],
            [
                'enonce'      => 'La zone 3 contient :',
                'explication' => 'La zone 3 (zone particulière à certains types de documents) contient notamment les données mathématiques, mentions d\'échelles, présentation musicale et numérotation des publications en série.',
                'multiple'    => 1,
                'difficulte'  => 3,
                'options'     => [
                    ['texte' => 'les données mathématiques', 'is_correct' => 1],
                    ['texte' => 'les mentions d\'échelles', 'is_correct' => 1],
                    ['texte' => 'les mentions de présentation musicale', 'is_correct' => 1],
                    ['texte' => 'la numérotation', 'is_correct' => 1],
                ],
            ],
            [
                'enonce'      => 'La zone 4 contient :',
                'explication' => 'La zone 4 (zone de publication, diffusion, impression) regroupe le lieu de publication, le nom de l\'éditeur, le nom de l\'imprimeur et la date d\'impression/publication.',
                'multiple'    => 1,
                'difficulte'  => 2,
                'options'     => [
                    ['texte' => 'le lieu de publication', 'is_correct' => 1],
                    ['texte' => 'le nom de l\'éditeur', 'is_correct' => 1],
                    ['texte' => 'le nom de l\'imprimeur', 'is_correct' => 1],
                    ['texte' => 'la date d\'impression', 'is_correct' => 1],
                ],
            ],
        ],
    ],
];

foreach ($matieresQuestions as $idx => $matieres) {
    $concoursId = $concoursIds[$idx];
    echo "\n--- Concours ID={$concoursId} ---\n";

    foreach ($matieres as $matiereName => $questions) {
        // Vérifier si la matière existe déjà
        $stmt = $pdo->prepare('SELECT id FROM matieres WHERE concours_id = ? AND nom = ?');
        $stmt->execute([$concoursId, $matiereName]);
        $existing = $stmt->fetch();

        if ($existing) {
            $matiereId = (int)$existing['id'];
            echo "– Matière « {$matiereName} » existe déjà (id={$matiereId}).\n";
        } else {
            $stmt = $pdo->prepare('INSERT INTO matieres (concours_id, nom) VALUES (?, ?)');
            $stmt->execute([$concoursId, $matiereName]);
            $matiereId = (int)$pdo->lastInsertId();
            echo "✔ Matière « {$matiereName} » créée.\n";
        }

        // Questions
        foreach ($questions as $q) {
            // Vérifier si la question existe déjà (par énoncé + concours)
            $stmt = $pdo->prepare('SELECT id FROM questions WHERE concours_id = ? AND enonce = ?');
            $stmt->execute([$concoursId, $q['enonce']]);
            if ($stmt->fetch()) {
                echo "  – Question existante, ignorée.\n";
                continue;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO questions (concours_id, matiere_id, enonce, explication, multiple, difficulte, officiel, publie)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([
                $concoursId,
                $matiereId,
                $q['enonce'],
                $q['explication'],
                $q['multiple'],
                $q['difficulte'],
                $idx === 2 ? 1 : 0,
            ]);
            $questionId = (int)$pdo->lastInsertId();

            foreach ($q['options'] as $opt) {
                $stmt = $pdo->prepare(
                    'INSERT INTO options_qcm (question_id, texte, is_correct) VALUES (?, ?, ?)'
                );
                $stmt->execute([$questionId, $opt['texte'], $opt['is_correct']]);
            }

            echo "  ✔ Question ajoutée (id={$questionId}).\n";
        }
    }
}

// -----------------------------------------------------------------
// 4. Articles réels & guides de préparation
// -----------------------------------------------------------------
echo "\n--- Articles & Guides ---\n";

$articlesData = [
    [
        'titre'         => 'Réussir le concours d\'entrée à l\'ENAM : épreuves, calendrier et méthode de révision',
        'slug'          => 'reussir-concours-enam-methode-epreuves',
        'categorie'     => 'Guides Concours',
        'temps_lecture' => 5,
        'auteur'        => 'Rédaction Concours Master',
        'resume'        => 'Tour d\'horizon complet des cycles de l\'ENAM au Burkina Faso, des matières incontournables en droit et culture générale, et d\'un plan d\'entraînement efficace.',
        'contenu'       => <<<'HTML'
<p>L'<strong>École Nationale d'Administration et de Magistrature (ENAM)</strong> forme les cadres supérieurs et moyens de l'administration publique burkinabè. Chaque année, plusieurs milliers de candidats se présentent aux concours directs et professionnels, ce qui rend la préparation méthodique indispensable.</p>

<h2>1. Comprendre la structure des épreuves</h2>
<p>Selon le cycle visé (Administration générale, Finances, Travail, Magistrature ou Greffe), les épreuves combinent généralement des tests psychotechniques ou de culture générale sous forme de QCM et des épreuves techniques spécialisées.</p>
<ul>
  <li><strong>Droit constitutionnel</strong> : Constitution du 2 juin 1991, organisation des pouvoirs publics, rôle du Conseil constitutionnel et droits fondamentaux.</li>
  <li><strong>Droit administratif</strong> : principe de légalité, actes administratifs unilatéraux, contrats administratifs et recours pour excès de pouvoir devant le Conseil d'État.</li>
  <li><strong>Culture générale</strong> : histoire contemporaine du Burkina Faso, intégration régionale (UEMOA, CEDEAO, AES) et grands enjeux économiques et sociaux.</li>
</ul>

<h2>2. Alterner apprentissage et examen blanc</h2>
<p>Une erreur fréquente consiste à accumuler uniquement des cours théoriques sans se tester en conditions réelles. Sur Concours Master, utilisez d'abord le <strong>mode Apprentissage</strong> pour comprendre chaque correction, puis passez au <strong>mode Examen blanc</strong> chronométré afin de travailler votre vitesse de lecture.</p>

<blockquote>Règle d'or : ne laissez jamais une erreur sans lire son explication. Tenir un carnet des notions mal maîtrisées permet de gagner 15 à 20 % de points en quelques semaines.</blockquote>

<h2>3. Préparer le dossier administratif à l'avance</h2>
<p>Anticipez la légalisation des diplômes, la demande de certificat de nationalité et l'extrait d'acte de naissance dès l'ouverture de la campagne pour éviter les files d'attente de dernière minute et vous concentrer pleinement sur vos révisions.</p>
HTML,
    ],
    [
        'titre'         => 'Concours des Douanes du Burkina Faso : maîtriser la comptabilité, les maths et le français',
        'slug'          => 'concours-douanes-burkina-comptabilite-maths-francais',
        'categorie'     => 'Guides Concours',
        'temps_lecture' => 5,
        'auteur'        => 'Rédaction Concours Master',
        'resume'        => 'Les notions clés à réviser pour intégrer l\'administration des Douanes : plan comptable SYSCOHADA, calcul commercial, orthographe administrative et préparation physique.',
        'contenu'       => <<<'HTML'
<p>Le recrutement à la <strong>Direction Générale des Douanes (DGD)</strong> attire chaque année un large public, du niveau BEPC/BAC pour les agents et contrôleurs jusqu'à la Licence/Master pour les inspecteurs. La régularité fait toute la différence.</p>

<h2>1. Comptabilité générale (référentiel SYSCOHADA)</h2>
<p>La maîtrise du plan comptable OHADA est un passage obligé pour les filières financières et douanières :</p>
<ul>
  <li>Distinguer les classes du bilan (classes 1 à 5) des comptes de gestion : <strong>classe 6 pour les charges</strong> et <strong>classe 7 pour les produits</strong>.</li>
  <li>Savoir lire un bilan (Actif = Passif) et calculer le résultat net de l'exercice.</li>
  <li>Comprendre les principes comptables fondamentaux : prudence, coût historique, engagement et continuité d'exploitation.</li>
</ul>

<h2>2. Mathématiques et calcul rapide</h2>
<p>Les QCM évaluent votre aisance sur les pourcentages (remises, TVA, droits de douane), les équations du premier degré, les proportions et les probabilités simples. Entraînez-vous sans calculatrice pour gagner de précieuses secondes le jour de l'épreuve.</p>

<h2>3. Expression française et rigueur</h2>
<p>Les questions de français ciblent les accords complexes (participe passé, pluriels irréguliers comme <em>journal / journaux</em>), la conjugaison des temps du récit et l'identification précise des fonctions grammaticales.</p>

<blockquote>En parallèle des épreuves écrites, entretenez votre condition physique dès le début de votre préparation : course d'endurance et exercices de base ne s'improvisent pas la veille des tests sportifs.</blockquote>
HTML,
    ],
    [
        'titre'         => 'Droit constitutionnel burkinabè : les 8 repères essentiels avant le jour J',
        'slug'          => 'droit-constitutionnel-burkina-reperes-essentiels',
        'categorie'     => 'Fiches de révision',
        'temps_lecture' => 6,
        'auteur'        => 'Département Droit Public',
        'resume'        => 'Fiche synthétique sur la Constitution du 2 juin 1991, les juridictions suprêmes (Conseil constitutionnel, Conseil d\'État, Cour de cassation) et l\'organisation territoriale.',
        'contenu'       => <<<'HTML'
<p>Le droit constitutionnel et l'organisation administrative figurent au programme de la quasi-totalité des concours de la fonction publique. Voici les repères fondamentaux à mémoriser sans hésitation.</p>

<h2>1. La Constitution du 2 juin 1991</h2>
<p>Adoptée par référendum le <strong>2 juin 1991</strong> et promulguée le 11 juin 1991, elle institue la IVe République du Burkina Faso. Elle consacre un État démocratique, unitaire et laïc fondé sur la séparation des trois pouvoirs : exécutif, législatif et judiciaire.</p>

<h2>2. Les hautes juridictions à ne pas confondre</h2>
<ul>
  <li><strong>Le Conseil constitutionnel</strong> : juge de la constitutionnalité des lois, des traités et de la régularité des élections nationales.</li>
  <li><strong>Le Conseil d'État</strong> : juridiction suprême de l'ordre administratif (recours pour excès de pouvoir, plein contentieux contre l'administration).</li>
  <li><strong>La Cour de cassation</strong> : plus haute juridiction de l'ordre judiciaire (affaires civiles, commerciales, sociales et pénales).</li>
  <li><strong>La Cour des comptes</strong> : contrôle des finances publiques et de la gestion des deniers de l'État.</li>
</ul>

<h2>3. Délais et notions administratives clés</h2>
<p>En contentieux administratif, le délai de droit commun du <strong>recours pour excès de pouvoir</strong> est de <strong>2 mois</strong> à compter de la publication ou de la notification de l'acte contesté. Le principe de légalité impose à toute autorité administrative de respecter la hiérarchie des normes.</p>
HTML,
    ],
    [
        'titre'         => 'Organiser ses révisions en 8 semaines : le planning 45/15 et la répétition espacée',
        'slug'          => 'organiser-revisions-concours-planning-8-semaines',
        'categorie'     => 'Méthodologie',
        'temps_lecture' => 4,
        'auteur'        => 'Équipe Pédagogique',
        'resume'        => 'Comment structurer votre emploi du temps entre travail, études et préparation au concours grâce aux blocs de concentration 45/15 et aux tests espacés.',
        'contenu'       => <<<'HTML'
<p>La majorité des candidats abandonnent ou s'épuisent non par manque de capacités, mais à cause d'un programme trop flou. Un planning réaliste sur 8 semaines permet de progresser régulièrement sans saturation.</p>

<h2>La règle des sessions 45 / 15</h2>
<p>Travaillez par blocs de <strong>45 minutes de concentration totale</strong> (téléphone en mode silencieux), suivies de <strong>15 minutes de pause réelle</strong>. Deux blocs quotidiens bien menés valent mieux que quatre heures passées à relire passivement un polycopié.</p>

<h2>Découpage hebdomadaire recommandé</h2>
<ol>
  <li><strong>Lundi à mercredi</strong> : révision d'une matière ciblée suivie d'un QCM de 10 à 15 questions en <em>mode Apprentissage</em>.</li>
  <li><strong>Jeudi et vendredi</strong> : reprise des questions ratées et approfondissement des explications.</li>
  <li><strong>Samedi matin</strong> : <em>Examen blanc chronométré</em> (20 à 30 questions) sur l'ensemble du programme.</li>
  <li><strong>Dimanche</strong> : repos ou lecture légère d'articles de culture générale.</li>
</ol>

<blockquote>Utilisez votre tableau de bord Concours Master chaque semaine pour vérifier l'évolution de votre score moyen et identifier les matières qui demandent un effort supplémentaire.</blockquote>
HTML,
    ],
    [
        'titre'         => 'Éviter les pièges classiques des QCM : choix multiples, formulations négatives et gestion du temps',
        'slug'          => 'eviter-pieges-classiques-qcm-concours',
        'categorie'     => 'Stratégie QCM',
        'temps_lecture' => 4,
        'auteur'        => 'Rédaction Concours Master',
        'resume'        => 'Apprenez à repérer les distracteurs, à gérer les questions à réponses multiples et à ne plus perdre de points sur des erreurs d\'inattention.',
        'contenu'       => <<<'HTML'
<p>Même avec une excellente maîtrise du cours, de nombreux candidats perdent de précieux points à cause de la mécanique même des QCM. Voici quatre réflexes professionnels à adopter dès vos entraînements.</p>

<h2>1. Repérer les mots absolus</h2>
<p>Méfiez-vous des propositions contenant des termes absolus comme <em>« toujours »</em>, <em>« jamais »</em>, <em>« uniquement »</em> ou <em>« exclusivement »</em>. En droit comme en économie, il existe presque toujours des exceptions.</p>

<h2>2. Lire la consigne jusqu'au dernier mot</h2>
<p>Un grand classique des sujets de concours consiste à formuler l'énoncé à la forme négative : <em>« Parmi ces affirmations, laquelle est fausse ? »</em> ou <em>« Toutes ces propositions sont exactes, sauf une »</em>. Prenez l'habitude de souligner mentalement le mot clé de l'énoncé avant de regarder les options.</p>

<h2>3. Maîtriser le rythme en mode Examen</h2>
<ul>
  <li>Ne bloquez jamais plus de <strong>60 secondes</strong> sur une question difficile au premier passage.</li>
  <li>Répondez d'abord aux questions dont vous êtes certain, puis revenez sur les cas douteux grâce aux pastilles de navigation numérotées.</li>
  <li>Sur les questions à <strong>choix multiples</strong>, vérifiez chaque proposition indépendamment comme un Vrai/Faux.</li>
</ul>
HTML,
    ],
    [
        'titre'         => 'Culture générale : les repères historiques et géographiques clés du Burkina Faso',
        'slug'          => 'culture-generale-reperes-burkina-faso',
        'categorie'     => 'Fiches de révision',
        'temps_lecture' => 5,
        'auteur'        => 'Rédaction Concours Master',
        'resume'        => 'Dates fondatrices, découpage administratif en 13 régions, signification des symboles nationaux et langues nationales pour briller en culture générale.',
        'contenu'       => <<<'HTML'
<p>Les épreuves de culture générale accordent une place centrale à l'histoire, à la géographie et aux institutions du Burkina Faso. Ce socle de connaissances est utile aussi bien à l'écrit qu'à l'oral d'admission.</p>

<h2>1. Dates historiques incontournables</h2>
<ul>
  <li><strong>11 décembre 1958</strong> : proclamation de la République de Haute-Volta.</li>
  <li><strong>5 août 1960</strong> : accession à l'indépendance.</li>
  <li><strong>4 août 1984</strong> : la Haute-Volta est rebaptisée <strong>Burkina Faso</strong> (« Pays des Hommes intègres », associant le mooré et le dioula).</li>
  <li><strong>2 juin 1991</strong> : adoption par référendum de la Constitution de la IVe République.</li>
</ul>

<h2>2. Géographie et administration</h2>
<p>Le pays compte <strong>13 régions administratives</strong>, subdivisées en 45 provinces et 351 communes. <strong>Ouagadougou</strong> est la capitale politique et administrative, tandis que <strong>Bobo-Dioulasso</strong> constitue le principal pôle économique de l'Ouest.</p>

<h2>3. Diversité linguistique et citoyenneté</h2>
<p>Outre le français, les principales langues nationales parlées sur le territoire sont notamment le <strong>mooré</strong>, le <strong>dioula</strong> et le <strong>fulfuldé</strong>. La devise nationale demeure <em>« Unité – Progrès – Justice »</em>.</p>
HTML,
    ],
    [
        'titre'         => 'Archives, Documentation, Bibliothèque (Session 2025) : fiche complète ISBD, notices et normalisation',
        'slug'          => 'archives-documentation-bibliotheque-2025-isbd-catalogage',
        'categorie'     => 'Fiches de révision',
        'temps_lecture' => 5,
        'auteur'        => 'Rédaction Concours Master',
        'resume'        => 'Synthèse du Sujet N°3 (Niveaux A, B, C) : les 9 zones de la notice ISBD, types de catalogues (local, commun, collectif), AFNOR, ISO, OIB et ABNORMES.',
        'contenu'       => <<<'HTML'
<p>Cette fiche accompagne le <strong>Sujet N°3 de Spécialité (Session 2025, Niveaux A, B, C)</strong> du concours professionnel <em>Archives, Documentation, Bibliothèque</em> au Burkina Faso.</p>

<h2>1. Catalogues et notices bibliographiques</h2>
<ul>
  <li><strong>Catalogue</strong> : ensemble de notices bibliographiques rédigées selon des normes sur support papier ou électronique (instrument de recherche, de communication et référentiel d'audit et de commande).</li>
  <li><strong>Catalogue local / commun / collectif</strong> : le catalogue local décrit les documents d'une seule bibliothèque ; le catalogue commun couvre plusieurs bibliothèques d'un même organisme ou thématique ; le catalogue collectif décrit les catalogues de plusieurs bibliothèques.</li>
  <li><strong>Types de notices</strong> : la <em>notice synthétique</em> identifie le document, la <em>notice analytique</em> fournit une analyse sans jugement de valeur, et la <em>notice descriptive</em> décrit matériellement l'exemplaire (papier, reliure, pagination, illustrations).</li>
</ul>

<h2>2. Les zones de la description ISBD (9 zones)</h2>
<ul>
  <li><strong>Zone 1 (Titre et mention de responsabilité)</strong> : titre, mentions de responsabilité, titre parallèle (titre dans une autre langue) et complément de titre.</li>
  <li><strong>Zone 2 (Édition)</strong> : mentions d'édition, de réédition et de mise à jour.</li>
  <li><strong>Zone 3 (Particulière à certains types de documents)</strong> : données mathématiques, échelles, présentation musicale, numérotation.</li>
  <li><strong>Zone 4 (Publication / impression)</strong> : lieu de publication, nom de l'éditeur, nom de l'imprimeur, date d'impression.</li>
</ul>

<h2>3. Normalisation et organismes clés</h2>
<p>Retenez les sigles essentiels : <strong>AFNOR</strong> (Association Française de Normalisation), <strong>ISO</strong> (International Standard Organisation, créée le 25 février 1947), <strong>OIB</strong> (Office International de Bibliographie fondé par Paul Otlet et Henri Lafontaine) et <strong>ABNORMES</strong> au Burkina Faso.</p>

<blockquote>Note sur le Sujet N°3 (Item 02) : l'item 02 sur <em>OPAC</em> (Online Public Access Catalog) comporte des options erronées dans la fiche d'origine sans corrigé indiqué ; il a donc été écarté du QCM noté afin de garantir la fiabilité de votre score.</blockquote>
HTML,
    ],
];

$stmtFindArt = $pdo->prepare('SELECT id FROM articles WHERE slug = ?');
$stmtInsArt  = $pdo->prepare(
    'INSERT INTO articles (titre, slug, categorie, resume, contenu, temps_lecture, auteur, publie)
     VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
);

foreach ($articlesData as $art) {
    $stmtFindArt->execute([$art['slug']]);
    if ($stmtFindArt->fetch()) {
        echo "– Article « {$art['titre']} » existe déjà.\n";
    } else {
        $stmtInsArt->execute([
            $art['titre'],
            $art['slug'],
            $art['categorie'],
            $art['resume'],
            $art['contenu'],
            $art['temps_lecture'],
            $art['auteur'],
        ]);
        echo "✔ Article créé : {$art['titre']}\n";
    }
}

echo "\n=== Seed terminé avec succès ! ===\n";
