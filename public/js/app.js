// Commande : ajoute une ligne vide en copiant la dernière.
document.getElementById('ajouter-ligne')?.addEventListener('click', () => {
	const lignes = document.getElementById('lignes');
	const copie = lignes.lastElementChild.cloneNode(true);
	copie.querySelector('select').value = '';
	copie.querySelector('input').value = '1';
	lignes.appendChild(copie);
});

// Retour après une action : le bouton se désactive et indique que l'envoi est en cours.
document.addEventListener('submit', (event) => {
	const bouton = event.target.querySelector('button[type="submit"]');
	if (!bouton) return;

	bouton.dataset.libelle = bouton.textContent;
	bouton.textContent = 'Envoi en cours…';
	bouton.setAttribute('aria-busy', 'true');
	bouton.disabled = true;
});

// Retour arrière du navigateur : la page peut être restaurée avec le bouton encore désactivé.
window.addEventListener('pageshow', () => {
	document.querySelectorAll('button[aria-busy="true"]').forEach((bouton) => {
		bouton.textContent = bouton.dataset.libelle;
		bouton.removeAttribute('aria-busy');
		bouton.disabled = false;
	});
});
