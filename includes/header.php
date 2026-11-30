<?php
/**
 * Fichier : includes/header.php
 * Rôle : En-tête global du site avec barre de navigation style Amazon (Tailwind CSS)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentPage = basename($_SERVER['PHP_SELF']);
$searchQuery = htmlspecialchars($_GET['q'] ?? '');
$selectedCat = isset($_GET['cat']) ? intval($_GET['cat']) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LocaFiara - Location de véhicules à Madagascar</title>

  <!-- Synchronisation immédiate du thème avant affichage -->
  <script>
    if (localStorage.getItem('locafiara_theme') === 'dark') {
      document.documentElement.classList.add('dark');
      document.documentElement.setAttribute('data-theme', 'dark');
    }
  </script>

  <!-- Tailwind CSS v4 compilé localement + Polices locales -->
  <link rel="stylesheet" href="assets/css/tailwind.css">
  <!-- Icônes Lucide locales (hors ligne) -->
  <script src="assets/js/lucide.min.js"></script>
</head>
<body class="bg-[#EAEDED] text-[#0F1111] dark:bg-[#0B0F14] dark:text-slate-100 min-h-screen flex flex-col font-sans antialiased">

<header class="bg-[#131921] text-white sticky top-0 z-40 shadow-sm">
  <div class="max-w-[1440px] mx-auto px-3 sm:px-4 py-2.5 flex items-center justify-between gap-2 sm:gap-4 lg:gap-8">
    <!-- Logo + Localisation -->
    <div class="flex items-center gap-3 sm:gap-4 shrink-0 min-w-0">
      <a href="index.php" class="flex items-center gap-2 font-display text-lg sm:text-xl font-extrabold tracking-tight text-white whitespace-nowrap">
        <span class="bg-[#FF9900] text-[#131921] p-1.5 rounded-md shrink-0">
          <i data-lucide="car" class="w-4 h-4 sm:w-5 sm:h-5"></i>
        </span>
        <span>Loca<span class="text-[#FF9900]">Fiara</span></span>
      </a>
      <div class="hidden xl:flex items-center gap-1.5 text-xs text-slate-300 px-2 py-1">
        <i data-lucide="map-pin" class="w-4 h-4 text-[#FF9900]"></i>
        <div class="leading-tight">
          <span class="block text-[11px] text-slate-400">Agence principale</span>
          <span class="font-semibold text-white">Antsirabe · MG</span>
        </div>
      </div>
    </div>

    <!-- Barre de recherche desktop vers vehicules.php -->
    <form action="vehicules.php" method="GET" class="hidden md:flex flex-1 max-w-2xl items-stretch rounded-md overflow-hidden bg-white focus-within:ring-2 focus-within:ring-[#FF9900]">
      <select name="cat" class="bg-[#F3F3F3] text-[#0F1111] text-xs font-medium px-3 border-r border-slate-300 focus:outline-none">
        <option value="0">Toutes catégories</option>
        <option value="1" <?= $selectedCat === 1 ? 'selected' : '' ?>>Voiture</option>
        <option value="2" <?= $selectedCat === 2 ? 'selected' : '' ?>>Moto</option>
        <option value="3" <?= $selectedCat === 3 ? 'selected' : '' ?>>Camion</option>
      </select>
      <input type="text" name="q" value="<?= $searchQuery ?>" placeholder="Rechercher un véhicule..." class="flex-1 px-3.5 py-2 text-sm text-[#0F1111] focus:outline-none">
      <button type="submit" aria-label="Rechercher" class="bg-[#FEBD69] hover:bg-[#F3A847] text-[#131921] px-4 flex items-center justify-center transition-colors">
        <i data-lucide="search" class="w-5 h-5"></i>
      </button>
    </form>

    <!-- Actions & Menu Mobile (conservation exacte des IDs) -->
    <div class="flex items-center gap-1.5 sm:gap-3 shrink-0 text-sm">
      <button id="theme-toggle" type="button" title="Changer de thème" class="p-2 rounded-md hover:bg-white/10 transition-colors">
        <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
        <i data-lucide="sun" class="w-4 h-4 hidden dark:block text-[#FF9900]"></i>
      </button>

      <?php if (isset($_SESSION['user_id'])): ?>
        <a href="mes_reservations.php" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded hover:bg-white/10 whitespace-nowrap">
          <i data-lucide="clipboard-list" class="w-4 h-4 text-[#FF9900]"></i>
          <span>Mes Réservations</span>
        </a>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
          <a href="admin_dashboard.php" class="hidden sm:inline-flex px-3 py-1.5 rounded bg-[#FF9900] text-[#131921] text-xs font-bold whitespace-nowrap">
            Espace Admin
          </a>
        <?php else: ?>
          <span class="hidden lg:inline text-xs text-slate-300 whitespace-nowrap">
            Bonjour, <strong class="text-white"><?= htmlspecialchars($_SESSION['user_prenom'] ?? 'Utilisateur'); ?></strong>
          </span>
        <?php endif; ?>

        <a href="logout.php" class="inline-flex items-center gap-1 px-2.5 sm:px-3 py-1.5 rounded bg-red-600 hover:bg-red-700 text-white text-xs font-bold whitespace-nowrap transition-colors" title="Déconnexion">
          <i data-lucide="log-out" class="w-3.5 h-3.5 sm:hidden"></i>
          <span class="hidden sm:inline">Déconnexion</span>
        </a>
      <?php else: ?>
        <a href="login.php" class="px-2 sm:px-3 py-1.5 rounded hover:bg-white/10 text-xs sm:text-sm font-medium whitespace-nowrap">Connexion</a>
        <a href="register.php" class="bg-[#FF9900] hover:bg-[#e68a00] text-[#131921] font-bold px-2.5 sm:px-4 py-1.5 sm:py-2 rounded-md text-xs sm:text-sm whitespace-nowrap transition-colors">
          Inscription
        </a>
      <?php endif; ?>

      <button type="button" id="menu-toggle" class="md:hidden p-2 rounded-md hover:bg-white/10" aria-label="Ouvrir le menu" aria-controls="main-nav" aria-expanded="false">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
    </div>
  </div>

  <!-- Barre de recherche mobile (< md) -->
  <div class="md:hidden px-3 sm:px-4 pb-2.5">
    <form action="vehicules.php" method="GET" class="flex items-stretch rounded-md overflow-hidden bg-white focus-within:ring-2 focus-within:ring-[#FF9900]">
      <input type="text" name="q" value="<?= $searchQuery ?>" placeholder="Rechercher un véhicule..." class="flex-1 min-w-0 px-3 py-2 text-sm text-[#0F1111] focus:outline-none">
      <button type="submit" aria-label="Rechercher" class="bg-[#FEBD69] hover:bg-[#F3A847] text-[#131921] px-3.5 flex items-center justify-center shrink-0">
        <i data-lucide="search" class="w-4 h-4"></i>
      </button>
    </form>
  </div>

  <!-- Barre secondaire (compatible assets/js/menu.js .open) -->
  <nav id="main-nav" class="hidden md:block [&.open]:block bg-[#232F3E] border-t border-white/10">
    <div class="max-w-[1440px] mx-auto px-3 sm:px-4 py-2.5 md:py-2 flex flex-col md:flex-row md:items-center gap-1 md:gap-6 md:overflow-x-auto text-sm font-medium text-slate-200">
      <a href="index.php" class="py-1.5 md:py-0 px-2 md:px-0 rounded md:rounded-none hover:bg-white/5 md:hover:bg-transparent hover:text-white whitespace-nowrap shrink-0 <?= $currentPage === 'index.php' ? 'text-[#FF9900] font-semibold' : '' ?>">Accueil</a>
      <a href="vehicules.php" class="py-1.5 md:py-0 px-2 md:px-0 rounded md:rounded-none hover:bg-white/5 md:hover:bg-transparent hover:text-white whitespace-nowrap shrink-0 <?= $currentPage === 'vehicules.php' && $selectedCat === 0 ? 'text-[#FF9900] font-semibold' : '' ?>">Nos Véhicules</a>
      <a href="vehicules.php?cat=1" class="py-1.5 md:py-0 px-2 md:px-0 rounded md:rounded-none hover:bg-white/5 md:hover:bg-transparent hover:text-white whitespace-nowrap shrink-0 <?= $selectedCat === 1 ? 'text-[#FF9900] font-semibold' : '' ?>">Voitures</a>
      <a href="vehicules.php?cat=2" class="py-1.5 md:py-0 px-2 md:px-0 rounded md:rounded-none hover:bg-white/5 md:hover:bg-transparent hover:text-white whitespace-nowrap shrink-0 <?= $selectedCat === 2 ? 'text-[#FF9900] font-semibold' : '' ?>">Motos</a>
      <a href="vehicules.php?cat=3" class="py-1.5 md:py-0 px-2 md:px-0 rounded md:rounded-none hover:bg-white/5 md:hover:bg-transparent hover:text-white whitespace-nowrap shrink-0 <?= $selectedCat === 3 ? 'text-[#FF9900] font-semibold' : '' ?>">Camions</a>
      <?php if (isset($_SESSION['user_id'])): ?>
        <a href="mes_reservations.php" class="sm:hidden py-1.5 px-2 rounded hover:bg-white/5 hover:text-white whitespace-nowrap shrink-0">Mes Réservations</a>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
          <a href="admin_dashboard.php" class="sm:hidden py-1.5 px-2 rounded bg-[#FF9900]/15 text-[#FF9900] font-semibold whitespace-nowrap shrink-0">Espace Admin</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </nav>

  <script src="assets/js/theme.js"></script>
  <script src="assets/js/menu.js"></script>
</header>