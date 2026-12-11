// Menu : signale la rubrique en cours.
document.querySelectorAll('header nav a').forEach((lien) => {
	const adresse = lien.getAttribute('href');
	const ici = window.location.pathname;
	if (ici === adresse || (adresse !== '/' && ici.startsWith(adresse + '/') && ici !== '/customers/create')) {
		lien.setAttribute('aria-current', 'page');
	}
});

// Commande : ajoute une ligne vide en copiant la dernière.
document.getElementById('ajouter-ligne')?.addEventListener('click', () => {
	const lignes = document.getElementById('lignes');
	const copie = lignes.lastElementChild.cloneNode(true);
	copie.querySelector('select').value = '';
	copie.querySelector('input').value = '1';
	lignes.appendChild(copie);
});

// Listes : la recherche part 400 ms après la dernière frappe, un filtre part dès qu'il change.
// Seuls les résultats sont remplacés (le champ garde le curseur) et l'adresse est mise à jour.
// Seulement sur les listes : le formulaire du tableau de bord se valide normalement.
const filtres = document.getElementById('resultats') && document.querySelector('form.filtres');
if (filtres) {
	let attente;
	let requete;

	const chercher = async () => {
		clearTimeout(attente);
		requete?.abort();
		requete = new AbortController();
		const params = new URLSearchParams(new FormData(filtres));
		[...params].forEach(([nom, valeur]) => { if (valeur === '') params.delete(nom); });
		const url = `${filtres.getAttribute('action')}?${params}`;

		document.getElementById('resultats').setAttribute('aria-busy', 'true');

		try {
			const reponse = await fetch(url, { signal: requete.signal });
			const page = new DOMParser().parseFromString(await reponse.text(), 'text/html');
			const resultats = page.getElementById('resultats');
			// Session expirée ou erreur : on laisse le navigateur afficher la vraie page
			if (!resultats) { window.location = url; return; }
			document.getElementById('resultats').replaceWith(resultats);
			history.replaceState(null, '', url);
		} catch (erreur) {
			if (erreur.name !== 'AbortError') window.location = url;
		}
	};

	filtres.addEventListener('input', (event) => {
		if (event.target.type !== 'search') return;
		clearTimeout(attente);
		attente = setTimeout(chercher, 400);
	});
	filtres.addEventListener('change', (event) => {
		if (event.target.type !== 'search') chercher();
	});
	filtres.addEventListener('submit', (event) => {
		event.preventDefault();
		chercher();
	});
}

// Retour après une action : le bouton se désactive et indique que l'envoi est en cours.
document.addEventListener('submit', (event) => {
	const bouton = event.target.querySelector('button[type="submit"]');
	// Une recherche traitée sans recharger la page ne bloque pas le bouton
	if (!bouton || event.defaultPrevented) return;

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
