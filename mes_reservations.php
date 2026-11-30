<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT r.*, v.marque, v.modele, d.nom AS driver_nom, d.prenom AS driver_prenom,
           p.statut_paiement, i.id AS invoice_id, rv.id AS review_id, rv.note AS review_note, rv.commentaire AS review_commentaire
    FROM reservations r
    JOIN vehicles v ON r.vehicle_id = v.id
    LEFT JOIN drivers d ON r.driver_id = d.id
    LEFT JOIN payments p ON p.reservation_id = r.id
    LEFT JOIN invoices i ON i.reservation_id = r.id
    LEFT JOIN reviews rv ON rv.reservation_id = r.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="flex-1 max-w-[1100px] w-full mx-auto px-4 py-8">
  <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="font-display text-2xl font-extrabold">Mes réservations</h1>
      <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Suivez vos locations, réglez votre acompte ou téléchargez vos factures officielles.</p>
    </div>
    <a href="vehicules.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-md text-xs font-bold bg-[#FFD814] hover:bg-[#F7CA00] text-[#0F1111] transition-colors">
      <i data-lucide="car" class="w-4 h-4"></i> Nouvelle réservation
    </a>
  </div>

  <?php if (empty($reservations)): ?>
    <div class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 p-10 text-center">
      <p class="text-sm text-slate-600 dark:text-slate-400 mb-4">Vous n'avez encore effectué aucune réservation.</p>
      <a href="vehicules.php" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-md text-sm font-bold bg-[#FF9900] hover:bg-[#e68a00] text-[#131921]">Parcourir la flotte</a>
    </div>
  <?php else: ?>
    <div class="space-y-5">
      <?php foreach ($reservations as $r): ?>
        <?php
          $statut = $r['statut_reservation'];
          $badgeClass = $statut === 'confirmee'
              ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800'
              : ($statut === 'annulee'
                  ? 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800'
                  : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800');
        ?>
        <div class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm">
          <div class="bg-slate-50 dark:bg-slate-800/70 px-5 py-3 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-4 text-xs text-slate-600 dark:text-slate-300">
            <div class="flex flex-wrap items-center gap-3">
              <span>Réservation <strong class="font-mono text-[#0F1111] dark:text-white">#<?= (int)$r['id']; ?></strong></span>
              <span>·</span>
              <span>Du <strong><?= htmlspecialchars($r['date_debut']); ?></strong> au <strong><?= htmlspecialchars($r['date_fin']); ?></strong></span>
              <span class="px-2.5 py-0.5 rounded border text-[11px] font-semibold <?= $badgeClass; ?>"><?= htmlspecialchars($statut); ?></span>
            </div>
            <div class="font-mono font-bold text-sm text-[#0F1111] dark:text-white"><?= number_format((float)$r['montant_total'], 0, ',', ' '); ?> Ar</div>
          </div>

          <div class="p-5 flex flex-wrap items-center justify-between gap-4">
            <div>
              <h2 class="font-display font-bold text-lg text-[#0F1111] dark:text-white"><?= htmlspecialchars($r['marque'] . ' ' . $r['modele']); ?></h2>
              <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Trajet : <?= htmlspecialchars($r['ville_depart']); ?> → <?= htmlspecialchars($r['ville_restitution']); ?>
                <?= $r['driver_nom'] ? ' · Chauffeur : ' . htmlspecialchars($r['driver_prenom'] . ' ' . $r['driver_nom']) : ' · Sans chauffeur'; ?>
              </p>
              <?php if (!empty($r['statut_paiement'])): ?>
                <p class="mt-2 text-xs text-slate-600 dark:text-slate-300">
                  Paiement : <strong class="font-semibold"><?= htmlspecialchars($r['statut_paiement']); ?></strong>
                </p>
              <?php endif; ?>
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
              <?php if ($statut === 'en_attente'): ?>
                <a href="annuler_reservation.php?id=<?= (int)$r['id']; ?>" class="w-full sm:w-auto text-center px-4 py-2 text-xs font-semibold rounded-md border border-red-300 dark:border-red-800 text-red-700 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40">Annuler</a>
              <?php endif; ?>

              <?php if ($statut !== 'annulee' && $r['statut_paiement'] !== 'valide'): ?>
                <a href="payer.php?reservation_id=<?= (int)$r['id']; ?>" class="w-full sm:w-auto text-center px-4 py-2 text-xs font-bold rounded-md bg-[#FF9900] hover:bg-[#e68a00] text-[#131921]">Procéder au paiement</a>
              <?php endif; ?>

              <?php if (!empty($r['invoice_id'])): ?>
                <a href="telecharger_facture.php?reservation_id=<?= (int)$r['id']; ?>" class="w-full sm:w-auto justify-center px-4 py-2 text-xs font-semibold rounded-md bg-[#131921] hover:bg-[#232F3E] text-white inline-flex items-center gap-1.5">
                  <i data-lucide="file-text" class="w-3.5 h-3.5"></i> Facture PDF
                </a>
              <?php endif; ?>
            </div>
          </div>

          <?php if ($statut === 'confirmee'): ?>
            <div class="px-4 sm:px-5 py-4 bg-slate-50/70 dark:bg-slate-900/50 border-t border-slate-200 dark:border-slate-800">
              <?php if (!empty($r['review_id'])): ?>
                <div class="text-xs text-slate-600 dark:text-slate-300 flex flex-wrap items-center gap-2">
                  <span class="font-bold text-[#FF9900]"><?= str_repeat('★', (int)$r['review_note']); ?></span>
                  <span>Votre avis : « <?= htmlspecialchars($r['review_commentaire']); ?> »</span>
                </div>
              <?php else: ?>
                <form action="traitement_avis.php" method="POST" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5 sm:gap-3">
                  <input type="hidden" name="reservation_id" value="<?= (int)$r['id']; ?>">
                  <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Votre avis :</label>
                  <select name="note" required class="w-full sm:w-auto px-2.5 py-2 sm:py-1.5 text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800">
                    <option value="5">★★★★★ (5/5)</option>
                    <option value="4">★★★★☆ (4/5)</option>
                    <option value="3">★★★☆☆ (3/5)</option>
                    <option value="2">★★☆☆☆ (2/5)</option>
                    <option value="1">★☆☆☆☆ (1/5)</option>
                  </select>
                  <input type="text" name="commentaire" required placeholder="Partagez votre expérience avec ce véhicule..." class="w-full sm:flex-1 sm:min-w-[200px] px-3 py-2 sm:py-1.5 text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800">
                  <button type="submit" class="w-full sm:w-auto px-4 py-2 sm:py-1.5 text-xs font-bold rounded bg-[#FFD814] hover:bg-[#F7CA00] text-[#0F1111]">Publier l'avis</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php require_once 'includes/footer.php'; ?>