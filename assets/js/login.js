/**
 * Fichier : assets/js/login.js
 * Rôle    : Afficher ou masquer le mot de passe et mettre à jour l'icône d'œil.
 */
document.addEventListener('DOMContentLoaded', function () {
    const passwordInput = document.getElementById('password'); //champ de mdp 
    const togglePasswordBtn = document.getElementById('togglePassword'); //btn d'affichage masquage
    const eyeIcon = document.getElementById('eyeIcon');// Balise SVG de l'icône d'œil

    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', function () {
            // Basculer le type de l'input
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            x
            if (type === 'text') {
                // Œil barré (le mot de passe est visible, un clic le cachera)
                eyeIcon.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                `;
            } else {
                // Œil normal (le mot de passe est caché, un clic l'affichera)
                eyeIcon.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                `;
            }
        });
    }
});