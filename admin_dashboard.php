<?php
/**
 * Fichier : admin_dashboard.php
 * Rôle : Tableau de bord administrateur avec KPIs et gestion des réservations
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
if (file_exists(__DIR__ . '/config/mail.php')) {
    require_once __DIR__ . '/config/mail.php';
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

// Traitement de mise à jour du statut de réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservation_id'], $_POST['statut'])) {
    $resId = intval($_POST['reservation_id']);
    $statut = $_POST['statut'];
    $allowed = ['en_attente', 'confirmee', 'annulee'];

    if ($resId > 0 && in_array($statut, $allowed, true)) {
        $stmtInfo = $pdo->prepare("
            SELECT r.statut_reservation, r.date_debut, r.date_fin, r.montant_total,
                   u.nom, u.prenom, u.email, v.marque, v.modele
            FROM reservations r
            JOIN users u ON r.user_id = u.id
            JOIN vehicles v ON r.vehicle_id = v.id
            WHERE r.id = ?
        ");
        $stmtInfo->execute([$resId]);
        $resInfo = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        $upd = $pdo->prepare("UPDATE reservations SET statut_reservation = ? WHERE id = ?");
        $upd->execute([$statut, $resId]);

        if ($resInfo && $resInfo['statut_reservation'] !== $statut && in_array($statut, ['confirmee', 'annulee'], true) && function_exists('envoyerMailLocaFiara')) {
            $nomClient = trim($resInfo['prenom'] . ' ' . $resInfo['nom']);
            $vehiculeNom = $resInfo['marque'] . ' ' . $resInfo['modele'];
            if ($statut === 'confirmee') {
                $sujet = "Réservation #" . $resId . " confirmée - LocaFiara";
                $html = "<div style='font-family:sans-serif;line-height:1.6;color:#0F1111;'>"
                    . "<h2 style='color:#131921;'>Réservation confirmée</h2>"
                    . "<p>Bonjour <strong>" . htmlspecialchars($nomClient) . "</strong>,</p>"
                    . "<p>Votre réservation <strong>#" . $resId . "</strong> pour le véhicule <strong>" . htmlspecialchars($vehiculeNom) . "</strong> (du " . htmlspecialchars($resInfo['date_debut']) . " au " . htmlspecialchars($resInfo['date_fin']) . ") a été <strong>confirmée</strong> par notre agence.</p>"
                    . "<p>Vous pouvez dès à présent procéder au règlement ou consulter votre dossier depuis votre espace <em>Mes Réservations</em>.</p>"
                    . "<p style='margin-top:16px;'>Cordialement,<br><strong>LocaFiara Madagascar</strong></p>"
                    . "</div>";
            } else {
                $sujet = "Réservation #" . $resId . " annulée - LocaFiara";
                $html = "<div style='font-family:sans-serif;line-height:1.6;color:#0F1111;'>"
                    . "<h2 style='color:#B12704;'>Réservation annulée</h2>"
                    . "<p>Bonjour <strong>" . htmlspecialchars($nomClient) . "</strong>,</p>"
                    . "<p>Votre réservation <strong>#" . $resId . "</strong> concernant le véhicule <strong>" . htmlspecialchars($vehiculeNom) . "</strong> a été annulée par l'administration.</p>"
                    . "<p>Pour toute question, contactez notre agence à Antsirabe.</p>"
                    . "<p style='margin-top:16px;'>Cordialement,<br><strong>LocaFiara Madagascar</strong></p>"
                    . "</div>";
            }
            envoyerMailLocaFiara($resInfo['email'], $nomClient, $sujet, $html);
        }
    }
    $redirectFilter = isset($_POST['current_filter']) && in_array($_POST['current_filter'], $allowed, true)
        ? '&statut=' . urlencode($_POST['current_filter'])
        : '';
    header("Location: admin_dashboard.php?updated=1" . $redirectFilter);
    exit();
}

require_once 'includes/admin_header.php';

// Statistiques KPI réelles
$totalRes = (int)$pdo->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
$pendingRes = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE statut_reservation = 'en_attente'")->fetchColumn();
$caValide = (float)$pdo->query("SELECT COALESCE(SUM(montant), 0) FROM payments WHERE statut_paiement = 'valide'")->fetchColumn();
$pendingPay = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE statut_paiement = 'en_attente'")->fetchColumn();
$totalVeh = (int)$pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
$availVeh = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE statut = 'disponible'")->fetchColumn();

// Filtre GET optionnel
$filter = $_GET['statut'] ?? '';
$allowedFilters = ['en_attente', 'confirmee', 'annulee'];
$sql = "
    SELECT r.*, u.nom, u.prenom, u.telephone AS client_tel,
           v.marque, v.modele, v.immatriculation,
           d.nom AS driver_nom, d.prenom AS driver_prenom,
           (SELECT p.statut_paiement FROM payments p WHERE p.reservation_id = r.id ORDER BY (p.statut_paiement = 'valide') DESC, p.id DESC LIMIT 1) AS statut_paiement
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN vehicles v ON r.vehicle_id = v.id
    LEFT JOIN drivers d ON r.driver_id = d.id
";
$params = [];
if (in_array($filter, $allowedFilters, true)) {
    $sql .= " WHERE r.statut_reservation = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="flex-1 max-w-[1440px] w-full mx-auto px-3 sm:px-4 py-6 sm:py-8 space-y-6">
  <!-- En-tête de page -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-[#0F1111] dark:text-white">
        Administration LocaFiara
      </h1>
      <p class="text-sm text-[#565959] dark:text-slate-400 mt-1">
        Supervision globale des réservations, du chiffre d'affaires, des chauffeurs et des paiements Mobile Money.
      </p>
    </div>
    <div class="flex items-center gap-2 w-full sm:w-auto">
      <a href="admin_paiements.php" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-md text-xs font-bold bg-[#FF9900] hover:bg-[#e68a00] text-[#131921] transition-colors">
        <i data-lucide="credit-card" class="w-4 h-4"></i>
        <span>Vérifier les paiements (<?= $pendingPay; ?>)</span>
      </a>
    </div>
  </div>

  <?php if (isset($_GET['updated'])): ?>
    <div class="p-3.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold flex items-center gap-2">
      <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
      <span>Le statut de la réservation a été mis à jour avec succès.</span>
    </div>
  <?php endif; ?>

  <!-- Bandeau KPIs -->
  <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white dark:bg-[#161B22] p-5 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm flex items-start justify-between">
      <div>
        <p class="text-xs font-medium text-[#565959] dark:text-slate-400">Réservations enregistrées</p>
        <p class="font-mono text-2xl font-extrabold text-[#0F1111] dark:text-white mt-1"><?= $totalRes; ?></p>
        <p class="text-[11px] text-slate-500 mt-1"><?= $pendingRes; ?> en attente</p>
      </div>
      <span class="p-2.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-[#131921] dark:text-[#FF9900]">
        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
      </span>
    </div>

    <div class="bg-white dark:bg-[#161B22] p-5 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm flex items-start justify-between">
      <div>
        <p class="text-xs font-medium text-[#565959] dark:text-slate-400">Chiffre d'affaires validé</p>
        <p class="font-mono text-2xl font-extrabold text-[#067D62] dark:text-emerald-400 mt-1"><?= number_format($caValide, 0, ',', ' '); ?> Ar</p>
        <p class="text-[11px] text-slate-500 mt-1">Paiements confirmés</p>
      </div>
      <span class="p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-[#067D62] dark:text-emerald-400">
        <i data-lucide="wallet" class="w-5 h-5"></i>
      </span>
    </div>

    <a href="admin_paiements.php" class="bg-white dark:bg-[#161B22] p-5 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm flex items-start justify-between hover:border-[#FF9900] transition-colors">
      <div>
        <p class="text-xs font-medium text-[#565959] dark:text-slate-400">Paiements à vérifier</p>
        <p class="font-mono text-2xl font-extrabold text-[#C7511F] dark:text-[#FF9900] mt-1"><?= $pendingPay; ?></p>
        <p class="text-[11px] text-[#007185] dark:text-sky-400 font-semibold mt-1">Ouvrir la file →</p>
      </div>
      <span class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-[#C7511F] dark:text-[#FF9900]">
        <i data-lucide="clock" class="w-5 h-5"></i>
      </span>
    </a>

    <a href="admin_vehicule.php" class="bg-white dark:bg-[#161B22] p-5 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm flex items-start justify-between hover:border-[#FF9900] transition-colors">
      <div>
        <p class="text-xs font-medium text-[#565959] dark:text-slate-400">Véhicules disponibles</p>
        <p class="font-mono text-2xl font-extrabold text-[#0F1111] dark:text-white mt-1"><?= $availVeh; ?> / <?= $totalVeh; ?></p>
        <p class="text-[11px] text-[#007185] dark:text-sky-400 font-semibold mt-1">Gérer le parc →</p>
      </div>
      <span class="p-2.5 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-[#007185] dark:text-sky-400">
        <i data-lucide="car" class="w-5 h-5"></i>
      </span>
    </a>
  </section>

  <!-- Filtres de statut -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-200/80 dark:bg-slate-800 rounded-lg text-xs font-semibold">
      <a href="admin_dashboard.php" class="px-3.5 py-1.5 rounded-md transition-colors <?= $filter === '' ? 'bg-white dark:bg-[#161B22] text-[#0F1111] dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-[#0F1111]' ?>">Toutes</a>
      <a href="admin_dashboard.php?statut=en_attente" class="px-3.5 py-1.5 rounded-md transition-colors <?= $filter === 'en_attente' ? 'bg-white dark:bg-[#161B22] text-[#0F1111] dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-[#0F1111]' ?>">En attente</a>
      <a href="admin_dashboard.php?statut=confirmee" class="px-3.5 py-1.5 rounded-md transition-colors <?= $filter === 'confirmee' ? 'bg-white dark:bg-[#161B22] text-[#0F1111] dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-[#0F1111]' ?>">Confirmées</a>
      <a href="admin_dashboard.php?statut=annulee" class="px-3.5 py-1.5 rounded-md transition-colors <?= $filter === 'annulee' ? 'bg-white dark:bg-[#161B22] text-[#0F1111] dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-[#0F1111]' ?>">Annulées</a>
    </div>
    <span class="text-xs text-[#565959] dark:text-slate-400">
      <strong><?= count($reservations); ?></strong> réservation(s) affichée(s)
    </span>
  </div>

  <!-- Vue Cartes Mobile (< md) -->
  <div class="md:hidden space-y-3">
    <?php if (empty($reservations)): ?>
      <div class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 p-8 text-center text-sm text-slate-500">
        Aucune réservation trouvée pour ce filtre.
      </div>
    <?php else: ?>
      <?php foreach ($reservations as $r): ?>
        <?php
          $payStat = $r['statut_paiement'] ?? '';
          $payBadge = $payStat === 'valide'
              ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800'
              : ($payStat === 'refuse'
                  ? 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800'
                  : ($payStat === 'en_attente'
                      ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800'
                      : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'));
        ?>
        <div class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 p-4 space-y-3 shadow-sm">
          <div class="flex items-start justify-between gap-2">
            <div>
              <span class="font-mono font-bold text-xs text-slate-500">#<?= (int)$r['id']; ?></span>
              <h3 class="font-bold text-sm text-[#0F1111] dark:text-white"><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']); ?></h3>
              <p class="text-xs font-mono text-slate-500"><?= htmlspecialchars($r['client_tel']); ?></p>
            </div>
            <div class="text-right">
              <p class="font-mono font-bold text-sm text-[#0F1111] dark:text-white"><?= number_format((float)$r['montant_total'], 0, ',', ' '); ?> Ar</p>
              <span class="inline-block mt-1 px-2 py-0.5 rounded border text-[11px] font-semibold <?= $payBadge; ?>">
                <?= $payStat ? htmlspecialchars($payStat) : 'non payé'; ?>
              </span>
            </div>
          </div>

          <div class="text-xs text-slate-600 dark:text-slate-300 space-y-1 pt-2 border-t border-slate-100 dark:border-slate-800">
            <p><strong class="text-[#0F1111] dark:text-white"><?= htmlspecialchars($r['marque'] . ' ' . $r['modele']); ?></strong> (<?= htmlspecialchars($r['immatriculation']); ?>)</p>
            <p class="font-mono"><?= htmlspecialchars($r['date_debut']); ?> → <?= htmlspecialchars($r['date_fin']); ?></p>
            <p><?= htmlspecialchars($r['ville_depart'] . ' → ' . $r['ville_restitution']); ?><?= !empty($r['driver_nom']) ? ' · Chauffeur : ' . htmlspecialchars($r['driver_prenom']) : ''; ?></p>
          </div>

          <form method="POST" action="admin_dashboard.php" class="flex items-center gap-2 pt-1">
            <input type="hidden" name="reservation_id" value="<?= (int)$r['id']; ?>">
            <input type="hidden" name="current_filter" value="<?= htmlspecialchars($filter); ?>">
            <select name="statut" class="flex-1 text-xs font-semibold rounded border border-slate-300 dark:border-slate-700 px-2.5 py-2 bg-white dark:bg-slate-800">
              <option value="en_attente" <?= $r['statut_reservation'] === 'en_attente' ? 'selected' : ''; ?>>En attente</option>
              <option value="confirmee" <?= $r['statut_reservation'] === 'confirmee' ? 'selected' : ''; ?>>Confirmée</option>
              <option value="annulee" <?= $r['statut_reservation'] === 'annulee' ? 'selected' : ''; ?>>Annulée</option>
            </select>
            <button type="submit" class="bg-[#FF9900] hover:bg-[#e68a00] text-[#131921] text-xs font-bold px-3.5 py-2 rounded transition-colors cursor-pointer whitespace-nowrap">
              Mettre à jour
            </button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Tableau des réservations Desktop (>= md) -->
  <div class="hidden md:block bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-[#F0F2F2] dark:bg-slate-800/80 text-xs uppercase tracking-wider text-[#565959] dark:text-slate-300 border-b border-slate-200 dark:border-slate-700">
        <tr>
          <th class="px-4 py-3.5">N°</th>
          <th class="px-4 py-3.5">Client</th>
          <th class="px-4 py-3.5">Véhicule &amp; Chauffeur</th>
          <th class="px-4 py-3.5">Dates &amp; Trajet</th>
          <th class="px-4 py-3.5">Paiement</th>
          <th class="px-4 py-3.5">Total TTC</th>
          <th class="px-4 py-3.5">Statut</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
        <?php if (empty($reservations)): ?>
          <tr>
            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
              Aucune réservation trouvée pour ce filtre.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($reservations as $r): ?>
            <?php
              $payStat = $r['statut_paiement'] ?? '';
              $payBadge = $payStat === 'valide'
                  ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800'
                  : ($payStat === 'refuse'
                      ? 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800'
                      : ($payStat === 'en_attente'
                          ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800'
                          : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'));
            ?>
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
              <td class="px-4 py-3.5 font-mono font-bold text-[#0F1111] dark:text-white">#<?= (int)$r['id']; ?></td>
              <td class="px-4 py-3.5">
                <p class="font-semibold text-[#0F1111] dark:text-white"><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']); ?></p>
                <p class="text-xs font-mono text-slate-500"><?= htmlspecialchars($r['client_tel']); ?></p>
              </td>
              <td class="px-4 py-3.5">
                <p class="font-medium text-[#0F1111] dark:text-white"><?= htmlspecialchars($r['marque'] . ' ' . $r['modele']); ?></p>
                <p class="text-xs text-slate-500">
                  <?= htmlspecialchars($r['immatriculation']); ?>
                  <?= !empty($r['driver_nom']) ? ' · Chauffeur : ' . htmlspecialchars($r['driver_prenom']) : ' · Sans chauffeur'; ?>
                </p>
              </td>
              <td class="px-4 py-3.5 text-xs">
                <p class="font-mono font-medium text-[#0F1111] dark:text-slate-200"><?= htmlspecialchars($r['date_debut']); ?> → <?= htmlspecialchars($r['date_fin']); ?></p>
                <p class="text-slate-500"><?= htmlspecialchars($r['ville_depart'] . ' → ' . $r['ville_restitution']); ?></p>
              </td>
              <td class="px-4 py-3.5">
                <span class="inline-block px-2.5 py-0.5 rounded border text-[11px] font-semibold <?= $payBadge; ?>">
                  <?= $payStat ? htmlspecialchars($payStat) : 'non payé'; ?>
                </span>
              </td>
              <td class="px-4 py-3.5 font-mono font-bold text-[#0F1111] dark:text-white whitespace-nowrap">
                <?= number_format((float)$r['montant_total'], 0, ',', ' '); ?> Ar
              </td>
              <td class="px-4 py-3.5">
                <form method="POST" action="admin_dashboard.php" class="flex items-center gap-2">
                  <input type="hidden" name="reservation_id" value="<?= (int)$r['id']; ?>">
                  <input type="hidden" name="current_filter" value="<?= htmlspecialchars($filter); ?>">
                  <select name="statut" class="text-xs font-semibold rounded border border-slate-300 dark:border-slate-700 px-2.5 py-1.5 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
                    <option value="en_attente" <?= $r['statut_reservation'] === 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                    <option value="confirmee" <?= $r['statut_reservation'] === 'confirmee' ? 'selected' : ''; ?>>Confirmée</option>
                    <option value="annulee" <?= $r['statut_reservation'] === 'annulee' ? 'selected' : ''; ?>>Annulée</option>
                  </select>
                  <button type="submit" class="bg-[#FF9900] hover:bg-[#e68a00] text-[#131921] text-xs font-bold px-3 py-1.5 rounded transition-colors cursor-pointer whitespace-nowrap">
                    Mettre à jour
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>