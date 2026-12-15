// Textes de l'interface (langue de la personne) : donnés par le serveur dans les attributs data- de la balise <script>.
const textes = document.currentScript?.dataset ?? {};
const texte = (cle, repli) => textes[cle] || repli;

// ---------------------------------------------------------------------------------------------
// Éléments propres à une page. Appelé au chargement, puis après chaque envoi de formulaire
// qui remplace la page (voir « Envoi des formulaires » plus bas).
// ---------------------------------------------------------------------------------------------
function initialiserPage() {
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
}
initialiserPage();

// ---------------------------------------------------------------------------------------------
// État de la connexion : un bandeau prévient quand le navigateur passe hors ligne, puis en ligne.
// ---------------------------------------------------------------------------------------------
let masquerBandeau;

function bandeau(message, type) {
	let zone = document.getElementById('etat-connexion');
	if (!zone) {
		zone = document.createElement('div');
		zone.id = 'etat-connexion';
		zone.setAttribute('role', 'status');
		document.body.appendChild(zone);
	}
	clearTimeout(masquerBandeau);
	zone.className = type;
	zone.textContent = (type === 'hors-ligne' ? '⚠ ' : '✔ ') + message;
	zone.hidden = false;
	if (type === 'en-ligne') {
		masquerBandeau = setTimeout(() => { zone.hidden = true; }, 5000);
	}
}

window.addEventListener('offline', () => bandeau(texte('horsLigneBandeau', 'Vous êtes hors ligne.'), 'hors-ligne'));
window.addEventListener('online', () => bandeau(texte('retabli', 'Connexion rétablie.'), 'en-ligne'));
if (!navigator.onLine) {
	bandeau(texte('horsLigneBandeau', 'Vous êtes hors ligne.'), 'hors-ligne');
}

// ---------------------------------------------------------------------------------------------
// Envoi des formulaires (POST) sans quitter la page.
// Si le réseau manque, la page reste telle quelle : la saisie est conservée, un message explique
// et un bouton permet de réessayer. Si l'envoi aboutit, la réponse du serveur remplace la page,
// exactement comme une navigation normale (le message « succès » n'est lu qu'une fois, ici).
// Un nouvel essai ne crée pas de doublon : le jeton du formulaire ne sert qu'une fois, côté serveur.
// ---------------------------------------------------------------------------------------------
const DELAI_MAX_MS = 20000;

function afficherReponse(html, adresse) {
	const page = new DOMParser().parseFromString(html, 'text/html');
	if (!page.body) { window.location = adresse; return; }

	page.body.querySelectorAll('script').forEach((script) => script.remove());
	document.title = page.title;
	document.documentElement.lang = page.documentElement.lang;
	document.body.replaceWith(document.adoptNode(page.body));
	history.pushState({ envoi: true }, '', adresse);
	window.scrollTo(0, 0);
	initialiserPage();
	const titre = document.querySelector('h1');
	if (titre) { titre.setAttribute('tabindex', '-1'); titre.focus(); }
}

function signalerEchec(formulaire, cause) {
	const bouton = formulaire.querySelector('button[type="submit"]');
	retablirBouton(bouton);
	formulaire.querySelector('.reseau-erreur')?.remove();

	const boite = document.createElement('div');
	boite.className = 'reseau-erreur';
	boite.setAttribute('role', 'alert');
	boite.tabIndex = -1;
	const messages = {
		horsLigne: texte('horsLigne', 'Vous êtes hors ligne : rien n’a été envoyé. Votre saisie est conservée.'),
		reseau: texte('echec', 'L’envoi a échoué : le serveur est injoignable. Votre saisie est conservée.'),
		delai: texte('delai', 'Le serveur ne répond pas. Il a peut-être reçu votre envoi. Votre saisie est conservée.'),
	};
	const paragraphe = document.createElement('p');
	paragraphe.textContent = messages[cause];
	const reessayer = document.createElement('button');
	reessayer.type = 'button';
	reessayer.dataset.action = 'reessayer';
	reessayer.textContent = texte('reessayer', 'Réessayer');
	boite.append(paragraphe, reessayer);
	formulaire.prepend(boite);
	boite.focus();
}

function occuperBouton(bouton) {
	if (!bouton) return;
	bouton.dataset.libelle = bouton.textContent;
	bouton.textContent = texte('envoi', 'Envoi en cours…');
	bouton.setAttribute('aria-busy', 'true');
	bouton.disabled = true;
}

function retablirBouton(bouton) {
	if (!bouton || !bouton.dataset.libelle) return;
	bouton.textContent = bouton.dataset.libelle;
	bouton.removeAttribute('aria-busy');
	bouton.disabled = false;
}

async function envoyer(formulaire, declencheur) {
	if (formulaire.dataset.envoi === '1') return;
	formulaire.dataset.envoi = '1';
	const bouton = formulaire.querySelector('button[type="submit"]');
	formulaire.querySelector('.reseau-erreur')?.remove();
	occuperBouton(bouton);

	try {
		if (!navigator.onLine) throw new TypeError('hors ligne');

		const corps = new URLSearchParams(declencheur ? new FormData(formulaire, declencheur) : new FormData(formulaire));
		const controle = new AbortController();
		const minuteur = setTimeout(() => controle.abort(), DELAI_MAX_MS);
		let reponse;
		let html;
		try {
			reponse = await fetch(formulaire.action, { method: 'POST', body: corps, credentials: 'same-origin', signal: controle.signal });
			html = await reponse.text();
		} finally {
			clearTimeout(minuteur);
		}
		delete formulaire.dataset.envoi;
		afficherReponse(html, reponse.url);
	} catch (erreur) {
		delete formulaire.dataset.envoi;
		signalerEchec(formulaire, !navigator.onLine ? 'horsLigne' : erreur.name === 'AbortError' ? 'delai' : 'reseau');
	}
}

document.addEventListener('submit', (event) => {
	const formulaire = event.target;
	// Les recherches (GET) et les formulaires traités ailleurs ne sont pas concernés
	if (event.defaultPrevented || formulaire.method !== 'post' || !window.fetch) return;

	event.preventDefault();
	envoyer(formulaire, event.submitter);
});

document.addEventListener('click', (event) => {
	const bouton = event.target.closest('[data-action="reessayer"]');
	if (bouton) bouton.closest('form').requestSubmit();
});

// Retour arrière du navigateur : une page affichée par un envoi n'existe pas dans l'historique, on la recharge.
window.addEventListener('popstate', () => window.location.reload());

// Retour arrière du navigateur : la page peut être restaurée avec le bouton encore désactivé.
window.addEventListener('pageshow', () => {
	document.querySelectorAll('form').forEach((formulaire) => delete formulaire.dataset.envoi);
	document.querySelectorAll('button[aria-busy="true"]').forEach(retablirBouton);
});
