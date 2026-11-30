<?php
/**
 * Fichier : includes/footer.php
 * Rôle : Pied de page global du site
 */
?>
<footer class="mt-auto bg-[#232F3E] text-slate-300 print:hidden">
  <button type="button" onclick="window.scrollTo({top:0,behavior:'smooth'})" class="w-full bg-[#37475A] hover:bg-[#485769] text-white text-xs font-medium py-3 transition-colors">
    Retour en haut de la page
  </button>

  <div class="max-w-[1200px] mx-auto px-4 py-10 grid grid-cols-1 sm:grid-cols-3 gap-8 text-sm">
    <div>
      <h3 class="font-display font-bold text-white mb-2">LocaFiara Madagascar</h3>
      <p class="text-xs leading-relaxed text-slate-400">
        Service de location de véhicules basé à Antsirabe. Citadines, SUV 4x4, motos et camions avec ou sans chauffeur.
      </p>
    </div>
    <div>
      <h3 class="font-display font-bold text-white mb-2">Liens rapides</h3>
      <ul class="space-y-1.5 text-xs">
        <li><a href="index.php" class="hover:text-white hover:underline">Accueil</a></li>
        <li><a href="vehicules.php" class="hover:text-white hover:underline">Nos Véhicules</a></li>
        <li><a href="mes_reservations.php" class="hover:text-white hover:underline">Mes Réservations</a></li>
      </ul>
    </div>
    <div>
      <h3 class="font-display font-bold text-white mb-2">Paiements acceptés</h3>
      <p class="text-xs text-slate-400">MVola · Orange Money · Airtel Money · Espèces (acompte 50 %)</p>
    </div>
  </div>

  <div class="bg-[#131921] border-t border-white/10 py-4 text-center text-xs text-slate-400">
    &copy; <?= date('Y'); ?> <strong>LocaFiara</strong> - Tous droits réservés. Service de location de véhicules à Madagascar.
  </div>
</footer>

<script>
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }
  // Synchronise votre assets/js/theme.js (data-theme="dark" + localStorage locafiara_theme) avec Tailwind (.dark)
  (function() {
    const root = document.documentElement;
    const syncTailwindDark = () => {
      const theme = root.getAttribute('data-theme') || localStorage.getItem('locafiara_theme') || 'light';
      root.classList.toggle('dark', theme === 'dark');
    };
    syncTailwindDark();
    new MutationObserver(syncTailwindDark).observe(root, { attributes: true, attributeFilter: ['data-theme'] });
  })();
</script>
</body>
</html>