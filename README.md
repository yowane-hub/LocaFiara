# LocaFiara — Plateforme de Location de Véhicules à Madagascar

Application web complète de location de véhicules (**Voitures, Motos, Camions**) basée à **Antsirabe (Madagascar)**, développée en **PHP 8 + PDO MySQL**, stylisée avec **Tailwind CSS v4 compilé localement** (100 % fonctionnel hors ligne, sans CDN) et dotée d’une interface client, d’un espace administrateur complet, d’une facturation PDF imprimable et de notifications par e-mail via **PHPMailer**.

---

## Sommaire

1. [Fonctionnalités principales](#-fonctionnalités-principales)
2. [Architecture & Technologies](#-architecture--technologies)
3. [Structure complète du projet](#-structure-complète-du-projet)
4. [Explication détaillée des fichiers](#-explication-détaillée-des-fichiers)
5. [Base de données MySQL (LocaFiara)](#-base-de-données-mysql-locafiara)
6. [Installer ou copier le projet sur un autre PC](#-installer-ou-copier-le-projet-sur-un-autre-pc)
7. [Compiler Tailwind CSS en local (v4)](#-compiler-tailwind-css-en-local-v4)
8. [Configuration des e-mails (PHPMailer)](#-configuration-des-e-mails-phpmailer)
9. [Dépannage rapide](#-dépannage-rapide)

---

## Fonctionnalités principales

### Espace Client
- **Catalogue filtrable & recherche** (`index.php`, `vehicules.php`) : filtrage par catégorie (`1 = Voiture`, `2 = Moto`, `3 = Camion`), recherche par marque/modèle, affichage des photos stockées en `LONGBLOB` et notes moyennes clients.
- **Réservation avec calcul en direct** (`reservation.php`) : prise en charge et restitution parmi les villes de Madagascar, calcul automatique du nombre de jours (1er jour inclus), option chauffeur à **20 000 Ar/jour** et aperçu du tarif total / acompte 50 %.
- **Paiement Mobile Money** (`payer.php`, `traitement_paiement.php`) : règlement à **100 %** ou **acompte 50 %** via MVola, Orange Money ou Airtel Money avec saisie de référence SMS.
- **Suivi, avis & facture PDF** (`mes_reservations.php`, `traitement_avis.php`, `telecharger_facture.php`) : annulation avant confirmation, dépôt d’avis noté sur 5 étoiles, affichage et impression PDF de la facture officielle `FACT-AAAA-XXXX`.
- **Authentification complète** (`login.php`, `register.php`, `logout.php`) : inscription avec contrôle de mot de passe fort, connexion par prénom, affichage/masquage du mot de passe (`assets/js/login.js`) et récupération par numéro de téléphone.

### Espace Administrateur
- **Tableau de bord KPI** (`admin_dashboard.php`) : suivi des réservations, chiffre d’affaires validé, paiements en attente, mise à jour directe du statut des réservations (`en_attente`, `confirmee`, `annulee`).
- **Gestion de la flotte** (`admin_vehicule.php`) : ajout de véhicules avec upload de photo (`LONGBLOB`), bascule `disponible / indisponible` et suppression sécurisée.
- **Gestion des chauffeurs** (`admin_drivers.php`) : ajout, changement de disponibilité (`disponible / en_mission`) et suppression.
- **Validation des paiements & e-mail automatique** (`admin_paiements.php`) : vérification des références SMS ; la validation confirme automatiquement la réservation, génère la facture dans `invoices` et envoie un e-mail de confirmation au client via `config/mail.php`.

### Interface & Exécution Locale
- **100 % responsive** : menus adaptatifs, barre de recherche mobile dédiée et cartes mobiles sur les écrans d’administration.
- **Mode clair / sombre persistant** : mémorisé dans `localStorage` (`locafiara_theme`) et synchronisé entre `data-theme="dark"` et la classe Tailwind `.dark`.
- **Zéro dépendance CDN** : Tailwind CSS v4 compilé localement (`assets/css/tailwind.css`), icônes Lucide locales (`assets/js/lucide.min.js`) et polices locales (`DM Sans`, `Plus Jakarta Sans`).

---

## Architecture & Technologies

| Couche | Technologie | Rôle |
| :--- | :--- | :--- |
| **Serveur Web** | Apache 2 (Kali Linux / XAMPP / LAMP) | Exécution des pages PHP sur `http://localhost/LocaF/` |
| **Backend** | PHP 8+ (PDO) | Logique métier, sessions, requêtes SQL préparées |
| **Base de données** | MySQL / MariaDB (`LocaFiara`) | Persistance des utilisateurs, véhicules, réservations, paiements, factures |
| **CSS & Thème** | Tailwind CSS v4 (`v4.3.3`) | Styles utilitaires compilés localement + dark mode par classe |
| **Icônes & Polices** | Lucide SVG local + WOFF2 locaux | Rendu complet hors ligne sans appel externe |
| **Messagerie** | PHPMailer (`libs/`) | Envoi des notifications e-mail SMTP lors de la validation de paiement |

---

## Structure complète du projet

```text
LocaF/
├── README.md                      # Documentation complète du projet
├── install_local.sh               # Script d'installation des polices locales + compilation Tailwind
│
├── config/
│   ├── db.php                     # Connexion PDO à la base MySQL LocaFiara
│   └── mail.php                   # Configuration SMTP PHPMailer (envoyerMailLocaFiara)
│
├── includes/
│   ├── header.php                 # En-tête client (navigation 2 barres, recherche, dark mode)
│   ├── admin_header.php           # En-tête admin (contrôle rôle admin, onglets gestion)
│   └── footer.php                 # Pied de page global, init Lucide & sync dark mode
│
├── assets/
│   ├── css/
│   │   ├── input.css              # Source Tailwind v4 (@import, @custom-variant dark, @source, @theme)
│   │   └── tailwind.css           # Feuille CSS compilée localement (chargée par PHP)
│   ├── fonts/
│   │   ├── dm-sans.woff2          # Police principale DM Sans (téléchargée par install_local.sh)
│   │   └── plus-jakarta-sans.woff2# Police titres Plus Jakarta Sans
│   ├── image/
│   │   └── IMG_5855.WEBP          # Visuel panoramique du Hero d'accueil
│   └── js/
│       ├── lucide.min.js          # Moteur d'icônes SVG Lucide hors ligne
│       ├── theme.js               # Gestion du bouton Soleil/Lune (locafiara_theme)
│       ├── menu.js                # Ouverture/fermeture du menu burger mobile (#main-nav.open)
│       └── login.js               # Affichage/masquage du mot de passe (#togglePassword)
│
├── libs/                          # Bibliothèque PHPMailer (SMTP / Exception)
│
├── index.php                      # Page d'accueil (Hero + 4 cartes catégories + flotte disponible)
├── vehicules.php                  # Catalogue filtrable par catégorie, recherche et tri
├── reservation.php                # Fiche véhicule + calculateur temps réel (jours & chauffeur)
├── traitement_reservation.php     # Enregistrement POST d'une nouvelle réservation
├── mes_reservations.php           # Espace client : suivi, annulation, paiement, avis, facture
├── annuler_reservation.php        # Annulation d'une réservation en attente
├── payer.php                      # Formulaire Mobile Money (MVola / Orange / Airtel + référence)
├── traitement_paiement.php        # Enregistrement POST de la transaction en attente de validation
├── telecharger_facture.php        # Facture officielle HTML & impression PDF
├── traitement_avis.php            # Enregistrement d'un avis client (note + commentaire)
│
├── login.php                      # Connexion client/admin + récupération mot de passe par téléphone
├── register.php                   # Inscription nouveau compte client (hash bcrypt/argon2)
├── logout.php                     # Destruction de session et redirection
│
├── admin_dashboard.php            # Tableau de bord admin : KPIs & gestion des réservations
├── admin_vehicule.php             # CRUD véhicules + upload photo BLOB
├── admin_drivers.php              # CRUD chauffeurs & statut disponibilité
└── admin_paiements.php            # Validation/refus des paiements + facture + mail client
```

---

## Explication détaillée des fichiers

### 1. Configuration & Sécurité (`config/`)
- **`config/db.php`** : établit la connexion PDO en `utf8mb4` vers `$dbname = 'LocaFiara'` avec `ATTR_ERRMODE => ERRMODE_EXCEPTION` et désactive l’émulation des requêtes préparées pour bloquer les injections SQL.
- **`config/mail.php`** : charge PHPMailer depuis `libs/` et expose la fonction `envoyerMailLocaFiara($destinataire, $nom, $sujet, $corpsHtml)` appelée dans `admin_paiements.php` dès qu’un paiement est validé.

### 2. Gabarits & Scripts Front (`includes/` & `assets/`)
- **`includes/header.php`** et **`includes/admin_header.php`** : appliquent le thème sombre **avant le premier rendu** pour éviter tout flash blanc, chargent `assets/css/tailwind.css` et `assets/js/lucide.min.js`, puis montent la barre de navigation responsive.
- **`includes/footer.php`** : déclenche `lucide.createIcons()` pour transformer chaque balise `<i data-lucide="...">` en `<svg>` local, et utilise un `MutationObserver` sur `data-theme` pour maintenir la classe `.dark` synchronisée avec `assets/js/theme.js`.

### 3. Parcours Client & Calcul des Tarifs
- Dans **`reservation.php`**, le JavaScript côté client calcule `jours = max(1, diffEnJours + 1)` (premier jour inclus), multiplie par `prix_par_jour`, ajoute `20 000 Ar × jours` si un chauffeur est sélectionné, et affiche le total + l’acompte 50 %.
- Dans **`telecharger_facture.php`**, la facture récupère toutes les jointures (`reservations`, `users`, `vehicles`, `drivers`, `payments`, `invoices`) et masque les boutons d’action grâce aux classes `print:hidden` lors de l’export PDF (`window.print()`).

---

## Base de données MySQL (`LocaFiara`)

La base `LocaFiara` (sensible à la casse sous Linux) contient les tables suivantes :
- **`users`** : `id, nom, prenom, email, telephone, password, role ('client' | 'admin')`
- **`categories`** : `id (1=Voiture, 2=Moto, 3=Camion), nom`
- **`vehicles`** : `id, category_id, immatriculation, marque, modele, prix_par_jour, statut, photo (LONGBLOB)`
- **`drivers`** : `id, nom, prenom, telephone, statut ('disponible' | 'en_mission')`
- **`reservations`** : `id, user_id, vehicle_id, driver_id, date_debut, date_fin, montant_total, statut_reservation, created_at`
- **`payments`** : `id, reservation_id, mode_paiement, type_paiement, reference_transaction, montant, statut_paiement, date_paiement`
- **`invoices`** : `id, reservation_id, numero_facture, montant_ttc, date_emission`
- **`reviews`** : `id, reservation_id, note, commentaire, date_avis`

---

## Installer ou copier le projet sur un autre PC

Suivez ces étapes pour déployer une copie exacte du site sur une nouvelle machine (**Kali Linux / Ubuntu / Debian** ou **Windows XAMPP**) :

### 1. Copier les fichiers du projet
Copiez l’intégralité du dossier `LocaF/` (y compris `libs/`, `assets/image/`, `config/mail.php`, etc.) vers le répertoire du serveur web :
- **Linux (Apache2 / symlink)** : `/var/www/html/LocaF` (ou liez `~/Bureau/LocaF` vers `/var/www/html/LocaF`).
- **Windows (XAMPP / Laragon)** : `C:\xampp\htdocs\LocaF\`.

### 2. Exporter puis importer la base de données
1. Sur le PC d’origine, exportez la base depuis **phpMyAdmin** (onglet *Exporter* -> format SQL -> `LocaFiara.sql`) ou via terminal :
   ```bash
   mysqldump -u root -p LocaFiara > LocaFiara.sql
   ```
2. Sur le nouveau PC, créez la base `LocaFiara` (interclassement `utf8mb4_general_ci`) et importez `LocaFiara.sql` :
   ```bash
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS LocaFiara CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p LocaFiara < LocaFiara.sql
   ```

### 3. Adapter les accès locaux
Ouvrez `config/db.php` et vérifiez :
```php
$host = 'localhost';
$dbname = 'LocaFiara';
$username = 'root';
$password = ''; // Mot de passe MySQL de la machine cible
```

### 4. Finaliser les polices et droits d’accès (Linux)
```bash
cd /chemin/vers/LocaF
bash install_local.sh
sudo systemctl start apache2 mysql
```
Ouvrez ensuite votre navigateur sur : **`http://localhost/LocaF/`**

---

## Compiler Tailwind CSS en local (v4)

Le fichier `assets/css/tailwind.css` fourni dans le projet est déjà prêt à l’emploi. Si vous ajoutez ou modifiez des classes Tailwind dans vos fichiers `.php`, recompilez-le avec votre binaire **Tailwind CSS v4** :

- **Surveillance automatique pendant le développement** :
  ```bash
  tailwindcss -i assets/css/input.css -o assets/css/tailwind.css --watch
  ```
- **Compilation unique minifiée pour la production** :
  ```bash
  tailwindcss -i assets/css/input.css -o assets/css/tailwind.css --minify
  ```

> **Note importante sur `input.css`** : la directive `@custom-variant dark (&:where(.dark, .dark *));` garantit que les classes `dark:...` suivent le bouton thème de l’utilisateur plutôt que uniquement les préférences système.

---

## Configuration des e-mails (PHPMailer)

Lorsqu’un administrateur valide un paiement dans `admin_paiements.php`, `envoyerMailLocaFiara()` est déclenchée :
1. Vérifiez que le dossier `libs/` contient bien les fichiers PHPMailer (`PHPMailer.php`, `SMTP.php`, `Exception.php`).
2. Dans `config/mail.php`, utilisez une adresse SMTP valide (par exemple un **mot de passe d’application Google** à 16 caractères si vous passez par Gmail SMTP sur le port `587` TLS).

---

## Dépannage rapide

- **Les styles ou le menu mobile ne changent pas après modification** : videz le cache du navigateur avec `Ctrl + Shift + R` et vérifiez que `tailwindcss -i assets/css/input.css -o assets/css/tailwind.css --minify` a bien été exécuté.
- **Erreur `SQLSTATE[HY000]` ou base introuvable** : vérifiez que le service MySQL est démarré (`sudo systemctl status mysql`) et que le nom de la base est exactement `LocaFiara` dans `config/db.php`.
- **Icônes invisibles** : vérifiez la présence de `assets/js/lucide.min.js` et que `includes/footer.php` est bien inclus en bas de page.

---

© 2026 **LocaFiara Madagascar** — Antsirabe 110.
