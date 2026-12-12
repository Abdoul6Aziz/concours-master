-- =============================================================
-- Concours Master – Schéma de base de données MySQL
-- À exécuter via phpMyAdmin ou mysql CLI
-- =============================================================

CREATE DATABASE IF NOT EXISTS concours_master
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE concours_master;

-- -----------------------------------------------
-- Table : users (remplace profiles + auth.users)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pseudo VARCHAR(100) UNIQUE NOT NULL,
  email VARCHAR(255) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('etudiant','admin','editeur') NOT NULL DEFAULT 'etudiant',
  avatar VARCHAR(255) DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Table : concours
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS concours (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(255) NOT NULL,
  domaine VARCHAR(100),
  description TEXT,
  conditions TEXT,
  image VARCHAR(255) DEFAULT NULL,
  publie TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Table : matieres
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS matieres (
  id INT AUTO_INCREMENT PRIMARY KEY,
  concours_id INT NOT NULL,
  nom VARCHAR(255) NOT NULL,
  FOREIGN KEY (concours_id) REFERENCES concours(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Table : questions
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  concours_id INT NOT NULL,
  matiere_id INT DEFAULT NULL,
  enonce TEXT NOT NULL,
  explication TEXT,
  multiple TINYINT(1) DEFAULT 0,
  difficulte TINYINT DEFAULT 1,
  officiel TINYINT(1) DEFAULT 0,
  publie TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (concours_id) REFERENCES concours(id) ON DELETE CASCADE,
  FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Table : options_qcm (réponses possibles)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS options_qcm (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  texte TEXT NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Table : attempts (tentatives)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  concours_id INT NOT NULL,
  mode ENUM('apprentissage','entrainement','examen') NOT NULL DEFAULT 'entrainement',
  score INT DEFAULT NULL,
  total INT DEFAULT NULL,
  duree_s INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (concours_id) REFERENCES concours(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Table : attempt_answers (réponses données)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS attempt_answers (
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  selected_ids JSON,
  correct TINYINT(1) DEFAULT NULL,
  PRIMARY KEY (attempt_id, question_id),
  FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Table : articles (guides, fiches, conseils réels)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(255) NOT NULL,
  slug VARCHAR(255) UNIQUE NOT NULL,
  categorie VARCHAR(100) NOT NULL DEFAULT 'Méthodologie',
  resume TEXT NOT NULL,
  contenu LONGTEXT NOT NULL,
  temps_lecture TINYINT DEFAULT 4,
  auteur VARCHAR(120) DEFAULT 'Équipe Concours Master',
  publie TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Utilisateur admin par défaut
-- NOTE : Exécutez  php config/seed.php  pour créer
--        l'admin et les données de démonstration.
--        Le mot de passe sera hashé correctement via
--        password_hash() de PHP.
-- -----------------------------------------------
