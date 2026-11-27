<?php
/**
 * Fichier : telecharger_facture.php
 * Rôle : Affichage et impression PDF de la facture officielle client
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$reservationId = isset($_GET['reservation_id']) ? intval($_GET['reservation_id']) : 0;
$idParam = isset($_GET['id']) ? intval($_GET['id']) : 0;

$baseSql = "
    SELECT r.*,
           u.nom AS client_nom, u.prenom AS client_prenom, u.email AS client_email, u.telephone AS client_telephone,
           v.marque, v.modele, v.immatriculation, v.prix_par_jour,
           d.nom AS driver_nom, d.prenom AS driver_prenom,
           p.mode_paiement, p.type_paiement, p.reference_transaction, p.montant AS montant_paye, p.statut_paiement,
           i.id AS invoice_id, i.numero_facture, i.date_emission, i.montant_ttc
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN vehicles v ON r.vehicle_id = v.id
    LEFT JOIN drivers d ON r.driver_id = d.id
    LEFT JOIN payments p ON p.reservation_id = r.id
    LEFT JOIN invoices i ON i.reservation_id = r.id
";

$facture = null;
if ($reservationId > 0) {
    $stmt = $pdo->prepare($baseSql . " WHERE r.id = ? ORDER BY (p.statut_paiement = 'valide') DESC, p.id DESC LIMIT 1");
    $stmt->execute([$reservationId]);
    $facture = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif ($idParam > 0) {
    $stmt = $pdo->prepare($baseSql . " WHERE i.id = ? ORDER BY (p.statut_paiement = 'valide') DESC, p.id DESC LIMIT 1");
    $stmt->execute([$idParam]);
    $facture = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$facture) {
        $stmt = $pdo->prepare($baseSql . " WHERE r.id = ? ORDER BY (p.statut_paiement = 'valide') DESC, p.id DESC LIMIT 1");
        $stmt->execute([$idParam]);
        $facture = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$isOwner = $facture && (int)$facture['user_id'] === (int)$_SESSION['user_id'];
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

if (!$facture || (!$isOwner && !$isAdmin)) {
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Facture introuvable - LocaFiara</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#EAEDED] min-h-screen flex items-center justify-center p-4 font-sans">
  <div class="max-w-md w-full bg-white p-8 rounded-lg border border-slate-200 shadow-sm text-center space-y-4">
    <h1 class="text-xl font-bold text-[#0F1111]">Facture introuvable</h1>
    <p class="text-sm text-slate-600">Aucune facture disponible pour cette réservation ou accès non autorisé.</p>
    <a href="mes_reservations.php" class="inline-block px-5 py-2.5 rounded-md bg-[#131921] text-white text-sm font-semibold hover:bg-[#232F3E]">
      ← Retour à mes réservations
    </a>
  </div>
</body>
</html>
<?php
    exit();
}

$numeroFacture = !empty($facture['numero_facture'])
    ? $facture['numero_facture']
    : ('FACT-' . date('Y') . '-' . str_pad((int)$facture['id'], 4, '0', STR_PAD_LEFT));
$dateEmissionRaw = !empty($facture['date_emission']) ? $facture['date_emission'] : $facture['created_at'];
$dateEmission = date('d/m/Y', strtotime($dateEmissionRaw));
$dateDebut = date('d/m/Y', strtotime($facture['date_debut']));
$dateFin = date('d/m/Y', strtotime($facture['date_fin']));
$montantTTC = (float)($facture['montant_ttc'] ?? $facture['montant_paye'] ?? $facture['montant_total']);
$montantTotalRes = (float)$facture['montant_total'];
$estPaye = ($facture['statut_paiement'] ?? '') === 'valide' || !empty($facture['invoice_id']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Facture <?= htmlspecialchars($numeroFacture); ?> - LocaFiara</title>
  <script>
    if (localStorage.getItem('locafiara_theme') === 'dark') {
      document.documentElement.classList.add('dark');
    }
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { darkMode: 'class' };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-[#EAEDED] dark:bg-[#0B0F14] text-[#0F1111] min-h-screen py-4 sm:py-8 px-3 sm:px-4 print:bg-white print:p-0 font-sans antialiased">

  <div class="max-w-3xl mx-auto bg-white rounded-xl border border-slate-200 shadow-lg overflow-hidden print:shadow-none print:border-0 print:rounded-none">
    <!-- Bande supérieure Amazon LocaFiara -->
    <div class="h-2 bg-gradient-to-r from-[#131921] via-[#232F3E] to-[#FF9900]"></div>

    <div class="p-4 sm:p-10 space-y-6 sm:space-y-7">
      <!-- En-tête Facture -->
      <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 sm:gap-6 border-b border-slate-200 pb-5 sm:pb-6">
        <div class="flex items-start gap-3">
          <div class="bg-[#131921] text-[#FF9900] p-2.5 rounded-lg shrink-0 print:border print:border-slate-300">
            <i data-lucide="car" class="w-6 h-6"></i>
          </div>
          <div>
            <h1 class="font-bold text-xl sm:text-2xl text-[#131921] tracking-tight" style="font-family: 'Plus Jakarta Sans', sans-serif;">
              Loca<span class="text-[#FF9900]">Fiara</span>
            </h1>
            <p class="text-xs font-semibold text-slate-700 mt-0.5">Agence de Location de Véhicules</p>
            <p class="text-xs text-slate-500">Antsirabe 110 · Antananarivo, Madagascar</p>
            <p class="text-xs text-slate-500 mt-0.5">contact@locafiara.mg | +261 34 00 000 00</p>
          </div>
        </div>

        <div class="sm:text-right">
          <span class="inline-block text-[11px] font-bold uppercase tracking-widest text-[#C7511F] bg-[#FF9900]/15 px-2.5 py-0.5 rounded mb-1">
            Reçu Officiel
          </span>
          <h2 class="text-xl sm:text-2xl font-extrabold text-[#131921] tracking-tight" style="font-family: 'Plus Jakarta Sans', sans-serif;">
            FACTURE
          </h2>
          <p class="text-xs text-slate-600 mt-1">
            N° : <strong class="font-mono text-[#0F1111]"><?= htmlspecialchars($numeroFacture); ?></strong>
          </p>
          <p class="text-xs text-slate-600">
            Date d'émission : <strong class="font-mono text-[#0F1111]"><?= htmlspecialchars($dateEmission); ?></strong>
          </p>
        </div>
      </div>

      <!-- Bloc Facturé à + Détails réservation -->
      <div class="bg-slate-50 border border-slate-200 border-l-4 border-l-[#FF9900] rounded-lg p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div class="space-y-1">
          <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Facturé à :</p>
          <p class="font-bold text-base text-[#0F1111]">
            <?= htmlspecialchars($facture['client_prenom'] . ' ' . $facture['client_nom']); ?>
          </p>
          <p class="text-xs text-slate-600">
            Téléphone : <span class="font-mono font-medium text-[#0F1111]"><?= htmlspecialchars($facture['client_telephone']); ?></span>
          </p>
          <p class="text-xs text-slate-600 break-all">
            E-mail : <span class="font-medium text-[#0F1111]"><?= htmlspecialchars($facture['client_email']); ?></span>
          </p>
        </div>

        <div class="sm:text-right space-y-1">
          <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Référence location</p>
          <p class="font-mono font-bold text-sm text-[#131921]">
            Réservation #<?= (int)$facture['id']; ?>
          </p>
          <p class="text-xs text-slate-600">
            Trajet : <strong class="text-[#0F1111]"><?= htmlspecialchars($facture['ville_depart'] . ' → ' . $facture['ville_restitution']); ?></strong>
          </p>
          <?php if (!empty($facture['mode_paiement'])): ?>
            <p class="text-xs text-slate-600">
              Règlement : <strong class="uppercase text-[#0F1111]"><?= htmlspecialchars($facture['mode_paiement']); ?></strong>
              <?php if (!empty($facture['reference_transaction'])): ?>
                (<span class="font-mono"><?= htmlspecialchars($facture['reference_transaction']); ?></span>)
              <?php endif; ?>
            </p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Tableau de prestation (scroll horizontal sécurisé sur mobile) -->
      <div class="overflow-x-auto rounded-lg border border-slate-200">
        <table class="w-full text-left text-sm min-w-[460px]">
          <thead class="bg-[#131921] text-white text-xs uppercase tracking-wider">
            <tr>
              <th class="px-4 sm:px-5 py-3 sm:py-3.5 font-semibold">Description de la prestation</th>
              <th class="px-4 sm:px-5 py-3 sm:py-3.5 font-semibold">Période de location</th>
              <th class="px-4 sm:px-5 py-3 sm:py-3.5 font-semibold text-right">Montant TTC</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 bg-white">
            <tr>
              <td class="px-4 sm:px-5 py-4 space-y-1">
                <p class="font-bold text-[#0F1111]">Location de véhicule</p>
                <p class="text-xs text-slate-600">
                  Modèle : <strong class="text-[#0F1111]"><?= htmlspecialchars($facture['marque'] . ' ' . $facture['modele']); ?></strong>
                </p>
                <p class="text-xs text-slate-600">
                  Immatriculation : <span class="font-mono font-semibold text-[#0F1111]"><?= htmlspecialchars($facture['immatriculation']); ?></span>
                </p>
                <?php if (!empty($facture['driver_nom'])): ?>
                  <p class="text-xs text-slate-600">
                    Chauffeur assigné : <strong class="text-[#0F1111]"><?= htmlspecialchars($facture['driver_prenom'] . ' ' . $facture['driver_nom']); ?></strong>
                  </p>
                <?php endif; ?>
              </td>
              <td class="px-4 sm:px-5 py-4 text-xs text-slate-700 font-mono align-top whitespace-nowrap">
                Du <?= htmlspecialchars($dateDebut); ?><br>
                au <?= htmlspecialchars($dateFin); ?>
              </td>
              <td class="px-4 sm:px-5 py-4 text-right font-mono font-bold text-base text-[#0F1111] align-top whitespace-nowrap">
                <?= number_format($montantTTC, 0, ',', ' '); ?> Ar
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Récapitulatif Total & Statut -->
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4 pt-2">
        <div class="text-xs text-slate-500">
          <?php if ($montantTTC < $montantTotalRes): ?>
            <p>Montant total du contrat : <strong class="font-mono text-slate-700"><?= number_format($montantTotalRes, 0, ',', ' '); ?> Ar</strong></p>
            <p>Reste à solder à l'agence : <strong class="font-mono text-[#C7511F]"><?= number_format($montantTotalRes - $montantTTC, 0, ',', ' '); ?> Ar</strong></p>
          <?php endif; ?>
        </div>

        <div class="w-full sm:w-auto sm:min-w-[280px] bg-slate-50 border border-slate-200 rounded-lg p-4 text-right space-y-1.5">
          <div class="flex items-center justify-between gap-4">
            <span class="text-sm font-medium text-slate-600">Total payé TTC :</span>
            <span class="font-mono text-lg sm:text-xl font-extrabold text-[#131921]">
              <?= number_format($montantTTC, 0, ',', ' '); ?> Ar
            </span>
          </div>
          <div class="flex items-center justify-end gap-1.5 text-xs font-extrabold tracking-wide <?= $estPaye ? 'text-[#067D62]' : 'text-[#C7511F]'; ?>">
            <i data-lucide="<?= $estPaye ? 'check-circle-2' : 'clock'; ?>" class="w-4 h-4"></i>
            <span>Statut : <?= $estPaye ? 'PAYÉ ET VALIDÉ' : 'EN ATTENTE DE VALIDATION'; ?></span>
          </div>
        </div>
      </div>

      <!-- Pied de facture -->
      <div class="border-t border-dashed border-slate-300 pt-5 text-center space-y-1">
        <p class="text-xs font-medium text-slate-700">Merci pour votre confiance. Bon voyage avec LocaFiara !</p>
        <p class="text-[11px] text-slate-400">Cette facture fait office de reçu officiel de paiement.</p>
      </div>

      <!-- Actions écran (masquées à l'impression) -->
      <div class="print:hidden flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center justify-center gap-3 pt-2">
        <button type="button" onclick="window.print()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#067D62] hover:bg-emerald-700 text-white px-5 py-2.5 rounded-md text-sm font-bold shadow-sm transition-colors cursor-pointer">
          <i data-lucide="printer" class="w-4 h-4"></i>
          <span>Télécharger / Imprimer en PDF</span>
        </button>
        <a href="mes_reservations.php" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-slate-200 hover:bg-slate-300 text-[#0F1111] px-5 py-2.5 rounded-md text-sm font-semibold transition-colors">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span>Retour à mes réservations</span>
        </a>
      </div>
    </div>
  </div>

  <script>
    if (typeof lucide !== 'undefined') {
      lucide.createIcons();
    }
  </script>
</body>
</html>