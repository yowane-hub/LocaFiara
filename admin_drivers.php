<?php
/**
 * Fichier : admin_drivers.php
 * Rôle : Ajout et suivi de disponibilité des chauffeurs LocaFiara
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

    if ($action === 'toggle' && isset($_POST['driver_id'])) {
        $dId = intval($_POST['driver_id']);
        $newStatut = ($_POST['current_statut'] ?? 'disponible') === 'disponible' ? 'en_mission' : 'disponible';
        $stmt = $pdo->prepare("UPDATE drivers SET statut = ? WHERE id = ?");
        $stmt->execute([$newStatut, $dId]);
        header("Location: admin_drivers.php?msg=toggled");
        exit();
    } elseif ($action === 'delete' && isset($_POST['driver_id'])) {
        $dId = intval($_POST['driver_id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM drivers WHERE id = ?");
            $stmt->execute([$dId]);
            header("Location: admin_drivers.php?msg=deleted");
            exit();
        } catch (PDOException $e) {
            $message_erreur = "Impossible de supprimer ce chauffeur car il est rattaché à des réservations existantes.";
        }
    } else {
        $nom = strtoupper(trim($_POST['nom'] ?? ''));
        $prenom = trim($_POST['prenom'] ?? '');
        $tel = trim($_POST['telephone'] ?? '');

        if (empty($nom) || empty($prenom) || empty($tel)) {
            $message_erreur = "Tous les champs sont obligatoires.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO drivers (nom, prenom, telephone, statut) VALUES (?, ?, ?, 'disponible')");
            $stmt->execute([$nom, $prenom, $tel]);
            header("Location: admin_drivers.php?msg=added");
            exit();
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') $message_succes = "Chauffeur ajouté avec succès.";
    if ($_GET['msg'] === 'toggled') $message_succes = "Disponibilité du chauffeur mise à jour.";
    if ($_GET['msg'] === 'deleted') $message_succes = "Chauffeur supprimé.";
}

require_once 'includes/admin_header.php';

$drivers = $pdo->query("SELECT * FROM drivers ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$availDrivers = count(array_filter($drivers, fn($d) => $d['statut'] === 'disponible'));
?>

<main class="flex-1 max-w-[1440px] w-full mx-auto px-4 py-8 space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-[#0F1111] dark:text-white">
        Gestion des chauffeurs
      </h1>
      <p class="text-sm text-[#565959] dark:text-slate-400 mt-1">
        Enregistrez vos chauffeurs partenaires et gérez leur statut de disponibilité.
      </p>
    </div>
    <div class="flex items-center gap-3 bg-white dark:bg-[#161B22] px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-800 text-xs font-semibold">
      <span class="text-[#067D62] dark:text-emerald-400"><?= $availDrivers; ?> disponible(s)</span>
      <span class="text-slate-300 dark:text-slate-700">|</span>
      <span><?= count($drivers); ?> au total</span>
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
    <!-- Formulaire d'ajout chauffeur -->
    <form method="POST" action="admin_drivers.php" class="lg:col-span-4 bg-white dark:bg-[#161B22] p-6 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
      <input type="hidden" name="action" value="add">
      <h2 class="font-display font-bold text-base flex items-center gap-2 pb-3 border-b border-slate-200 dark:border-slate-800">
        <i data-lucide="user-plus" class="w-4 h-4 text-[#FF9900]"></i>
        <span>Ajouter un chauffeur</span>
      </h2>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="nom" class="block text-xs font-semibold mb-1">Nom</label>
          <input type="text" id="nom" name="nom" placeholder="Ex : JEAN" required class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
        </div>
        <div>
          <label for="prenom" class="block text-xs font-semibold mb-1">Prénom</label>
          <input type="text" id="prenom" name="prenom" placeholder="Ex : Jacques" required class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
        </div>
      </div>

      <div>
        <label for="telephone" class="block text-xs font-semibold mb-1">Téléphone</label>
        <input type="tel" id="telephone" name="telephone" placeholder="Ex : 032 41 141 34" required class="w-full px-3 py-2 text-sm font-mono rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
      </div>

      <button type="submit" class="w-full bg-[#FFD814] hover:bg-[#F7CA00] text-[#0F1111] font-bold py-2.5 rounded-md text-sm transition-colors cursor-pointer">
        Enregistrer le chauffeur
      </button>
    </form>

    <!-- Liste des chauffeurs (Cartes sur mobile < md, Tableau sur desktop >= md) -->
    <div class="lg:col-span-8 space-y-3">
      <div class="md:hidden space-y-3">
        <?php foreach ($drivers as $d): ?>
          <div class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 p-4 shadow-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <span class="w-10 h-10 rounded-full bg-[#131921] text-[#FF9900] font-bold text-xs flex items-center justify-center shrink-0">
                <?= htmlspecialchars(mb_substr($d['prenom'], 0, 1) . mb_substr($d['nom'], 0, 1)); ?>
              </span>
              <div class="min-w-0">
                <p class="font-bold text-sm text-[#0F1111] dark:text-white truncate"><?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']); ?></p>
                <p class="font-mono text-xs text-slate-500"><?= htmlspecialchars($d['telephone']); ?></p>
              </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <form method="POST" action="admin_drivers.php">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="driver_id" value="<?= (int)$d['id']; ?>">
                <input type="hidden" name="current_statut" value="<?= htmlspecialchars($d['statut']); ?>">
                <button type="submit" class="px-2.5 py-1.5 rounded border text-xs font-semibold cursor-pointer <?= $d['statut'] === 'disponible' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800'; ?>">
                  <?= $d['statut'] === 'disponible' ? 'Disponible' : 'En mission'; ?>
                </button>
              </form>
              <form method="POST" action="admin_drivers.php" onsubmit="return confirm('Supprimer ce chauffeur ?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="driver_id" value="<?= (int)$d['id']; ?>">
                <button type="submit" class="p-1.5 rounded text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40 cursor-pointer" title="Supprimer">
                  <i data-lucide="trash-2" class="w-4 h-4"></i>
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
              <th class="px-4 py-3.5">Chauffeur</th>
              <th class="px-4 py-3.5">Téléphone</th>
              <th class="px-4 py-3.5">Statut</th>
              <th class="px-4 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <?php foreach ($drivers as $d): ?>
              <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                <td class="px-4 py-3.5">
                  <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-full bg-[#131921] text-[#FF9900] font-bold text-xs flex items-center justify-center shrink-0">
                      <?= htmlspecialchars(mb_substr($d['prenom'], 0, 1) . mb_substr($d['nom'], 0, 1)); ?>
                    </span>
                    <span class="font-bold text-[#0F1111] dark:text-white">
                      <?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']); ?>
                    </span>
                  </div>
                </td>
                <td class="px-4 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300">
                  <?= htmlspecialchars($d['telephone']); ?>
                </td>
                <td class="px-4 py-3.5">
                  <form method="POST" action="admin_drivers.php">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="driver_id" value="<?= (int)$d['id']; ?>">
                    <input type="hidden" name="current_statut" value="<?= htmlspecialchars($d['statut']); ?>">
                    <button type="submit" title="Cliquer pour changer le statut" class="px-2.5 py-1 rounded border text-xs font-semibold cursor-pointer transition-colors <?= $d['statut'] === 'disponible' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800'; ?>">
                      <?= $d['statut'] === 'disponible' ? 'Disponible' : 'En mission'; ?>
                    </button>
                  </form>
                </td>
                <td class="px-4 py-3.5 text-right">
                  <form method="POST" action="admin_drivers.php" onsubmit="return confirm('Supprimer ce chauffeur ?');" class="inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="driver_id" value="<?= (int)$d['id']; ?>">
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