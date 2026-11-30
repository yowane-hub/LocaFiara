<div align="center">

# 🚗 LocaFiara — Location de Véhicules à Madagascar

**Plateforme complète de réservation automobile (Voitures, Motos, Camions) · Antsirabe 110 & tout Madagascar**

<p>
  <img src="https://img.shields.io/badge/PHP-8%2B_PDO-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8+ PDO" />
  <img src="https://img.shields.io/badge/MySQL-LocaFiara-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL LocaFiara" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-v4_Local-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4 Local" />
  <img src="https://img.shields.io/badge/Ic%C3%B4nes-Lucide_Hors_Ligne-FF9900?style=for-the-badge" alt="Lucide Hors Ligne" />
  <img src="https://img.shields.io/badge/Responsive-Mobile_%26_Desktop-067D62?style=for-the-badge" alt="Responsive" />
</p>

<p>
  <a href="#-aper%C3%A7u--fonctionnalit%C3%A9s">✨ Fonctionnalités</a> •
  <a href="#-architecture--stack-technique">🧱 Architecture</a> •
  <a href="#-structure-du-projet">📁 Structure</a> •
  <a href="#-copier--installer-sur-un-autre-pc">🚀 Installation</a> •
  <a href="#-tailwind-css-en-local-v4">🎨 Tailwind Local</a> •
  <a href="#-d%C3%A9pannage-rapide">🛠️ Dépannage</a>
</p>

</div>

---

> [!TIP]
> **100 % autonome en local :** Tailwind CSS v4 (`assets/css/tailwind.css`), les icônes SVG Lucide (`assets/js/lucide.min.js`) et les polices (`assets/fonts/`) sont embarqués localement. Le site fonctionne sur `http://localhost/LocaF/` **sans aucune dépendance CDN externe**.

---

## ✨ Aperçu & Fonctionnalités

<table>
  <tr>
    <td width="50%" valign="top">
      <h3>🛒 Espace Client</h3>
      <ul>
        <li>🔎 <strong>Catalogue & Filtres</strong> : recherche instantanée et filtrage par catégorie (<code>1 = Voiture</code>, <code>2 = Moto</code>, <code>3 = Camion</code>) avec photos <code>LONGBLOB</code>.</li>
        <li>🧮 <strong>Calculateur en direct</strong> : décompte automatique des jours (<em>1er jour inclus</em>) + option chauffeur à <strong>20 000 Ar/jour</strong>.</li>
        <li>📱 <strong>Mobile Money</strong> : règlement <strong>100 %</strong> ou <strong>acompte 50 %</strong> via MVola, Orange Money ou Airtel Money.</li>
        <li>🧾 <strong>Facture PDF officielle</strong> : génération <code>FACT-AAAA-XXXX</code> prête pour impression ou export PDF.</li>
        <li>⭐ <strong>Avis & Suivi</strong> : historique des réservations, annulation et notation client sur 5 étoiles.</li>
        <li>🔐 <strong>Compte sécurisé</strong> : inscription hachée, connexion par prénom et récupération par téléphone.</li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <h3>🛡️ Espace Administrateur</h3>
      <ul>
        <li>📊 <strong>Tableau de bord KPI</strong> : réservations actives, chiffre d’affaires validé et paiements en attente.</li>
        <li>🚗 <strong>Gestion de la flotte</strong> : ajout de véhicules avec upload d’image <code>LONGBLOB</code>, bascule de disponibilité et suppression.</li>
        <li>🧑‍✈️ <strong>Gestion des chauffeurs</strong> : ajout, modification de statut (<code>disponible</code> / <code>en_mission</code>) et suppression.</li>
        <li>💳 <strong>Validation des paiements</strong> : contrôle des références SMS avec validation ou refus en un clic.</li>
        <li>📧 <strong>E-mail automatique</strong> : confirmation envoyée au client via <strong>PHPMailer</strong> dès validation d’un paiement.</li>
        <li>🌗 <strong>Design & Dark Mode</strong> : interface responsive (cartes mobiles + tableaux) et thème clair/sombre persistant.</li>
      </ul>
    </td>
  </tr>
</table>

---

## 🧱 Architecture & Stack technique

| Couche | Outil / Technologie | Rôle dans le projet |
| :--- | :--- | :--- |
| 🌐 **Serveur Web** | **Apache 2** *(Kali / LAMP / XAMPP)* | Exécution locale des scripts PHP sur `http://localhost/LocaF/` |
| ⚙️ **Backend** | **PHP 8+ (PDO)** | Sessions, sécurité, requêtes préparées SQL |
| 🗄️ **Base de données** | **MySQL / MariaDB** (`LocaFiara`) | Stockage relationnel + photos véhicules en `LONGBLOB` |
| 🎨 **Design System** | **Tailwind CSS v4.3** *(compilé local)* | Classes utilitaires, responsive mobile-first & dark mode `.dark` |
| 🧩 **Icônes & Polices** | **Lucide JS local + WOFF2** | Icônes SVG et typographies `DM Sans` & `Plus Jakarta Sans` hors ligne |
| ✉️ **Notifications** | **PHPMailer** (`libs/`) | Envoi SMTP des reçus et confirmations de réservation |

---

## 📁 Structure du projet

```text
📦 LocaF/
├── 📄 README.md                       # Documentation complète du projet
├── ⚡ install_local.sh                # Télécharge les polices locales + recompile Tailwind CSS v4
│
├── ⚙️ config/
│   ├── db.php                         # Connexion PDO MySQL (base LocaFiara)
│   └── mail.php                       # Fonction envoyerMailLocaFiara() via PHPMailer SMTP
│
├── 🧩 includes/
│   ├── header.php                     # En-tête client (2 barres Amazon, recherche, thème, menu mobile)
│   ├── admin_header.php               # En-tête admin (vérification rôle admin + onglets de gestion)
│   └── footer.php                     # Pied de page global, init Lucide & sync MutationObserver .dark
│
├── 🎨 assets/
│   ├── css/
│   │   ├── input.css                  # Source Tailwind v4 (@import, @custom-variant dark, @source, @theme)
│   │   └── tailwind.css               # CSS compilé et minifié (prêt hors ligne)
│   ├── fonts/
│   │   ├── dm-sans.woff2              # Police corps de texte (installée via install_local.sh)
│   │   └── plus-jakarta-sans.woff2    # Police titres (installée via install_local.sh)
│   ├── image/
│   │   └── IMG_5855.WEBP              # Image panoramique du Hero d'accueil
│   └── js/
│       ├── lucide.min.js              # Moteur local d'icônes SVG Lucide (zéro CDN)
│       ├── theme.js                   # Bascule clair/sombre persistante (localStorage)
│       ├── menu.js                    # Ouverture/fermeture du menu burger (#main-nav.open)
│       └── login.js                   # Affichage/masquage du mot de passe (#togglePassword)
│
├── 📬 libs/                           # Noyau PHPMailer (PHPMailer.php, SMTP.php, Exception.php)
│
├── 🏠 index.php                       # Accueil (Hero + 4 cartes catégories + flotte disponible)
├── 🚘 vehicules.php                   # Catalogue complet avec filtres, recherche & tri
├── 📅 reservation.php                 # Fiche véhicule & calculateur de tarif en direct
├── 📝 traitement_reservation.php      # Enregistrement sécurisé d'une réservation
├── 📋 mes_reservations.php            # Suivi client, paiement, avis & facture PDF
├── ❌ annuler_reservation.php         # Annulation d'une réservation en attente
├── 💳 payer.php                       # Formulaire Mobile Money (MVola / Orange / Airtel)
├── ✅ traitement_paiement.php         # Soumission de référence transaction SMS
├── 🧾 telecharger_facture.php         # Facture officielle HTML & impression PDF
├── ⭐ traitement_avis.php             # Publication des avis clients vérifiés
│
├── 🔐 login.php                       # Connexion + récupération de mot de passe par téléphone
├── 🆕 register.php                    # Création de compte client sécurisée
├── 🚪 logout.php                      # Fermeture de session
│
└── 🛠️ Administration
    ├── admin_dashboard.php            # KPIs globaux & gestion des statuts de réservation
    ├── admin_vehicule.php             # Ajout/suppression véhicules & upload BLOB
    ├── admin_drivers.php              # Gestion des chauffeurs & disponibilités
    └── admin_paiements.php            # Validation paiements + facture + envoi e-mail
```

---

## 🔍 Explication détaillée du code

### 1. 🔐 Connexion Base de Données & Sécurité (`config/db.php`)
- Utilise **PDO** avec `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` et `PDO::ATTR_EMULATE_PREPARES => false`.
- Toutes les requêtes dynamiques utilisent des **requêtes préparées** (`prepare()` / `execute()`) et toutes les sorties HTML passent par `htmlspecialchars()` pour bloquer les failles SQLi et XSS.

### 2. 🌗 Thème Sombre & Icônes Hors Ligne (`includes/`)
- **Anti-flash au chargement** : un script inline dans `header.php` et `admin_header.php` lit `localStorage.getItem('locafiara_theme')` avant le rendu du `<body>`.
- **Synchronisation automatique** : `includes/footer.php` observe l’attribut `data-theme` (géré par `assets/js/theme.js`) via `MutationObserver` et bascule la classe Tailwind `.dark`.
- **Icônes locales** : `assets/js/lucide.min.js` expose `window.lucide.createIcons()` et remplace chaque `<i data-lucide="...">` par son `<svg>` vectoriel sans accès Internet.

### 3. 🧮 Calculateur de Réservation & Facturation
- **`reservation.php`** calcule automatiquement la durée (`1er jour inclus`), ajoute l’option chauffeur (`20 000 Ar/jour`) et affiche en direct le total TTC ainsi que l’acompte de 50 %.
- **`telecharger_facture.php`** assemble les tables `reservations`, `users`, `vehicles`, `drivers`, `payments` et `invoices`, et masque l’interface grâce aux utilitaires `print:hidden` lors de l’impression PDF.

---

## 🗄️ Base de données MySQL (`LocaFiara`)

> [!IMPORTANT]
> Sous **Linux**, MySQL est sensible à la casse : la base doit se nommer exactement **`LocaFiara`** (avec un `L` et un `F` majuscules), comme configuré dans `config/db.php`.

<details>
<summary><strong>📋 Voir la structure des 8 tables MySQL</strong></summary>

| Table | Colonnes principales | Rôle |
| :--- | :--- | :--- |
| `users` | `id, nom, prenom, email, telephone, password, role` | Comptes clients et administrateurs |
| `categories` | `id, nom` | `1 = Voiture`, `2 = Moto`, `3 = Camion` |
| `vehicles` | `id, category_id, immatriculation, marque, modele, prix_par_jour, statut, photo` | Flotte & photos en `LONGBLOB` |
| `drivers` | `id, nom, prenom, telephone, statut` | Chauffeurs disponibles ou en mission |
| `reservations` | `id, user_id, vehicle_id, driver_id, date_debut, date_fin, montant_total, statut_reservation` | Dossiers de location |
| `payments` | `id, reservation_id, mode_paiement, type_paiement, reference_transaction, montant, statut_paiement` | Transactions Mobile Money |
| `invoices` | `id, reservation_id, numero_facture, montant_ttc, date_emission` | Factures officielles générées |
| `reviews` | `id, reservation_id, note, commentaire, date_avis` | Avis vérifiés après location |

</details>

---

## 🚀 Copier & installer sur un autre PC

Suivez ces **4 étapes** pour dupliquer et exécuter le site sur n’importe quel ordinateur (**Kali Linux / Ubuntu / Windows XAMPP**) :

### Étape 1 — Copier le dossier `LocaF/`
Copiez l’ensemble du répertoire `LocaF/` (y compris `libs/`, `assets/image/` et `config/mail.php`) :
- **Linux (Apache2)** : placez-le dans `/var/www/html/LocaF` *(ou créez un lien symbolique depuis `~/Bureau/LocaF`)*.
- **Windows (XAMPP)** : placez-le dans `C:\xampp\htdocs\LocaF\`.

### Étape 2 — Exporter puis importer la base `LocaFiara`
```bash
# 1. Sur le PC source : exporter la base
mysqldump -u root -p LocaFiara > LocaFiara.sql

# 2. Sur le nouveau PC : créer puis importer la base
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS LocaFiara CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p LocaFiara < LocaFiara.sql
```

### Étape 3 — Configurer `config/db.php`
```php
$host = 'localhost';
$dbname = 'LocaFiara';
$username = 'root';
$password = ''; // Renseignez le mot de passe MySQL du poste cible si défini
```

### Étape 4 — Polices locales, Tailwind & Services
```bash
cd /chemin/vers/LocaF
bash install_local.sh
sudo systemctl start apache2 mysql
```
👉 Ouvrez ensuite : **`http://localhost/LocaF/`**

---

## 🎨 Tailwind CSS en local (v4)

Le CSS compilé (`assets/css/tailwind.css`) est déjà prêt. Si vous modifiez ou ajoutez des classes Tailwind dans vos fichiers `.php`, recompilez avec votre CLI **Tailwind CSS v4** :

```bash
# 👀 Mode surveillance automatique pendant vos modifications
tailwindcss -i assets/css/input.css -o assets/css/tailwind.css --watch

# 📦 Compilation unique minifiée pour la mise en production
tailwindcss -i assets/css/input.css -o assets/css/tailwind.css --minify
```

> [!NOTE]
> `assets/css/input.css` inclut `@custom-variant dark (&:where(.dark, .dark *));` afin que le mode sombre réponde au bouton thème du site et non uniquement au thème de l’OS.

---

## 📧 Configuration des e-mails (PHPMailer)

Lors de la validation d’un paiement dans `admin_paiements.php`, `envoyerMailLocaFiara()` envoie automatiquement un e-mail de confirmation au client :
1. Vérifiez la présence des fichiers PHPMailer dans `libs/`.
2. Dans `config/mail.php`, configurez votre hôte SMTP (port `587` TLS) et un **mot de passe d’application** (16 caractères si vous utilisez Gmail).

---

## 🛠️ Dépannage rapide

<details>
<summary><strong>❓ Cliquez ici en cas de problème courant</strong></summary>

| Symptôme | Cause fréquente | Solution |
| :--- | :--- | :--- |
| 🎨 **Styles non mis à jour** | Cache navigateur ou CSS non recompilé | Faites `Ctrl + Shift + R` et lancez `tailwindcss -i assets/css/input.css -o assets/css/tailwind.css --minify` |
| 🛢️ **Erreur `SQLSTATE[HY000]`** | Service MySQL arrêté ou casse incorrecte | Lancez `sudo systemctl start mysql` et vérifiez `LocaFiara` dans `config/db.php` |
| 🧩 **Icônes invisibles** | Script local manquant | Vérifiez la présence de `assets/js/lucide.min.js` et l’inclusion de `includes/footer.php` |
| ✉️ **E-mail non envoyé** | Identifiants SMTP invalides | Vérifiez le mot de passe d’application et le port `587` dans `config/mail.php` |

</details>

---

<div align="center">

**© 2026 LocaFiara Madagascar** · Antsirabe 110 · Fait avec ❤️ en PHP, MySQL & Tailwind CSS v4 Local

</div>
