<?php
/**
 * Fichier : admin_paiements.php
 * Rôle : Vérification des transactions Mobile Money et émission automatique de facture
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_id'], $_POST['action'])) {
    $paymentId = intval($_POST['payment_id']);
    $action = $_POST['action'];

    $stmtP = $pdo->prepare("
        SELECT p.*, r.date_debut, r.date_fin, r.montant_total, r.ville_depart, r.ville_restitution,
               u.nom AS client_nom, u.prenom AS client_prenom, u.email AS client_email,
               v.marque, v.modele, v.immatriculation
        FROM payments p
        JOIN reservations r ON p.reservation_id = r.id
        JOIN users u ON r.user_id = u.id
        JOIN vehicles v ON r.vehicle_id = v.id
        WHERE p.id = ?
    ");
    $stmtP->execute([$paymentId]);
    $payRow = $stmtP->fetch(PDO::FETCH_ASSOC);

    if ($payRow) {
        $nomClient = trim($payRow['client_prenom'] . ' ' . $payRow['client_nom']);
        $vehiculeNom = $payRow['marque'] . ' ' . $payRow['modele'] . ' (' . $payRow['immatriculation'] . ')';
        $montantFormat = number_format((float)$payRow['montant'], 0, ',', ' ') . ' Ar';

        if ($action === 'valider') {
            $pdo->prepare("UPDATE payments SET statut_paiement = 'valide' WHERE id = ?")->execute([$paymentId]);
            $pdo->prepare("UPDATE reservations SET statut_reservation = 'confirmee' WHERE id = ?")->execute([$payRow['reservation_id']]);

            // Créer ou récupérer la facture officielle
            $checkInv = $pdo->prepare("SELECT id, numero_facture FROM invoices WHERE reservation_id = ?");
            $checkInv->execute([$payRow['reservation_id']]);
            $existingInv = $checkInv->fetch(PDO::FETCH_ASSOC);

            if ($existingInv) {
                $numFact = $existingInv['numero_facture'];
            } else {
                $numFact = 'FACT-' . date('Y') . '-' . str_pad((int)$payRow['reservation_id'], 4, '0', STR_PAD_LEFT);
                $pdo->prepare("INSERT INTO invoices (reservation_id, numero_facture, date_emission, montant_ttc) VALUES (?, ?, NOW(), ?)")
                    ->execute([$payRow['reservation_id'], $numFact, $payRow['montant']]);
            }

            // Envoi de l'e-mail de confirmation via config/mail.php (PHPMailer + libs/)
            $mailSent = false;
            if (function_exists('envoyerMailLocaFiara') && !empty($payRow['client_email'])) {
                $sujet = "Paiement validé & Facture " . $numFact . " - LocaFiara";
                $messageHtml = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;'>
                  <div style='background-color: #131921; color: #ffffff; padding: 20px 24px;'>
                    <h2 style='margin: 0; font-size: 20px;'>Loca<span style='color: #FF9900;'>Fiara</span> Madagascar</h2>
                    <p style='margin: 4px 0 0; font-size: 12px; color: #cbd5e1;'>Confirmation officielle de paiement</p>
                  </div>
                  <div style='padding: 24px; color: #0F1111; line-height: 1.6; font-size: 14px;'>
                    <p>Bonjour <strong>" . htmlspecialchars($nomClient) . "</strong>,</p>
                    <p>Bonne nouvelle ! Votre paiement Mobile Money a été vérifié et <strong>validé</strong> par notre équipe.</p>
                    <div style='background-color: #f8fafc; border-left: 4px solid #FF9900; padding: 14px 16px; margin: 18px 0; border-radius: 4px;'>
                      <p style='margin: 4px 0;'><strong>Facture N° :</strong> " . htmlspecialchars($numFact) . "</p>
                      <p style='margin: 4px 0;'><strong>Réservation :</strong> #" . (int)$payRow['reservation_id'] . "</p>
                      <p style='margin: 4px 0;'><strong>Véhicule :</strong> " . htmlspecialchars($vehiculeNom) . "</p>
                      <p style='margin: 4px 0;'><strong>Période :</strong> Du " . htmlspecialchars($payRow['date_debut']) . " au " . htmlspecialchars($payRow['date_fin']) . "</p>
                      <p style='margin: 4px 0;'><strong>Montant validé :</strong> " . htmlspecialchars($montantFormat) . " (Réf. " . htmlspecialchars($payRow['reference_transaction']) . ")</p>
                    </div>
                    <p>Votre réservation est désormais <strong>confirmée</strong>. Vous pouvez consulter et imprimer votre facture PDF à tout moment depuis votre espace <strong>Mes Réservations</strong>.</p>
                    <p style='margin-top: 20px;'>Merci pour votre confiance et bon voyage !<br><strong>L'équipe LocaFiara Madagascar</strong></p>
                  </div>
                </div>";
                $mailSent = envoyerMailLocaFiara($payRow['client_email'], $nomClient, $sujet, $messageHtml);
            }

            header("Location: admin_paiements.php?msg=validated&mail=" . ($mailSent ? 'ok' : 'err'));
            exit();
        } elseif ($action === 'refuser') {
            $pdo->prepare("UPDATE payments SET statut_paiement = 'refuse' WHERE id = ?")->execute([$paymentId]);

            $mailSent = false;
            if (function_exists('envoyerMailLocaFiara') && !empty($payRow['client_email'])) {
                $sujet = "Paiement non validé (Réservation #" . (int)$payRow['reservation_id'] . ") - LocaFiara";
                $messageHtml = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;'>
                  <div style='background-color: #131921; color: #ffffff; padding: 20px 24px;'>
                    <h2 style='margin: 0; font-size: 20px;'>Loca<span style='color: #FF9900;'>Fiara</span> Madagascar</h2>
                  </div>
                  <div style='padding: 24px; color: #0F1111; line-height: 1.6; font-size: 14px;'>
                    <p>Bonjour <strong>" . htmlspecialchars($nomClient) . "</strong>,</p>
                    <p>Nous n'avons pas pu valider votre référence de paiement <strong>" . htmlspecialchars($payRow['reference_transaction']) . "</strong> (" . htmlspecialchars($montantFormat) . ") pour la réservation <strong>#" . (int)$payRow['reservation_id'] . "</strong>.</p>
                    <p>Merci de vérifier votre SMS de transfert Mobile Money et de soumettre à nouveau la référence depuis votre espace <strong>Mes Réservations</strong>.</p>
                    <p style='margin-top: 20px;'>Cordialement,<br><strong>L'équipe LocaFiara Madagascar</strong></p>
                  </div>
                </div>";
                $mailSent = envoyerMailLocaFiara($payRow['client_email'], $nomClient, $sujet, $messageHtml);
            }

            header("Location: admin_paiements.php?msg=refused&mail=" . ($mailSent ? 'ok' : 'err'));
            exit();
        }
    }
}

require_once 'includes/admin_header.php';

$payments = $pdo->query("
    SELECT p.*, r.user_id, u.nom AS client_nom, u.prenom AS client_prenom,
           v.marque, v.modele, i.id AS invoice_id
    FROM payments p
    JOIN reservations r ON p.reservation_id = r.id
    JOIN users u ON r.user_id = u.id
    JOIN vehicles v ON r.vehicle_id = v.id
    LEFT JOIN invoices i ON i.reservation_id = r.id
    ORDER BY FIELD(p.statut_paiement, 'en_attente', 'valide', 'refuse'), p.date_paiement DESC
")->fetchAll(PDO::FETCH_ASSOC);

$pendingCount = count(array_filter($payments, fn($p) => $p['statut_paiement'] === 'en_attente'));
$validatedTotal = array_sum(array_map(fn($p) => $p['statut_paiement'] === 'valide' ? (float)$p['montant'] : 0, $payments));
$refusedCount = count(array_filter($payments, fn($p) => $p['statut_paiement'] === 'refuse'));
?>

<main class="flex-1 max-w-[1440px] w-full mx-auto px-4 py-8 space-y-6">
  <div>
    <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-[#0F1111] dark:text-white">
      Validation des paiements
    </h1>
    <p class="text-sm text-[#565959] dark:text-slate-400 mt-1">
      Vérifiez les références SMS Mobile Money. La validation confirme la réservation, émet la facture et envoie l'e-mail au client.
    </p>
  </div>

  <?php if (isset($_GET['msg'])): ?>
    <?php $mailStatus = $_GET['mail'] ?? ''; ?>
    <?php if ($_GET['msg'] === 'validated'): ?>
      <div class="p-3.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold flex items-center gap-2">
        <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
        <span>
          Paiement validé : réservation confirmée et facture officielle générée<?= $mailStatus === 'ok' ? ' — E-mail de confirmation envoyé au client !' : ($mailStatus === 'err' ? ' (attention : envoi e-mail SMTP échoué, vérifiez votre connexion ou config/mail.php).' : '.'); ?>
        </span>
      </div>
    <?php elseif ($_GET['msg'] === 'refused'): ?>
      <div class="p-3.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs font-semibold flex items-center gap-2">
        <i data-lucide="x-circle" class="w-4 h-4 shrink-0"></i>
        <span>
          Paiement marqué comme refusé<?= $mailStatus === 'ok' ? ' et client notifié par e-mail.' : '.'; ?>
        </span>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Mini KPIs -->
  <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white dark:bg-[#161B22] p-4 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm">
      <p class="text-xs text-[#565959] dark:text-slate-400">En attente de validation</p>
      <p class="font-mono text-2xl font-extrabold text-[#C7511F] dark:text-[#FF9900] mt-1"><?= $pendingCount; ?></p>
    </div>
    <div class="bg-white dark:bg-[#161B22] p-4 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm">
      <p class="text-xs text-[#565959] dark:text-slate-400">Total encaissé validé</p>
      <p class="font-mono text-2xl font-extrabold text-[#067D62] dark:text-emerald-400 mt-1"><?= number_format($validatedTotal, 0, ',', ' '); ?> Ar</p>
    </div>
    <div class="bg-white dark:bg-[#161B22] p-4 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm">
      <p class="text-xs text-[#565959] dark:text-slate-400">Transactions refusées</p>
      <p class="font-mono text-2xl font-extrabold text-red-600 dark:text-red-400 mt-1"><?= $refusedCount; ?></p>
    </div>
  </section>

  <!-- Vue Cartes Mobile Paiements (< md) -->
  <div class="md:hidden space-y-3">
    <?php foreach ($payments as $p): ?>
      <?php
        $modeLower = strtolower((string)$p['mode_paiement']);
        $opBadge = str_contains($modeLower, 'orange')
            ? 'bg-orange-100 text-orange-800 dark:bg-orange-950/60 dark:text-orange-300'
            : (str_contains($modeLower, 'airtel')
                ? 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300'
                : 'bg-yellow-100 text-yellow-900 dark:bg-yellow-950/60 dark:text-yellow-300');
      ?>
      <div class="bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 p-4 shadow-sm space-y-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <span class="font-mono font-bold text-xs text-slate-500">Rés. #<?= (int)$p['reservation_id']; ?></span>
            <h3 class="font-bold text-sm text-[#0F1111] dark:text-white"><?= htmlspecialchars($p['client_prenom'] . ' ' . $p['client_nom']); ?></h3>
            <p class="text-xs text-slate-500"><?= htmlspecialchars($p['marque'] . ' ' . $p['modele']); ?></p>
          </div>
          <div class="text-right">
            <p class="font-mono font-bold text-sm text-[#0F1111] dark:text-white"><?= number_format((float)$p['montant'], 0, ',', ' '); ?> Ar</p>
            <span class="inline-block mt-1 px-2 py-0.5 rounded text-[11px] font-bold uppercase <?= $opBadge; ?>">
              <?= htmlspecialchars($p['mode_paiement']); ?>
            </span>
          </div>
        </div>

        <div class="text-xs text-slate-600 dark:text-slate-300 flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
          <div>
            <span class="text-slate-500">Réf :</span>
            <strong class="font-mono text-[#0F1111] dark:text-white"><?= htmlspecialchars($p['reference_transaction']); ?></strong>
          </div>
          <span><?= ($p['type_paiement'] ?? '') === 'acompte_50' ? 'Acompte 50 %' : 'Total 100 %'; ?></span>
        </div>

        <div class="pt-1">
          <?php if ($p['statut_paiement'] === 'en_attente'): ?>
            <form method="POST" action="admin_paiements.php" class="grid grid-cols-2 gap-2">
              <input type="hidden" name="payment_id" value="<?= (int)$p['id']; ?>">
              <button type="submit" name="action" value="valider" class="inline-flex items-center justify-center gap-1 bg-[#067D62] hover:bg-emerald-700 text-white text-xs font-bold px-3 py-2 rounded cursor-pointer">
                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                <span>Valider</span>
              </button>
              <button type="submit" name="action" value="refuser" class="inline-flex items-center justify-center gap-1 bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-3 py-2 rounded cursor-pointer">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                <span>Refuser</span>
              </button>
            </form>
          <?php elseif ($p['statut_paiement'] === 'valide'): ?>
            <div class="flex items-center justify-between gap-2">
              <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded border text-xs font-semibold bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i> Validé
              </span>
              <?php if (!empty($p['invoice_id'])): ?>
                <a href="telecharger_facture.php?reservation_id=<?= (int)$p['reservation_id']; ?>" target="_blank" class="text-xs font-semibold text-[#007185] dark:text-sky-400 hover:underline inline-flex items-center gap-1">
                  <i data-lucide="file-text" class="w-3.5 h-3.5"></i> Voir la facture
                </a>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded border text-xs font-semibold bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800">
              <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> Refusé
            </span>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Tableau des paiements Desktop (>= md) -->
  <div class="hidden md:block bg-white dark:bg-[#161B22] rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-[#F0F2F2] dark:bg-slate-800/80 text-xs uppercase tracking-wider text-[#565959] dark:text-slate-300 border-b border-slate-200 dark:border-slate-700">
        <tr>
          <th class="px-4 py-3.5">Réservation</th>
          <th class="px-4 py-3.5">Client &amp; Véhicule</th>
          <th class="px-4 py-3.5">Opérateur &amp; Type</th>
          <th class="px-4 py-3.5">Référence SMS</th>
          <th class="px-4 py-3.5">Montant</th>
          <th class="px-4 py-3.5">Décision</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
        <?php foreach ($payments as $p): ?>
          <?php
            $modeLower = strtolower((string)$p['mode_paiement']);
            $opBadge = str_contains($modeLower, 'orange')
                ? 'bg-orange-100 text-orange-800 dark:bg-orange-950/60 dark:text-orange-300'
                : (str_contains($modeLower, 'airtel')
                    ? 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300'
                    : 'bg-yellow-100 text-yellow-900 dark:bg-yellow-950/60 dark:text-yellow-300');
          ?>
          <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
            <td class="px-4 py-3.5 font-mono font-bold text-[#0F1111] dark:text-white">
              #<?= (int)$p['reservation_id']; ?>
            </td>
            <td class="px-4 py-3.5">
              <p class="font-semibold text-[#0F1111] dark:text-white"><?= htmlspecialchars($p['client_prenom'] . ' ' . $p['client_nom']); ?></p>
              <p class="text-xs text-slate-500"><?= htmlspecialchars($p['marque'] . ' ' . $p['modele']); ?></p>
            </td>
            <td class="px-4 py-3.5">
              <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold uppercase <?= $opBadge; ?>">
                <?= htmlspecialchars($p['mode_paiement']); ?>
              </span>
              <p class="text-xs text-slate-500 mt-1">
                <?= ($p['type_paiement'] ?? '') === 'acompte_50' ? 'Acompte 50 %' : 'Total 100 %'; ?>
              </p>
            </td>
            <td class="px-4 py-3.5">
              <p class="font-mono font-bold text-[#0F1111] dark:text-white"><?= htmlspecialchars($p['reference_transaction']); ?></p>
              <p class="text-[11px] text-slate-500 font-mono"><?= htmlspecialchars($p['date_paiement']); ?></p>
            </td>
            <td class="px-4 py-3.5 font-mono font-bold text-[#0F1111] dark:text-white whitespace-nowrap">
              <?= number_format((float)$p['montant'], 0, ',', ' '); ?> Ar
            </td>
            <td class="px-4 py-3.5">
              <?php if ($p['statut_paiement'] === 'en_attente'): ?>
                <form method="POST" action="admin_paiements.php" class="flex items-center gap-2">
                  <input type="hidden" name="payment_id" value="<?= (int)$p['id']; ?>">
                  <button type="submit" name="action" value="valider" class="inline-flex items-center gap-1 bg-[#067D62] hover:bg-emerald-700 text-white text-xs font-bold px-3 py-1.5 rounded transition-colors cursor-pointer">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Valider</span>
                  </button>
                  <button type="submit" name="action" value="refuser" class="inline-flex items-center gap-1 bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-3 py-1.5 rounded transition-colors cursor-pointer">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    <span>Refuser</span>
                  </button>
                </form>
              <?php elseif ($p['statut_paiement'] === 'valide'): ?>
                <div class="flex flex-wrap items-center gap-2">
                  <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded border text-xs font-semibold bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i> Validé
                  </span>
                  <?php if (!empty($p['invoice_id'])): ?>
                    <a href="telecharger_facture.php?reservation_id=<?= (int)$p['reservation_id']; ?>" target="_blank" class="text-xs font-semibold text-[#007185] dark:text-sky-400 hover:underline inline-flex items-center gap-1">
                      <i data-lucide="file-text" class="w-3.5 h-3.5"></i> Facture
                    </a>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded border text-xs font-semibold bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800">
                  <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> Refusé
                </span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>