<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$reservationId = intval($_GET['reservation_id'] ?? ($_GET['id'] ?? 0));
$stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = ? AND user_id = ?");
$stmt->execute([$reservationId, $_SESSION['user_id']]);
$res = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$res) {
    echo '<div class="max-w-lg mx-auto my-12 bg-white dark:bg-[#161B22] p-6 rounded-lg border text-center">Réservation introuvable.</div>';
    require_once 'includes/footer.php';
    exit();
}

$marchands = $pdo->query("SELECT * FROM marchands")->fetchAll(PDO::FETCH_ASSOC);
$totalMontant = (float)$res['montant_total'];
$acompte50 = round($totalMontant / 2);
?>

<main class="flex-1 max-w-[780px] w-full mx-auto px-4 py-8">
  <div class="bg-white dark:bg-[#161B22] p-6 sm:p-8 rounded-lg border border-slate-200 dark:border-slate-800">
    <h1 class="font-display text-2xl font-extrabold mb-2">Règlement de la réservation #<?= (int)$res['id']; ?></h1>
    <p class="text-sm text-slate-600 dark:text-slate-400 mb-6">
      Montant total : <strong class="font-mono text-[#0F1111] dark:text-white"><?= number_format($totalMontant, 0, ',', ' '); ?> Ar</strong>
    </p>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
      <?php foreach ($marchands as $m): ?>
        <div class="p-3 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-xs">
          <p class="font-bold text-[#0F1111] dark:text-white"><?= htmlspecialchars($m['operateur']); ?></p>
          <p class="font-mono text-sm font-semibold text-[#C7511F] mt-1"><?= htmlspecialchars($m['numero']); ?></p>
          <p class="text-slate-500"><?= htmlspecialchars($m['titulaire']); ?></p>
        </div>
      <?php endforeach; ?>
    </div>

    <form action="traitement_paiement.php" method="POST" class="space-y-4">
      <input type="hidden" name="reservation_id" value="<?= (int)$res['id']; ?>">
      <input type="hidden" id="montant_hidden" name="montant" value="<?= $totalMontant; ?>">

      <div>
        <label class="block text-xs font-semibold mb-1">Type de paiement</label>
        <select id="type_paiement" name="type_paiement" class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800">
          <option value="total">Mobile Money — 100 % (<?= number_format($totalMontant, 0, ',', ' '); ?> Ar)</option>
          <option value="acompte_50">Espèces à l'agence — Acompte 50 % Mobile Money (<?= number_format($acompte50, 0, ',', ' '); ?> Ar)</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-semibold mb-1">Opérateur utilisé</label>
        <select name="mode_paiement" class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800">
          <option value="mvola">MVola (Telma)</option>
          <option value="orange_money">Orange Money</option>
          <option value="airtel_money">Airtel Money</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-semibold mb-1">Référence de transaction SMS</label>
        <input type="text" name="reference_transaction" required placeholder="Ex: MVL-894203194" class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 font-mono">
      </div>

      <button type="submit" class="w-full bg-[#FF9900] hover:bg-[#e68a00] text-[#131921] font-bold py-2.5 rounded-md transition-colors">
        Envoyer la preuve de paiement
      </button>
    </form>
  </div>
</main>

<script>
  document.getElementById('type_paiement').addEventListener('change', function() {
    document.getElementById('montant_hidden').value = this.value === 'acompte_50' ? <?= $acompte50; ?> : <?= $totalMontant; ?>;
  });
</script>

<?php require_once 'includes/footer.php'; ?>