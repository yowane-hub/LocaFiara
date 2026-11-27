<?php
/**
 * Fichier : register.php
 * Rôle : Permettre à un nouvel utilisateur de créer son compte.
 */
session_start();
require_once 'config/db.php';

$message_erreur = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($nom) || empty($prenom) || empty($email) || empty($telephone) || empty($password)) {
        $message_erreur = "Tous les champs sont obligatoires.";
    } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $message_erreur = "Le mot de passe doit contenir au moins 8 caractères, une lettre majuscule et un chiffre.";
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $message_erreur = "Cet email est déjà utilisé.";
        } else {
            // Hachage sécurisé du mot de passe
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insertion en base avec le rôle par défaut 'client'
            $sql = "INSERT INTO users (nom, prenom, email, telephone, password, role) VALUES (?, ?, ?, ?, ?, 'client')";
            $stmt = $pdo->prepare($sql);

            if ($stmt->execute([$nom, $prenom, $email, $telephone, $hashed_password])) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $message_erreur = "Une erreur est survenue lors de l'inscription.";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<main class="flex-1 max-w-md w-full mx-auto px-4 py-6 sm:py-10">
  <div class="bg-white dark:bg-[#161B22] p-5 sm:p-7 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm">
    <h1 class="font-display text-xl sm:text-2xl font-bold mb-1">Créer un compte LocaFiara</h1>
    <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">Inscrivez-vous en quelques secondes pour réserver votre véhicule.</p>

    <?php if (!empty($message_erreur)): ?>
      <div class="mb-4 p-3.5 rounded-md bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-xs font-medium flex items-start gap-2">
        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
        <span><?= htmlspecialchars($message_erreur); ?></span>
      </div>
    <?php endif; ?>

    <form action="register.php" method="POST" class="space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="nom" class="block text-xs font-semibold mb-1">Nom</label>
          <input type="text" name="nom" id="nom" required placeholder="Ex: Rakoto"
            value="<?= htmlspecialchars($_POST['nom'] ?? ''); ?>"
            class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
        </div>
        <div>
          <label for="prenom" class="block text-xs font-semibold mb-1">Prénom</label>
          <input type="text" name="prenom" id="prenom" required placeholder="Ex: Jean"
            value="<?= htmlspecialchars($_POST['prenom'] ?? ''); ?>"
            class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
        </div>
      </div>

      <div>
        <label for="email" class="block text-xs font-semibold mb-1">Adresse email</label>
        <input type="email" name="email" id="email" required placeholder="nom@exemple.com"
          value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>"
          class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
      </div>

      <div>
        <label for="telephone" class="block text-xs font-semibold mb-1">Numéro de téléphone</label>
        <input type="text" name="telephone" id="telephone" required placeholder="Ex: 034 00 000 00"
          value="<?= htmlspecialchars($_POST['telephone'] ?? ''); ?>"
          class="w-full px-3 py-2 text-sm rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-[#FF9900] focus:outline-none">
      </div>

      <div>
        <label for="password" class="block text-xs font-semibold mb-1">
          Mot de passe <span class="font-normal text-slate-500">(8+ car., 1 majuscule, 1 chiffre)</span>
        </label>
        <div class="relative">
          <input type="password" name="password" id="password" required placeholder="••••••••"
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
        S'inscrire
      </button>
    </form>

    <p class="text-xs text-slate-500 dark:text-slate-400 mt-6 pt-4 border-t border-slate-200 dark:border-slate-800 text-center">
      Vous avez déjà un compte ? <a href="login.php" class="text-[#007185] dark:text-[#FF9900] hover:underline font-semibold">Se connecter</a>
    </p>
  </div>
</main>

<!-- Même script JS réutilisable pour l'œil -->
<script src="assets/js/login.js" defer></script>

<?php require_once 'includes/footer.php'; ?>