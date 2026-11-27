<?php
/**
 * Fichier : admin_vehicule.php
 * Rôle : Ajout, affichage photo BLOB, bascule de disponibilité et suppression de véhicules
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

$message_succes = "";
$message_erreur = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';

    if ($action === 'toggle' && isset($_POST['vehicle_id'])) {
        $vId = intval($_POST['vehicle_id']);
        $newStatut = ($_POST['current_statut'] ?? 'disponible') === 'disponible' ? 'indisponible' : 'disponible';
        $stmt = $pdo->prepare("UPDATE vehicles SET statut = ? WHERE id = ?");
        $stmt->execute([$newStatut, $vId]);
        header("Location: admin_vehicule.php?msg=toggled");
        exit();
    } elseif ($action === 'delete' && isset($_POST['vehicle_id'])) {
        $vId = intval($_POST['vehicle_id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id = ?");
            $stmt->execute([$vId]);
            header("Location: admin_vehicule.php?msg=deleted");
            exit();
        } catch (PDOException $e) {
            $message_erreur = "Impossible de supprimer ce véhicule car il est lié à des réservations existantes (passez-le plutôt en « Indisponible »).";
        }
    } else {
        $categoryId = intval($_POST['category_id'] ?? 1);
        $marque = trim($_POST['marque'] ?? '');
        $modele = trim($_POST['modele'] ?? '');
        $immat = strtoupper(trim($_POST['immatriculation'] ?? ''));
        $prix = floatval($_POST['prix_par_jour'] ?? 0);

        if (empty($marque) || empty($modele) || empty($immat) || $prix <= 0) {
            $message_erreur = "Veuillez remplir tous les champs obligatoires avec un tarif valide.";
        } else {
            $imageBlob = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imageBlob = file_get_contents($_FILES['image']['tmp_name']);
            }
            $stmt = $pdo->prepare("INSERT INTO vehicles (category_id, immatriculation, marque, modele, prix_par_jour, statut, image) VALUES (?, ?, ?, ?, ?, 'disponible', ?)");
            $stmt->bindValue(1, $categoryId, PDO::PARAM_INT);
            $stmt->bindValue(2, $immat);
            $stmt->bindValue(3, $marque);
            $stmt->bindValue(4, $modele);
            $stmt->bindValue(5, $prix);
            $stmt->bindValue(6, $imageBlob, $imageBlob !== null ? PDO::PARAM_LOB : PDO::PARAM_NULL);
            $stmt->execute();

            header("Location: admin_vehicule.php?msg=added");
            exit();
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') $message_succes = "Nouveau véhicule ajouté au catalogue.";
    if ($_GET['msg'] === 'toggled') $message_succes = "Statut du véhicule mis à jour.";
    if ($_GET['msg'] === 'deleted') $message_succes = "Véhicule supprimé du catalogue.";
}

require_once 'includes/admin_header.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$vehicles = $pdo->query("SELECT v.*, c.nom AS cat FROM vehicles v LEFT JOIN categories c ON v.category_id = c.id ORDER BY v.id DESC")->fetchAll(PDO::FETCH_ASSOC);
$availCount = count(array_filter($vehicles, fn($v) => $v['statut'] === 'disponible'));
?>

<main class="flex-1 max-w-[1440px] w-full mx-auto px-4 py-8 space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-[#0F1111] dark:text-white">
        Gestion du parc véhicules
      </h1>
      <p class="text-sm text-[#565959] dark:text-slate-400 mt-1">
        Ajoutez de nouveaux modèles, importez leur photo et gérez leur disponibilité en temps réel.
      </p>
    </div>
    <div class="flex items-center gap-3 bg-white dark:bg-[#161B22] px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-800 text-xs font-semibold">
      <span class="text-[#067D62] dark:text-emerald-400"><?= $availCount; ?> disponible(s)</span>
      <span class="text-slate-300 dark:text-slate-700">|</span>
      <span><?= count($vehicles); ?> au total</span>
    </div>
  </div>

  <?php if (!empty($message_succes)): ?>
    <div class="p-3.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold flex items-center gap-2">
      <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
      <span><?= htmlspecialchars($message_succes); ?></span>
    </div>
  <?php endif; ?>

  <?php if (!empty($message_erreur)): ?>
    <div class="p-3.5 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-xs font-semibold flex items-center gap-2">
      <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
      <span><?= htmlspecialchars($message_erreur); ?></span>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Formulaire d'ajout -->
    <form method="POST" action="admin_vehicule.php" enctype="multipart/form-data" class="lg:col-span-4 bg-white dark:bg-[#161B22] p-6 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
      <input type="hidden" name="action" value="add">
      <h2 class="font-display font-bold text-base flex items-center gap-2 pb-3 border-b border-slate-200 dark:border-slate-800">
        <i data-lucide="plus-circle" class="w-4 h-4 text-[#FF9900]"></i>
        <span>Ajouter un véhicule</span>
      </h2>

      <div>
        <label for="category_id" class="block text-xs font-semibold mb-1">Catégorie</label>
        <select id="category_id" name="category_id" class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id']; ?>"><?= htmlspecialchars($cat['nom']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="marque" class="block text-xs font-semibold mb-1">Marque</label>
          <input type="text" id="marque" name="marque" placeholder="Ex : Toyota" required class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
        </div>
        <div>
          <label for="modele" class="block text-xs font-semibold mb-1">Modèle</label>
          <input type="text" id="modele" name="modele" placeholder="Ex : Hilux" required class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="immatriculation" class="block text-xs font-semibold mb-1">Immatriculation</label>
          <input type="text" id="immatriculation" name="immatriculation" placeholder="Ex : 8280 TBR" required class="w-full px-3 py-2 text-sm font-mono rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
        </div>
        <div>
          <label for="prix_par_jour" class="block text-xs font-semibold mb-1">Tarif / jour (Ar)</label>
          <input type="number" id="prix_par_jour" name="prix_par_jour" min="1000" step="1000" placeholder="120000" required class="w-full px-3 py-2 text-sm font-mono rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
        </div>
      </div>

      <div>
        <label for="image" class="block text-xs font-semibold mb-1">Photo du véhicule</label>
        <input type="file" id="image" name="image" accept="image/*" class="w-full text-xs text-slate-600 dark:text-slate-400 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-slate-100 dark:file:bg-slate-800 file:text-[#0F1111] dark:file:text-white hover:file:bg-slate-200">
      </div>

      <button type="submit" class="w-full bg-[#FFD814] hover:bg-[#F7CA00] text-[#0F1111] font-bold py-2.5 rounded-md text-sm transition-colors cursor-pointer">
        Enregistrer dans le parc
      </button>
    </form>

    <!-- Liste du parc (Cartes sur mobile < md, Tableau sur desktop >= md) -->
    <div class="lg:col-span-8 space-y-3">
      <div class="md:hidden space-y-3">
        <?php foreach ($vehicles as $v): ?>
          <div class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-3">
              <div class="w-20 h-14 rounded bg-slate-100 dark:bg-slate-800 overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700">
                <?php if (!empty($v['image'])): ?>
                  <img src="data:image/jpeg;base64,<?= base64_encode($v['image']); ?>" alt="<?= htmlspecialchars($v['marque']); ?>" class="w-full h-full object-cover">
                <?php elseif (!empty($v['image_path'])): ?>
                  <img src="<?= htmlspecialchars($v['image_path']); ?>" alt="<?= htmlspecialchars($v['marque']); ?>" class="w-full h-full object-cover">
                <?php else: ?>
                  <div class="w-full h-full flex items-center justify-center text-slate-400">
                    <i data-lucide="car" class="w-5 h-5"></i>
                  </div>
                <?php endif; ?>
              </div>
              <div class="min-w-0 flex-1">
                <p class="font-bold text-sm text-[#0F1111] dark:text-white truncate"><?= htmlspecialchars($v['marque'] . ' ' . $v['modele']); ?></p>
                <p class="text-xs text-slate-500"><?= htmlspecialchars($v['cat'] ?? 'Voiture'); ?> · <span class="font-mono"><?= htmlspecialchars($v['immatriculation']); ?></span></p>
                <p class="font-mono font-bold text-sm text-[#0F1111] dark:text-white mt-0.5"><?= number_format((float)$v['prix_par_jour'], 0, ',', ' '); ?> Ar / j</p>
              </div>
            </div>
            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
              <form method="POST" action="admin_vehicule.php">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="vehicle_id" value="<?= (int)$v['id']; ?>">
                <input type="hidden" name="current_statut" value="<?= htmlspecialchars($v['statut']); ?>">
                <button type="submit" class="px-3 py-1.5 rounded border text-xs font-semibold cursor-pointer <?= $v['statut'] === 'disponible' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800'; ?>">
                  <?= $v['statut'] === 'disponible' ? 'Disponible' : 'Indisponible'; ?>
                </button>
              </form>
              <form method="POST" action="admin_vehicule.php" onsubmit="return confirm('Supprimer ce véhicule du catalogue ?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="vehicle_id" value="<?= (int)$v['id']; ?>">
                <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded text-xs font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40 cursor-pointer">
                  <i data-lucide="trash-2" class="w-4 h-4"></i> Supprimer
                </button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="hidden md:block bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-[#F0F2F2] dark:bg-slate-800/80 text-xs uppercase tracking-wider text-[#565959] dark:text-slate-300 border-b border-slate-200 dark:border-slate-700">
            <tr>
              <th class="px-4 py-3.5">Véhicule</th>
              <th class="px-4 py-3.5">Catégorie</th>
              <th class="px-4 py-3.5">Immatriculation</th>
              <th class="px-4 py-3.5">Tarif / j</th>
              <th class="px-4 py-3.5">Statut</th>
              <th class="px-4 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <?php foreach ($vehicles as $v): ?>
              <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                <td class="px-4 py-3">
                  <div class="flex items-center gap-3">
                    <div class="w-16 h-11 rounded bg-slate-100 dark:bg-slate-800 overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700">
                      <?php if (!empty($v['image'])): ?>
                        <img src="data:image/jpeg;base64,<?= base64_encode($v['image']); ?>" alt="<?= htmlspecialchars($v['marque']); ?>" class="w-full h-full object-cover">
                      <?php elseif (!empty($v['image_path'])): ?>
                        <img src="<?= htmlspecialchars($v['image_path']); ?>" alt="<?= htmlspecialchars($v['marque']); ?>" class="w-full h-full object-cover">
                      <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-slate-400">
                          <i data-lucide="car" class="w-4 h-4"></i>
                        </div>
                      <?php endif; ?>
                    </div>
                    <span class="font-bold text-[#0F1111] dark:text-white">
                      <?= htmlspecialchars($v['marque'] . ' ' . $v['modele']); ?>
                    </span>
                  </div>
                </td>
                <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                  <?= htmlspecialchars($v['cat'] ?? 'Voiture'); ?>
                </td>
                <td class="px-4 py-3 font-mono text-xs"><?= htmlspecialchars($v['immatriculation']); ?></td>
                <td class="px-4 py-3 font-mono font-bold whitespace-nowrap">
                  <?= number_format((float)$v['prix_par_jour'], 0, ',', ' '); ?> Ar
                </td>
                <td class="px-4 py-3">
                  <form method="POST" action="admin_vehicule.php">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="vehicle_id" value="<?= (int)$v['id']; ?>">
                    <input type="hidden" name="current_statut" value="<?= htmlspecialchars($v['statut']); ?>">
                    <button type="submit" title="Cliquer pour changer le statut" class="px-2.5 py-1 rounded border text-xs font-semibold cursor-pointer transition-colors <?= $v['statut'] === 'disponible' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800'; ?>">
                      <?= $v['statut'] === 'disponible' ? 'Disponible' : 'Indisponible'; ?>
                    </button>
                  </form>
                </td>
                <td class="px-4 py-3 text-right">
                  <form method="POST" action="admin_vehicule.php" onsubmit="return confirm('Supprimer ce véhicule du catalogue ?');" class="inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="vehicle_id" value="<?= (int)$v['id']; ?>">
                    <button type="submit" class="p-1.5 rounded text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40 cursor-pointer" title="Supprimer">
                      <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>