# Concours Master (PHP & MySQL)

Plateforme de préparation aux concours du Burkina Faso (QCM en 3 modes, examens blancs chronométrés, accès invité immédiat, tableau de bord candidat et panneau d'administration complet).

## 1. Utilisation en local (XAMPP)

1. Démarrer **Apache** et **MySQL** dans XAMPP (`C:\xampp3\xampp-control.exe`).
2. Importer [config/init_db.sql](file:///c:/xampp3/htdocs/concours-master/config/init_db.sql) dans MySQL / phpMyAdmin (`http://localhost/phpmyadmin`).
3. Peupler la base en ligne de commande :
   ```powershell
   C:\xampp3\php\php.exe config\seed.php
   ```
4. Ouvrir `http://localhost/concours-master/` (ou sur le même réseau Wi-Fi : `http://<IP_LOCALE>/concours-master/`).

## 2. Rendre le site accessible sur Internet (pour tout le monde)

### Option A — Partager immédiatement depuis ce PC (gratuit, sans hébergeur)
Installez **Cloudflare Tunnel** (ou **ngrok**) pour exposer votre Apache local via une URL publique HTTPS :
```powershell
winget install Cloudflare.cloudflared
cloudflared tunnel --url http://localhost:80
```
Partagez ensuite l'URL affichée suivie de `/concours-master/` (ex. `https://xxx.trycloudflare.com/concours-master/`).

### Option B — Déploiement permanent 24/7 sur un hébergeur PHP + MySQL
L'application détecte automatiquement son chemin (`/` ou sous-dossier) et supporte `.env` :
1. Choisissez un hébergement PHP 8+ & MySQL (ex. **InfinityFree** gratuit, **Alwaysdata**, **Hostinger**, **o2switch**).
2. Importez [config/init_db.sql](file:///c:/xampp3/htdocs/concours-master/config/init_db.sql) dans la base MySQL de l'hébergeur.
3. Copiez `.env.example` en `.env` à la racine avec vos identifiants MySQL :
   ```ini
   DB_HOST=votre_hote_mysql
   DB_PORT=3306
   DB_NAME=votre_base
   DB_USER=votre_utilisateur
   DB_PASS=votre_mot_de_passe
   APP_BASE_URL=
   ```
4. Envoyez les fichiers via FTP/Git (en excluant `node_modules/` et `app/`).
5. Exécutez `php config/seed.php` via SSH (ou créez le compte admin via SQL / inscription puis passez son `role` à `'admin'` dans phpMyAdmin).

## 3. Hébergement gratuit sur GitHub Pages (HTML/CSS/JS statique dans `docs/`)

Le dossier [docs/](file:///c:/xampp3/htdocs/concours-master/docs/index.html) contient une version **100 % HTML/CSS/JS** autonome (sans serveur PHP/MySQL requis), prête pour **GitHub Pages** :

1. Créez un dépôt sur GitHub et poussez le projet (`git add . && git commit -m "Deploy" && git push`).
2. Dans le dépôt GitHub, ouvrez **Settings → Pages**.
3. Sous **Build and deployment**, choisissez :
   - **Source** : `Deploy from a branch`
   - **Branch** : `main` (ou `master`) et dossier **`/docs`**
4. Cliquez sur **Save** : votre site est en ligne à l'adresse `https://<votre-pseudo>.github.io/<nom-du-depot>/`.

> Sur la version statique GitHub Pages, les QCM, articles et inscriptions fonctionnent directement dans le navigateur (`localStorage`). Aucun mot de passe n'est stocké dans le code source.

## Compte administrateur (installation locale / serveur)

Lors de l'exécution de `php config/seed.php`, définissez la variable `ADMIN_INITIAL_PASSWORD` (ou saisissez le mot de passe dans le terminal) pour créer l'administrateur `admin@concours.local`.
Ne publiez jamais vos mots de passe ni votre fichier `.env` sur un dépôt public.
