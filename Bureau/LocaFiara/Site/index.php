<?php
/**
 * Fichier : index.php
 * Rôle : Page d'accueil complète style Amazon connectée à votre base MySQL LocaFiara
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/header.php';

$vehicules = [];
$catImages = [];

try {
    $stmt = $pdo->query("
        SELECT v.*, c.nom AS categorie_nom,
               COALESCE((
                   SELECT ROUND(AVG(rv.note), 1)
                   FROM reviews rv
                   JOIN reservations r ON rv.reservation_id = r.id
                   WHERE r.vehicle_id = v.id
               ), 4.8) AS avg_note,
               (
                   SELECT COUNT(*)
                   FROM reviews rv
                   JOIN reservations r ON rv.reservation_id = r.id
                   WHERE r.vehicle_id = v.id
               ) AS nb_avis
        FROM vehicles v
        LEFT JOIN categories c ON v.category_id = c.id
        WHERE v.statut = 'disponible'
        ORDER BY v.id DESC
    ");
    $vehicules = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($vehicules as $v) {
        $cid = (int)$v['category_id'];
        if (!isset($catImages[$cid])) {
            if (!empty($v['image'])) {
                $catImages[$cid] = 'data:image/jpeg;base64,' . base64_encode($v['image']);
            } elseif (!empty($v['image_path'])) {
                $catImages[$cid] = htmlspecialchars($v['image_path']);
            }
        }
    }
} catch (Throwable $e) {
    $vehicules = [];
}

$fallbackHero = 'assets/image/IMG_5855.WEBP';
$carteCategories = [
    [
        'href' => 'vehicules.php?cat=1',
        'title' => 'Voitures',
        'subtitle' => 'Citadines, berlines et SUV pour tous vos trajets à Madagascar',
        'icon' => 'car',
        'img' => $catImages[1] ?? $fallbackHero,
    ],
    [
        'href' => 'vehicules.php?cat=2',
        'title' => 'Motos',
        'subtitle' => 'Deux-roues rapides et économiques pour Antsirabe et environs',
        'icon' => 'bike',
        'img' => $catImages[2] ?? $fallbackHero,
    ],
    [
        'href' => 'vehicules.php?cat=3',
        'title' => 'Camions',
        'subtitle' => 'Véhicules utilitaires pour transport de matériel et déménagements',
        'icon' => 'truck',
        'img' => $catImages[3] ?? $fallbackHero,
    ],
    [
        'href' => 'vehicules.php',
        'title' => 'Toute la flotte',
        'subtitle' => 'Comparez tous les véhicules disponibles avec ou sans chauffeur',
        'icon' => 'compass',
        'img' => $fallbackHero,
    ],
];
?>

<main class="flex-1 pb-12">
  <!-- Storefront Hero Section Panoramique -->
  <section class="relative bg-[#131921] text-white overflow-hidden">
    <div class="max-w-[1440px] mx-auto relative min-h-[380px] sm:min-h-[460px] lg:min-h-[500px] flex items-center">
      <!-- Image de fond positionnée à droite avec fondu progressif -->
      <div class="absolute inset-0 flex justify-end pointer-events-none">
        <img
          src="assets/image/IMG_5855.WEBP"
          alt="Flotte LocaFiara à Antsirabe, Madagascar"
          class="w-full lg:w-[62%] h-full object-cover object-center opacity-45 sm:opacity-75 lg:opacity-95"
        >
        <div class="absolute inset-0 bg-gradient-to-r from-[#131921] via-[#131921]/85 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-[#131921] to-transparent"></div>
      </div>

      <!-- Contenu Hero Gauche -->
      <div class="relative z-10 px-4 sm:px-10 lg:px-12 py-10 sm:py-12 max-w-2xl pb-16 sm:pb-20">
        <p class="text-xs sm:text-sm font-semibold text-[#FF9900] mb-2">
          Agence LocaFiara · Antsirabe &amp; Madagascar
        </p>
        <h1 class="font-display text-2xl sm:text-4xl lg:text-5xl font-extrabold leading-tight tracking-tight text-white mb-3 sm:mb-4">
          Louez le véhicule adapté aux routes de Madagascar
        </h1>
        <p class="text-sm sm:text-base text-slate-200 leading-relaxed max-w-xl mb-6">
          Voitures, motos et camions entretenus à Antsirabe. Calcul transparent en direct,
          option chauffeur à 20 000 Ar/jour et règlement MVola, Orange Money ou Airtel Money.
        </p>
        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3">
          <a href="vehicules.php" class="bg-[#FF9900] hover:bg-[#e68a00] text-[#131921] font-bold px-6 py-3 rounded-md text-sm inline-flex items-center justify-center gap-2 transition-colors whitespace-nowrap">
            <span>Explorer le catalogue</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </a>
          <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="register.php" class="bg-[#232F3E]/90 hover:bg-[#37475A] text-white border border-white/20 font-semibold px-6 py-3 rounded-md text-sm text-center transition-colors whitespace-nowrap">
              Créer un compte
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- 4 Cartes Catégories Style Amazon avec Photo -->
  <section class="max-w-[1440px] mx-auto px-3 sm:px-4 -mt-8 sm:-mt-14 relative z-10">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
      <?php foreach ($carteCategories as $carte): ?>
        <a href="<?= $carte['href']; ?>" class="bg-white dark:bg-[#161B22] p-5 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col justify-between group">
          <div>
            <div class="flex items-center justify-between gap-2 mb-3">
              <h2 class="font-display font-bold text-base text-[#0F1111] dark:text-white"><?= $carte['title']; ?></h2>
              <i data-lucide="<?= $carte['icon']; ?>" class="w-5 h-5 text-[#C7511F] dark:text-[#FF9900] shrink-0"></i>
            </div>
            <div class="aspect-[4/3] rounded-md overflow-hidden bg-slate-100 dark:bg-slate-800 mb-3">
              <img src="<?= $carte['img']; ?>" alt="<?= htmlspecialchars($carte['title']); ?>" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-200">
            </div>
            <p class="text-xs text-[#565959] dark:text-slate-400 leading-relaxed"><?= $carte['subtitle']; ?></p>
          </div>
          <span class="mt-3 text-xs font-semibold text-[#007185] dark:text-sky-400 group-hover:underline inline-flex items-center gap-1">
            Voir la sélection <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Grille Dynamique des Véhicules Disponibles (Base LocaFiara) -->
  <section class="max-w-[1440px] mx-auto px-4 pt-12 pb-6">
    <div class="flex flex-wrap items-baseline justify-between gap-4 mb-6">
      <div>
        <h2 class="font-display text-2xl font-bold text-[#0F1111] dark:text-white">
          Véhicules disponibles à la réservation
        </h2>
        <p class="text-sm text-[#565959] dark:text-slate-400 mt-1">
          Tarifs TTC par jour · Premier jour inclus dans le décompte
        </p>
      </div>
      <a href="vehicules.php" class="text-sm font-semibold text-[#007185] dark:text-sky-400 hover:underline whitespace-nowrap">
        Voir tous les véhicules (<?= count($vehicules); ?>)
      </a>
    </div>

    <?php if (empty($vehicules)): ?>
      <div class="bg-white dark:bg-[#161B22] p-10 rounded-lg border border-slate-200 dark:border-slate-800 text-center">
        <p class="text-sm text-[#565959] dark:text-slate-400">
          Aucun véhicule disponible pour le moment ou connexion à la base de données en attente.
        </p>
        <a href="vehicules.php" class="mt-3 inline-block text-sm font-semibold text-[#007185] dark:text-sky-400 hover:underline">
          Accéder au catalogue complet
        </a>
      </div>
    <?php else: ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($vehicules as $car): ?>
          <?php
            $noteMoy = (float)($car['avg_note'] ?? 4.8);
            $nbAvis = (int)($car['nb_avis'] ?? 0);
            $roundedNote = (int)round($noteMoy);
          ?>
          <article class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col hover:shadow-md transition-shadow">
            <a href="reservation.php?id=<?= (int)$car['id']; ?>" class="aspect-[4/3] bg-slate-100 dark:bg-slate-800 overflow-hidden block">
              <?php if (!empty($car['image'])): ?>
                <img src="data:image/jpeg;base64,<?= base64_encode($car['image']); ?>" alt="<?= htmlspecialchars($car['marque'] . ' ' . $car['modele']); ?>" class="w-full h-full object-cover hover:scale-[1.02] transition-transform duration-200">
              <?php elseif (!empty($car['image_path'])): ?>
                <img src="<?= htmlspecialchars($car['image_path']); ?>" alt="<?= htmlspecialchars($car['marque'] . ' ' . $car['modele']); ?>" class="w-full h-full object-cover hover:scale-[1.02] transition-transform duration-200">
              <?php else: ?>
                <img src="assets/image/IMG_5855.WEBP" alt="<?= htmlspecialchars($car['marque'] . ' ' . $car['modele']); ?>" class="w-full h-full object-cover">
              <?php endif; ?>
            </a>

            <div class="p-4 flex-1 flex flex-col justify-between">
              <div>
                <p class="text-xs text-[#565959] dark:text-slate-400">
                  <?= htmlspecialchars($car['categorie_nom'] ?? 'Véhicule'); ?> · Immat. <?= htmlspecialchars($car['immatriculation']); ?>
                </p>
                <h3 class="font-display font-bold text-base text-[#0F1111] dark:text-white mt-1 leading-snug">
                  <a href="reservation.php?id=<?= (int)$car['id']; ?>" class="hover:text-[#C7511F] dark:hover:text-[#FF9900] transition-colors">
                    <?= htmlspecialchars($car['marque'] . ' ' . $car['modele']); ?>
                  </a>
                </h3>

                <!-- Étoiles & Avis -->
                <div class="flex items-center gap-1.5 mt-1.5">
                  <div class="flex items-center text-[#FFA41C]">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                      <i data-lucide="star" class="w-3.5 h-3.5 <?= $s <= $roundedNote ? 'fill-[#FFA41C] text-[#FFA41C]' : 'text-slate-300 dark:text-slate-600'; ?>"></i>
                    <?php endfor; ?>
                  </div>
                  <span class="text-xs font-medium text-[#007185] dark:text-sky-400 font-mono">
                    <?= number_format($noteMoy, 1); ?> (<?= $nbAvis > 0 ? $nbAvis . ' avis' : 'vérifié'; ?>)
                  </span>
                </div>

                <div class="mt-3 flex items-baseline gap-1.5">
                  <span class="font-mono font-bold text-xl text-[#0F1111] dark:text-white">
                    <?= number_format((float)$car['prix_par_jour'], 0, ',', ' '); ?> Ar
                  </span>
                  <span class="text-xs text-[#565959] dark:text-slate-400">/ jour</span>
                </div>

                <p class="text-xs text-[#067D62] dark:text-emerald-400 font-medium mt-1.5 flex items-center gap-1">
                  <i data-lucide="check-circle-2" class="w-3.5 h-3.5 shrink-0"></i>
                  <span>Disponible à Antsirabe</span>
                </p>
              </div>

              <a href="reservation.php?id=<?= (int)$car['id']; ?>" class="mt-4 w-full bg-[#FFD814] hover:bg-[#F7CA00] text-[#0F1111] font-semibold text-sm py-2 px-4 rounded-md text-center transition-colors">
                Réserver ce véhicule
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Section Garanties & Paiement Mobile Money -->
  <section class="max-w-[1440px] mx-auto px-4 pt-8">
    <div class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 p-6 sm:p-8">
      <h2 class="font-display text-lg font-bold text-[#0F1111] dark:text-white mb-6">
        Pourquoi réserver sur LocaFiara Madagascar ?
      </h2>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="flex items-start gap-3.5">
          <div class="p-2.5 rounded-lg bg-[#FF9900]/15 text-[#C7511F] dark:text-[#FF9900] shrink-0">
            <i data-lucide="smartphone" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="font-semibold text-sm text-[#0F1111] dark:text-white">
              Paiement Mobile Money &amp; Espèces
            </h3>
            <p class="text-xs text-[#565959] dark:text-slate-400 mt-1 leading-relaxed">
              Réglez à 100 % via MVola, Orange Money ou Airtel Money, ou versez un acompte de
              50 % puis le solde à la remise des clés à l'agence.
            </p>
          </div>
        </div>

        <div class="flex items-start gap-3.5">
          <div class="p-2.5 rounded-lg bg-[#067D62]/15 text-[#067D62] dark:text-emerald-400 shrink-0">
            <i data-lucide="user-check" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="font-semibold text-sm text-[#0F1111] dark:text-white">
              Chauffeurs professionnels en option
            </h3>
            <p class="text-xs text-[#565959] dark:text-slate-400 mt-1 leading-relaxed">
              Ajoutez un chauffeur expérimenté connaissant la RN7 et les Hautes Terres pour un
              tarif fixe de 20 000 Ar par jour.
            </p>
          </div>
        </div>

        <div class="flex items-start gap-3.5">
          <div class="p-2.5 rounded-lg bg-[#007185]/15 text-[#007185] dark:text-sky-400 shrink-0">
            <i data-lucide="file-check-2" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="font-semibold text-sm text-[#0F1111] dark:text-white">
              Facturation officielle immédiate
            </h3>
            <p class="text-xs text-[#565959] dark:text-slate-400 mt-1 leading-relaxed">
              Dès validation du transfert par notre équipe, recevez votre confirmation et
              téléchargez votre facture officielle numérotée en PDF.
            </p>
          </div>
        </div>
      </div>

      <div class="mt-6 pt-5 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4 text-xs text-[#565959] dark:text-slate-400">
        <span class="inline-flex items-center gap-1.5">
          <i data-lucide="shield-check" class="w-4 h-4 text-[#067D62]"></i>
          Véhicules révisés avant chaque départ · Agence Antsirabe 110
        </span>
        <span>Tarifs calculés automatiquement selon le barème officiel</span>
      </div>
    </div>
  </section>
</main>

<?php require_once 'includes/footer.php'; ?>