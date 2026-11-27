<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$vehicleId = isset($_GET['id']) ? intval($_GET['id']) : intval($_GET['vehicle_id'] ?? 0);
$stmt = $pdo->prepare("SELECT v.*, c.nom AS categorie_nom FROM vehicles v LEFT JOIN categories c ON v.category_id = c.id WHERE v.id = ?");
$stmt->execute([$vehicleId]);
$vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicle) {
    echo '<div class="max-w-xl mx-auto my-12 bg-white dark:bg-[#161B22] p-6 rounded-lg border border-slate-200 dark:border-slate-800 text-center">Véhicule introuvable.</div>';
    require_once 'includes/footer.php';
    exit();
}

$drivers = $pdo->query("SELECT * FROM drivers WHERE statut = 'disponible' ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="flex-1 max-w-[1200px] w-full mx-auto px-4 py-8">
  <a href="vehicules.php" class="text-sm text-[#007185] dark:text-sky-400 hover:underline inline-flex items-center gap-1 mb-5">
    <i data-lucide="arrow-left" class="w-4 h-4"></i> Retour au catalogue
  </a>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    <!-- Colonne image & infos -->
    <div class="lg:col-span-7 bg-white dark:bg-[#161B22] p-6 rounded-lg border border-slate-200 dark:border-slate-800">
      <div class="aspect-[4/3] bg-slate-100 dark:bg-slate-800 rounded-md overflow-hidden mb-5">
        <?php if (!empty($vehicle['image'])): ?>
          <img src="data:image/jpeg;base64,<?= base64_encode($vehicle['image']); ?>" alt="<?= htmlspecialchars($vehicle['marque']); ?>" class="w-full h-full object-cover">
        <?php elseif (!empty($vehicle['image_path'])): ?>
          <img src="<?= htmlspecialchars($vehicle['image_path']); ?>" alt="<?= htmlspecialchars($vehicle['marque']); ?>" class="w-full h-full object-cover">
        <?php endif; ?>
      </div>
      <p class="text-xs text-slate-500"><?= htmlspecialchars($vehicle['categorie_nom'] ?? 'Véhicule'); ?> · Immatriculation <?= htmlspecialchars($vehicle['immatriculation']); ?></p>
      <h1 class="font-display text-2xl font-extrabold mt-1"><?= htmlspecialchars($vehicle['marque'] . ' ' . $vehicle['modele']); ?></h1>
      <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
        Tarif journalier : <strong class="font-mono text-base text-[#0F1111] dark:text-white"><?= number_format((float)$vehicle['prix_par_jour'], 0, ',', ' '); ?> Ar / jour</strong>
      </p>
    </div>

    <!-- Boîte de réservation connectée à votre reservation.js et traitement_reservation.php -->
    <form action="traitement_reservation.php" method="POST" class="lg:col-span-5 bg-white dark:bg-[#161B22] p-6 rounded-lg border border-slate-200 dark:border-slate-800 space-y-4">
      <input type="hidden" name="vehicle_id" value="<?= (int)$vehicle['id']; ?>">
      <h2 class="font-display font-bold text-lg border-b border-slate-200 dark:border-slate-800 pb-3">Configurer votre réservation</h2>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="date_debut" class="block text-xs font-semibold mb-1">Date de début</label>
          <input type="date" id="date_debut" name="date_debut" required value="<?= date('Y-m-d'); ?>" class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800">
        </div>
        <div>
          <label for="date_fin" class="block text-xs font-semibold mb-1">Date de fin</label>
          <input type="date" id="date_fin" name="date_fin" required value="<?= date('Y-m-d'); ?>" class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800">
        </div>
      </div>

      <div>
        <label for="driver_id" class="block text-xs font-semibold mb-1">Option chauffeur (+ 20 000 Ar / jour)</label>
        <select id="driver_id" name="driver_id" class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800">
          <option value="">Sans chauffeur (0 Ar)</option>
          <?php foreach ($drivers as $d): ?>
            <option value="<?= (int)$d['id']; ?>"><?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']); ?> (+ 20 000 Ar/j)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="bg-slate-50 dark:bg-slate-800/60 p-4 rounded-md border border-slate-200 dark:border-slate-700 space-y-1.5 text-sm">
        <div id="affichage_duree" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Durée : 1 jour(s)</div>
        <div class="flex justify-between text-base font-bold pt-2 border-t border-slate-200 dark:border-slate-700">
          <span>Total estimé</span>
          <span id="prix_total_affichage" class="font-mono text-[#B12704] dark:text-[#FF9900]"><?= number_format((float)$vehicle['prix_par_jour'], 0, ',', ' '); ?> Ar</span>
        </div>
      </div>

      <button type="submit" class="w-full bg-[#FFD814] hover:bg-[#F7CA00] text-[#0F1111] font-bold py-2.5 px-4 rounded-md transition-colors">
        Confirmer la réservation
      </button>
    </form>
  </div>
</main>

<script>
  window.prixVehiculeJour = <?= (float)$vehicle['prix_par_jour']; ?>;
</script>
<script src="assets/js/reservation.js"></script>

<?php require_once 'includes/footer.php'; ?>