# Charte graphique : Clinique Vétérinaire

## Logo

![Logo](../public/img/logo.svg)

Une patte blanche avec une croix de soin, sur un carré arrondi (`public/img/logo.svg`). Il sert aussi d'icône d'onglet. Sur téléphone, il est affiché seul, sans le nom.

## Couleurs

| Rôle | Valeur | Emploi | Contraste |
|---|---|---|---|
| Principale | `#0f6e6e` | boutons, liens, en-tête | 6,04 avec le blanc |
| Accent | `#9a4d00` | rubrique en cours, haut des indicateurs, croix du logo | 6,11 avec le blanc |
| Erreur et suppression | `#a4231c` | messages d'erreur, boutons dangereux | 7,41 avec le blanc |
| Succès | `#1b5e20` | messages de succès | 7,00 avec son fond |
| Texte | `#1f2933` | texte courant | 13,70 avec le fond de page |
| Texte secondaire | `#52606d` | légendes, listes vides | 6,46 avec le blanc |

**Mesure :** dans Chrome, le rapport de chaque texte affiché a été calculé (formule WCAG 2.1) à partir des couleurs réellement appliquées, sur les pages de l'application. Le plus faible est **5,61:1** (en-têtes de tableau), au-dessus du minimum de 4,5:1.

## Police et espacements

Police du système (`system-ui`), texte 1rem avec interligne 1,5. Titres 1,75rem et 1,25rem. Espacements multiples de 4 px.

## Composants

Trois niveaux de boutons, pas davantage :

| Niveau | Aspect | Exemple |
|---|---|---|
| Principal | fond principal | « Enregistrer » |
| Secondaire | contour principal, fond blanc | « Se déconnecter », « Ajouter une ligne » |
| Dangereux | fond rouge | « Supprimer », « Annuler la commande » |

Champs, listes déroulantes et zones de texte ont le même style et au moins 44 px de haut. Tous les tableaux ont le même en-tête et défilent horizontalement sur petit écran.

## Ton des messages

- On vouvoie, avec des phrases courtes et des mots courants.
- Un message commence par « Erreur : » ou « Succès : » : la couleur ne porte pas seule le sens.
- Une erreur dit quoi corriger ; une liste vide dit quoi faire.
- Jamais de détail technique à l'écran.
