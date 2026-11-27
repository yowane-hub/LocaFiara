<?php
/**
 * Fichier : vehicules.php
 * Rôle : Catalogue public avec filtrage par catégorie (?cat=) et recherche
 */
require_once 'config/db.php';
require_once 'includes/header.php';

// 1. Récupération de la catégorie filtrée via l'URL (ex: vehicules.php?cat=1)
$selected_cat = isset($_GET['cat']) ? intval($_GET['cat']) : 0;
$q = trim($_GET['q'] ?? '');

// 2. Récupération de toutes les catégories pour afficher les filtres
$stmt_categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC");
$all_categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

// 3. Construction de la requête SQL des véhicules disponibles (votre logique intacte)
$sql = "SELECT v.*, c.nom AS categorie_nom
        FROM vehicles v
        LEFT JOIN categories c ON v.category_id = c.id
        WHERE v.statut = 'disponible'";
$params = [];

if ($selected_cat > 0) {
    $sql .= " AND v.category_id = :cat_id";
    $params[':cat_id'] = $selected_cat;
}
if ($q !== '') {
    $sql .= " AND (v.marque LIKE :q OR v.modele LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
$sql .= " ORDER BY v.id DESC";

$stmt_vehicles = $pdo->prepare($sql);
$stmt_vehicles->execute($params);
$vehicules = $stmt_vehicles->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="flex-1 max-w-[1440px] w-full mx-auto px-4 py-6">
  <!-- En-tête de résultats -->
  <div class="bg-white dark:bg-[#161B22] p-5 rounded-lg border border-slate-200 dark:border-slate-800 mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="font-display text-2xl font-extrabold text-[#0F1111] dark:text-white">
        Louez votre véhicule à Madagascar
      </h1>
      <p class="text-sm text-slate-600 dark:text-slate-400 mt-0.5">
        Choisissez parmi notre flotte de voitures, motos et camions en toute sérénité.
      </p>
    </div>
    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">
      <strong><?= count($vehicules); ?></strong> véhicule(s) disponible(s)
    </span>
  </div>

  <div class="flex flex-col lg:flex-row gap-5 lg:gap-6 items-start">
    <!-- Barre latérale des catégories (horizontale sur mobile/tablette, colonne sur desktop) -->
    <aside class="w-full lg:w-64 shrink-0 bg-white dark:bg-[#161B22] p-4 sm:p-5 rounded-lg border border-slate-200 dark:border-slate-800">
      <h2 class="font-display font-bold text-sm mb-3 flex items-center gap-2">
        <i data-lucide="sliders-horizontal" class="w-4 h-4 text-[#C7511F]"></i>
        <span>Catégories</span>
      </h2>
      <ul class="flex flex-wrap lg:flex-col gap-2 lg:gap-1 text-xs sm:text-sm">
        <li>
          <a href="vehicules.php" class="block px-3 py-2 rounded-md border lg:border-0 transition-colors whitespace-nowrap <?= ($selected_cat === 0) ? 'bg-[#FF9900]/15 border-[#FF9900]/40 font-bold text-[#C7511F] dark:text-[#FF9900]' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800' ?>">
            Tous
          </a>
        </li>
        <?php foreach ($all_categories as $cat): ?>
          <li>
            <a href="vehicules.php?cat=<?= $cat['id']; ?>" class="block px-3 py-2 rounded-md border lg:border-0 transition-colors whitespace-nowrap <?= ($selected_cat === intval($cat['id'])) ? 'bg-[#FF9900]/15 border-[#FF9900]/40 font-bold text-[#C7511F] dark:text-[#FF9900]' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800' ?>">
              <?= htmlspecialchars($cat['nom']); ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </aside>

    <!-- Grille des véhicules disponibles -->
    <div class="flex-1 w-full">
      <?php if (empty($vehicules)): ?>
        <div class="bg-white dark:bg-[#161B22] p-12 rounded-lg border border-slate-200 dark:border-slate-800 text-center">
          <p class="text-slate-600 dark:text-slate-400">Aucun véhicule disponible dans cette catégorie pour le moment.</p>
          <a href="vehicules.php" class="mt-3 inline-block text-sm font-semibold text-[#007185] hover:underline">Voir tout le catalogue</a>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
          <?php foreach ($vehicules as $car): ?>
            <article class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col hover:shadow-md transition-shadow">
              <div class="aspect-[4/3] bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <?php if (!empty($car['image'])): ?>
                  <img src="data:image/jpeg;base64,<?= base64_encode($car['image']); ?>" alt="<?= htmlspecialchars($car['marque'] . ' ' . $car['modele']); ?>" class="w-full h-full object-cover">
                <?php elseif (!empty($car['image_path'])): ?>
                  <img src="<?= htmlspecialchars($car['image_path']); ?>" alt="<?= htmlspecialchars($car['marque'] . ' ' . $car['modele']); ?>" class="w-full h-full object-cover">
                <?php else: ?>
                  <div class="w-full h-full flex flex-col items-center justify-center text-slate-400">
                    <i data-lucide="car" class="w-10 h-10 mb-1"></i>
                    <span class="text-xs">Pas d'image</span>
                  </div>
                <?php endif; ?>
              </div>

              <div class="p-4 flex-1 flex flex-col justify-between">
                <div>
                  <p class="text-xs text-slate-500 dark:text-slate-400">
                    <?= htmlspecialchars($car['categorie_nom'] ?? 'Général'); ?> · Immat. <?= htmlspecialchars($car['immatriculation']); ?>
                  </p>
                  <h3 class="font-display font-bold text-base mt-1 text-[#0F1111] dark:text-white">
                    <?= htmlspecialchars($car['marque'] . ' ' . $car['modele']); ?>
                  </h3>
                  <div class="mt-3 flex items-baseline gap-1.5">
                    <span class="font-mono font-bold text-xl text-[#0F1111] dark:text-white">
                      <?= number_format($car['prix_par_jour'], 0, ',', ' '); ?> Ar
                    </span>
                    <span class="text-xs text-slate-500">/ jour</span>
                  </div>
                  <p class="text-xs text-[#067D62] dark:text-emerald-400 font-medium mt-1 flex items-center gap-1">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i> Disponible
                  </p>
                </div>

                <a href="reservation.php?id=<?= $car['id']; ?>" class="mt-4 w-full bg-[#FFD814] hover:bg-[#F7CA00] text-[#0F1111] font-semibold text-sm py-2 px-4 rounded-md text-center transition-colors">
                  Réserver
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>