# Maquettes et décisions de design (étape 8)

> Ces maquettes SVG reprennent les écrans **tels qu'ils ont été développés**. Elles ne remplacent pas un travail de maquettage préalable (Figma) ni un test utilisateur.

| Écran | Fichier |
|---|---|
| Connexion | [connexion.svg](connexion.svg) |
| Inscription | [inscription.svg](inscription.svg) |
| Liste des clients | [liste-clients.svg](liste-clients.svg) |
| Liste vide | [liste-vide.svg](liste-vide.svg) |
| Fiche client | [detail-client.svg](detail-client.svg) |
| Formulaire client | [formulaire-client.svg](formulaire-client.svg) |
| Confirmation de suppression | [suppression-client.svg](suppression-client.svg) |
| Page introuvable | [erreur-404.svg](erreur-404.svg) |

## Couleurs et contrastes

Seuils WCAG 2.1 : 4,5:1 pour le texte normal ([1.4.3](https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html)), 3:1 pour les contours des champs ([1.4.11](https://www.w3.org/WAI/WCAG21/Understanding/non-text-contrast.html)). Rapports calculés avec la formule WCAG.

| Usage | Couleurs | Rapport |
|---|---|---|
| Texte sur fond de page | `#1f2933` / `#f4f7f7` | 13,70 |
| Texte secondaire | `#52606d` / `#ffffff` | 6,46 |
| Bouton principal | `#ffffff` / `#0f6e6e` | 6,04 |
| Bouton « danger » | `#ffffff` / `#a4231c` | 7,41 |
| Message d'erreur | `#a4231c` / `#fdecea` | 6,48 |
| Message de succès | `#1b5e20` / `#e8f5e9` | 7,00 |
| Contour des champs | `#74838f` / `#ffffff` | 3,90 |

## Autres choix

- **Police :** police du système (`system-ui`), aucun téléchargement. Texte 1rem, interligne 1,5 ; titres 1,75rem et 1,25rem.
- **Espacements :** multiples de 4 px (8, 12, 16, 24, 32).
- **Zones tactiles :** boutons, champs et liens du menu hauts d'au moins 44 px ([WCAG 2.5.5](https://www.w3.org/WAI/WCAG21/Understanding/target-size.html), niveau AAA). Les liens dans le texte et la pagination ne sont pas tous à cette taille.
- **Composants :** bouton principal, bouton « danger », champ (normal, focus, erreur), tableau, message de succès ou d'erreur, liste vide, indicateur « Envoi en cours… ».
- **Messages :** un mot (« Erreur », « Succès ») en plus de la couleur.
- **Style commun :** `public/css/app.css` ; en-tête et pied de page dans `app/views/partials/`.

## Points ouverts

- Logo et couleur d'accent ajoutés depuis : voir la [charte](../charte.md).
- Les écrans du niveau 2 (produits, commandes, tableau de bord, profil, corbeille) n'ont pas de maquette.
- Maquettes de départ (Figma) et notes du test utilisateur à ajouter ici.
