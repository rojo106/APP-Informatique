# RoueLibre — APP Informatique (ISEP · Ingé 3 · S5 · 2026-2027)

Site web d'autopartage de véhicules à **Paris intramuros** (flotte à boîte automatique, objectif 100 % électrique), développé dans le cadre de l'Apprentissage Par Projet (APP Informatique) à l'ISEP.

## Équipe — Groupe 4C (G4C)
- **Valentin Duong**
- **Samet Tunguc**
- **Emirhan Kose**
- **Paul Monicat** *(responsable du site)*
- **Omid Golyani**
- **Noam Andriatsiory**
- **Théophile**

**Tutrice** : Yousra Chabchoub  
**Cliente** : Zakia Kazi

## Contenu du dépôt
- **`site-php/`** *(version dynamique — Lot 1)* : application **PHP 8.2 / MySQL** en architecture **MVC** (PDO préparé, protection XSS/CSRF, bilingue FR/EN, thème clair/sombre) :
  - `database/schema.sql` — Schéma normalisé (14 tables fidèles au diagramme UML des specs v1.0)
  - `database/seed.sql` — 100 véhicules à Paris (8 modèles, 97 disponibles, 25 électriques, 34 hybrides, 100 % boîte automatique, visuels plaques françaises), comptes démo, 29 Q/R FAQ, 45 articles légaux
  - `config/`, `models/`, `controllers/`, `views/`, `public/`
  - **Fonctionnalités dynamiques actives** : carte interactive Leaflet (Plan IGN v2) + API JSON MySQL (`?page=api/vehicules`), **géolocalisation réelle** (`navigator.geolocation` + distance Haversine + voiture la plus proche), FAQ/CGU/Mentions/Confidentialité depuis MySQL (`?page=api/faq`), formulaire `CONTACT` enregistré en BDD (`?page=api/contact`).
- **`RoueLibre/`** *(sauvegarde statique pour la démo)* : prototype front-end complet (10 pages HTML autonomes + `LICENCES-CONTENUS.txt`).

## Lancer la version dynamique en local (XAMPP)
1. Démarrer **MySQL** (et **Apache** pour **phpMyAdmin**) dans le panneau de contrôle XAMPP.
2. Importer `site-php/database/schema.sql` puis `site-php/database/seed.sql` (via **phpMyAdmin** ou `mysql -u root`).
3. Lancer le serveur PHP local (ou placer le dossier dans `C:\xampp\htdocs\`) :
   ```powershell
   C:\xampp\php\php.exe -S 127.0.0.1:8080 -t "site-php\public"
   ```
4. Ouvrir `http://127.0.0.1:8080/index.php?page=accueil` (la géolocalisation fonctionne sur `127.0.0.1` / `localhost` / HTTPS).

## Prochaines étapes
- **Lot 2** : Inscription (upload permis privé), connexion sans mot de passe (code e-mail), réservation anti-double réservation (`TRANSACTION` SQL), 4 photos départ/retour et historique dans `Mon compte`.
- **Lot 3** : Messagerie support complète et back-office administrateur (validation permis, CRUD véhicules, avis critiques, édition FAQ/CGU/Mentions).
