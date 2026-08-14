import './stimulus_bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './styles/app.css';

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');

document.addEventListener('click', (event) => {
    const button = event.target.closest('.password-toggle');

    if (!button) {
        return;
    }

    const targetId = button.dataset.passwordTarget;
    const input = document.getElementById(targetId);

    if (!input) {
        return;
    }

    const passwordIsVisible = input.type === 'text';

    input.type = passwordIsVisible ? 'password' : 'text';

    button.textContent = passwordIsVisible ? '👁' : '🙈';

    button.setAttribute(
        'aria-label',
        passwordIsVisible
            ? 'Afficher le mot de passe'
            : 'Masquer le mot de passe'
    );
});