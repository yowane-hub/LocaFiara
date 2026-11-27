<?php
/**
 * Fichier : includes/admin_header.php
 * Rôle : En-tête de navigation exclusif à l'espace administrateur
 */

// Demarre la session php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// contrôle d'accès: redirige vers la page de connexion si l'user n'est pas connecté ou n'est pas admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administration - LocaFiara</title>

  <!-- Applique le mode sombre -->
  <script>
    if (localStorage.getItem('locafiara_theme') === 'dark') {
      document.documentElement.classList.add('dark');
      document.documentElement.setAttribute('data-theme', 'dark');
    }
  </script>
  <!-- Chargement de tailwind via CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['"DM Sans"', 'sans-serif'],
            display: ['"Plus Jakarta Sans"', 'sans-serif'],
          }
        }
      }
    };
  </script>

  <!-- polices google fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

  <!-- bibliotheque d'iconeslucide -->
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-[#EAEDED] text-[#0F1111] dark:bg-[#0B0F14] dark:text-slate-100 min-h-screen flex flex-col font-sans antialiased">

<header class="bg-[#131921] text-white sticky top-0 z-40 shadow-sm">
  <!-- Barre principale -->
  <div class="max-w-[1440px] mx-auto px-3 sm:px-4 py-2.5 flex items-center justify-between gap-2 sm:gap-4">
    <div class="flex items-center gap-3 sm:gap-4 shrink-0 min-w-0">
      <a href="admin_dashboard.php" class="flex items-center gap-2 font-display text-lg sm:text-xl font-extrabold tracking-tight text-white whitespace-nowrap">
        <span class="bg-[#FF9900] text-[#131921] p-1.5 rounded-md shrink-0">
          <i data-lucide="shield-check" class="w-4 h-4 sm:w-5 sm:h-5"></i>
        </span>
        <span>Loca<span class="text-[#FF9900]">Fiara</span></span>
        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider bg-[#232F3E] text-[#FF9900] border border-[#FF9900]/40 px-1.5 sm:px-2 py-0.5 rounded">
          Admin
        </span>
      </a>
      <div class="hidden xl:flex items-center gap-1.5 text-xs text-slate-300 border-l border-white/15 pl-4">
        <i data-lucide="map-pin" class="w-4 h-4 text-[#FF9900]"></i>
        <div class="leading-tight">
          <span class="block text-[11px] text-slate-400">Console de gestion</span>
          <span class="font-semibold text-white">Antsirabe · MG</span>
        </div>
      </div>
    </div>

    <div class="flex items-center gap-1.5 sm:gap-3 shrink-0 text-sm">
      <span class="hidden lg:inline-flex items-center gap-1.5 text-xs text-slate-300 bg-white/5 border border-white/10 px-3 py-1.5 rounded-md whitespace-nowrap">
        <i data-lucide="user-check" class="w-3.5 h-3.5 text-[#FF9900]"></i>
        <span>Admin : <strong class="text-white"><?= htmlspecialchars($_SESSION['user_prenom'] ?? 'Administrateur'); ?></strong></span>
      </span>

      <button id="theme-toggle" type="button" title="Changer de thème" class="p-2 rounded-md hover:bg-white/10 transition-colors cursor-pointer">
        <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
        <i data-lucide="sun" class="w-4 h-4 hidden dark:block text-[#FF9900]"></i>
      </button>

      <a href="index.php" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-md bg-[#232F3E] hover:bg-[#37475A] border border-white/10 text-white whitespace-nowrap transition-colors">
        <span>Voir le site</span>
        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
      </a>

      <a href="logout.php" title="Déconnexion" class="inline-flex items-center gap-1.5 text-xs px-2.5 sm:px-3 py-1.5 rounded-md bg-red-600 hover:bg-red-700 text-white font-bold whitespace-nowrap transition-colors">
        <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
        <span class="hidden sm:inline">Déconnexion</span>
      </a>

      <button type="button" id="menu-toggle" class="md:hidden p-2 rounded-md hover:bg-white/10" aria-label="Ouvrir le menu" aria-controls="main-nav" aria-expanded="false">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
    </div>
  </div>

  <!-- Barre secondaire de navigation admin -->
  <nav id="main-nav" class="hidden md:block [&.open]:block bg-[#232F3E] border-t border-white/10">
    <div class="max-w-[1440px] mx-auto px-3 sm:px-4 flex flex-col md:flex-row md:items-center gap-1 md:gap-2 py-2.5 md:py-0 text-sm font-medium text-slate-200 md:overflow-x-auto">
      <a href="admin_dashboard.php" class="inline-flex items-center gap-2 px-3 py-2 md:py-2.5 rounded-md md:rounded-none whitespace-nowrap shrink-0 transition-colors md:border-b-2 <?= $current === 'admin_dashboard.php' ? 'md:border-[#FF9900] text-[#FF9900] font-bold bg-white/10 md:bg-white/5' : 'md:border-transparent hover:text-white hover:bg-white/5' ?>">
        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
        <span>Tableau de bord</span>
      </a>
      <a href="admin_vehicule.php" class="inline-flex items-center gap-2 px-3 py-2 md:py-2.5 rounded-md md:rounded-none whitespace-nowrap shrink-0 transition-colors md:border-b-2 <?= $current === 'admin_vehicule.php' ? 'md:border-[#FF9900] text-[#FF9900] font-bold bg-white/10 md:bg-white/5' : 'md:border-transparent hover:text-white hover:bg-white/5' ?>">
        <i data-lucide="car" class="w-4 h-4"></i>
        <span>Gérer les Véhicules</span>
      </a>
      <a href="admin_drivers.php" class="inline-flex items-center gap-2 px-3 py-2 md:py-2.5 rounded-md md:rounded-none whitespace-nowrap shrink-0 transition-colors md:border-b-2 <?= $current === 'admin_drivers.php' ? 'md:border-[#FF9900] text-[#FF9900] font-bold bg-white/10 md:bg-white/5' : 'md:border-transparent hover:text-white hover:bg-white/5' ?>">
        <i data-lucide="user-check" class="w-4 h-4"></i>
        <span>Chauffeurs</span>
      </a>
      <a href="admin_paiements.php" class="inline-flex items-center gap-2 px-3 py-2 md:py-2.5 rounded-md md:rounded-none whitespace-nowrap shrink-0 transition-colors md:border-b-2 <?= $current === 'admin_paiements.php' ? 'md:border-[#FF9900] text-[#FF9900] font-bold bg-white/10 md:bg-white/5' : 'md:border-transparent hover:text-white hover:bg-white/5' ?>">
        <i data-lucide="credit-card" class="w-4 h-4"></i>
        <span>Paiements</span>
      </a>
      <a href="index.php" target="_blank" class="sm:hidden inline-flex items-center gap-2 px-3 py-2 rounded-md text-slate-300 hover:text-white hover:bg-white/5 whitespace-nowrap shrink-0 border-t border-white/10 mt-1 pt-2.5">
        <i data-lucide="external-link" class="w-4 h-4 text-[#FF9900]"></i>
        <span>Voir le site client</span>
      </a>
    </div>
  </nav>

  <script src="assets/js/theme.js"></script>
  <script src="assets/js/menu.js"></script>
</header>