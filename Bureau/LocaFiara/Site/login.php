<?php
/**
 * Fichier : login.php
 * Rôle : Connexion utilisateur/admin + récupération de mot de passe par téléphone.
 */
session_start();
require_once 'config/db.php';

$message_erreur = "";
$message_succes = "";
$mot_de_passe_recupere = "";
$afficher_recup = isset($_POST['action_recup']) || isset($_GET['forgot']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['registered'])) {
    $message_succes = "Votre compte a été créé avec succès ! Vous pouvez maintenant vous connecter.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'forgot_password') {
        $afficher_recup = true;
        $telephone = trim($_POST['telephone'] ?? '');

        if (empty($telephone)) {
            $message_erreur = "Veuillez saisir votre numéro de téléphone.";
        } else {
            $stmt = $pdo->prepare("SELECT id, prenom FROM users WHERE telephone = ?");
            $stmt->execute([$telephone]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $nouveau_mdp = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789'), 0, 8);
                $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);

                $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->execute([$hash, $user['id']]);

                $mot_de_passe_recupere = $nouveau_mdp;
                $message_succes = "Nouveau mot de passe généré pour " . htmlspecialchars($user['prenom']) . " :";
                if (empty($_POST['prenom'])) {
                    $_POST['prenom'] = $user['prenom'];
                }
            } else {
                $message_erreur = "Aucun compte trouvé avec ce numéro de téléphone.";
            }
        }
    } else {
        $prenom = trim($_POST['prenom'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($prenom) || empty($password)) {
            $message_erreur = "Tous les champs sont obligatoires.";
        } else {
            // Amélioration : fetchAll gère aussi le cas où plusieurs comptes partagent le même prénom
            $sql = "SELECT * FROM users WHERE prenom = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$prenom]);
            $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $user_connecte = null;
            foreach ($candidates as $candidate) {
                if (password_verify($password, $candidate['password']) || $password === $candidate['password']) {
                    $user_connecte = $candidate;
                    break;
                }
            }

            if ($user_connecte) {
                $_SESSION['user_id'] = $user_connecte['id'];
                $_SESSION['user_nom'] = $user_connecte['nom'];
                $_SESSION['user_prenom'] = $user_connecte['prenom'];
                $_SESSION['user_email'] = $user_connecte['email'];
                $_SESSION['role'] = $user_connecte['role'];

                if ($user_connecte['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit();
            } else {
                $message_erreur = "Prénom ou mot de passe incorrect.";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<main class="flex-1 max-w-md w-full mx-auto px-4 py-6 sm:py-12">
  <div class="bg-white dark:bg-[#161B22] p-5 sm:p-7 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm">
    <h1 class="font-display text-xl sm:text-2xl font-bold mb-1">Se connecter</h1>
    <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">Accédez à votre espace LocaFiara pour gérer vos réservations.</p>

    <?php if (!empty($message_erreur)): ?>
      <div class="mb-4 p-3.5 rounded-md bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-xs font-medium flex items-start gap-2">
        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
        <span><?= htmlspecialchars($message_erreur); ?></span>
      </div>
    <?php endif; ?>

    <?php if (!empty($message_succes)): ?>
      <div class="mb-4 p-3.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-medium space-y-2">
        <div class="flex items-start gap-2">
          <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0 mt-0.5"></i>
          <span><?= $message_succes; ?></span>
        </div>
        <?php if (!empty($mot_de_passe_recupere)): ?>
          <div class="bg-white dark:bg-slate-900 border border-emerald-300 dark:border-emerald-700 rounded px-3 py-2 font-mono font-bold text-sm text-center tracking-wider select-all">
            <?= htmlspecialchars($mot_de_passe_recupere); ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <form action="login.php" method="POST" class="space-y-4">
      <input type="hidden" name="action" value="login">

      <div>
        <label for="prenom" class="block text-xs font-semibold mb-1">Prénom</label>
        <input type="text" id="prenom" name="prenom" required placeholder="Ex: Jean"
          value="<?= htmlspecialchars($_POST['prenom'] ?? ''); ?>"
          class="w-full px-3 py-2.5 sm:py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
      </div>

      <div>
        <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
          <label for="password" class="block text-xs font-semibold">Mot de passe</label>
          <button type="button" id="openForgotBtn" class="text-xs text-[#007185] dark:text-[#FF9900] hover:underline font-medium">
            J'ai oublié mon mot de passe
          </button>
        </div>
        <div class="relative">
          <input type="password" id="password" name="password" required placeholder="••••••••"
            value="<?= htmlspecialchars($mot_de_passe_recupere); ?>"
            class="w-full px-3 py-2 pr-10 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
          <button type="button" id="togglePassword" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" aria-label="Afficher ou masquer le mot de passe">
            <svg id="eyeIcon" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
          </button>
        </div>
      </div>

      <button type="submit" class="w-full bg-[#FFD814] hover:bg-[#F7CA00] text-[#0F1111] font-semibold py-2.5 rounded-md text-sm transition-colors cursor-pointer">
        Se connecter
      </button>
    </form>

    <!-- Formulaire de récupération par téléphone -->
    <div id="forgotBox" class="<?= $afficher_recup ? 'block' : 'hidden'; ?> mt-6 pt-5 border-t border-slate-200 dark:border-slate-800">
      <h2 class="font-display text-sm font-bold mb-1">Récupération par téléphone</h2>
      <p class="text-xs text-slate-500 dark:text-slate-400 mb-3">
        Entrez votre numéro de téléphone enregistré pour générer et afficher votre nouveau mot de passe.
      </p>
      <form action="login.php" method="POST" class="space-y-3">
        <input type="hidden" name="action" value="forgot_password">
        <div>
          <label for="telephone" class="block text-xs font-semibold mb-1">Numéro de téléphone</label>
          <input type="tel" id="telephone" name="telephone" required placeholder="Ex: 0321473738"
            value="<?= htmlspecialchars($_POST['telephone'] ?? ''); ?>"
            class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
        </div>
        <button type="submit" class="w-full bg-[#232F3E] hover:bg-[#131921] text-white font-semibold py-2.5 rounded-md text-xs transition-colors cursor-pointer">
          Afficher mon mot de passe
        </button>
      </form>
    </div>

    <p class="text-xs text-slate-500 dark:text-slate-400 mt-6 pt-4 border-t border-slate-200 dark:border-slate-800 text-center">
      Nouveau sur LocaFiara ? <a href="register.php" class="text-[#007185] dark:text-[#FF9900] hover:underline font-semibold">Créer un compte client</a>
    </p>
  </div>
</main>

<script src="assets/js/login.js" defer></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const openBtn = document.getElementById('openForgotBtn');
    const forgotBox = document.getElementById('forgotBox');
    if (openBtn && forgotBox) {
      openBtn.addEventListener('click', function () {
        forgotBox.classList.toggle('hidden');
        if (!forgotBox.classList.contains('hidden')) {
          const telInput = document.getElementById('telephone');
          if (telInput) telInput.focus();
        }
      });
    }
  });
</script>

<?php require_once 'includes/footer.php'; ?>