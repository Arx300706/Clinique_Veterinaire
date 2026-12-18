# Suivi — TP Webservices REST avec versions

**Binôme** : ETU 4231 - ETU 4196
**Classe / promotion** : S5/P18A - S5/P18B
**Dépôt Git** : https://github.com/Arx300706/Clinique_Veterinaire 

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 30 | abc1234 |
| 1 | Isoler le modèle | Fait | 0 | ... |
| 2 | Première route API v1 | Fait | 60 | 5bec34b |
| 3 | Codes HTTP et erreurs JSON | Fait | 10 | 957c7ae |
| 4 | POST, PUT, DELETE | Fait |15| |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
$ curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Content-Type: application/json

[{"id_order":1,"id_customer":1,"id_user":3,"date":"2026-12-01 09:30:00","statut":"payee","total":110000,"client_nom":"Ravelo", ...}, ...]
```

### Partie 3 — 404 JSON

```
$ curl -i http://localhost:8000/api/v1/commandes/99999
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Commande introuvable"}

$ curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Route introuvable"}

$ curl -i http://localhost:8000/api/v9/commandes      # version inexistante
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Route introuvable"}
```

Une URL hors `/api` (ex. `/pas-api`) renvoie toujours la page 404 HTML.

### Partie 4 — POST / PUT / DELETE

```
Authentificatiob requise 

curl -i -b 'PHPSESSID=6af8013219142016844258da4315d3c0' \
  -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -d '{"id_customer":1,"lines":[{"id_product":1,"quantite":1}]}'

  
curl -i -b 'PHPSESSID=e025c2293f8c926538e9922d4288d80d' \
  -X PUT http://localhost:8000/api/v1/commandes/7 \
  -H 'Content-Type: application/json' \
  -d '{"lines":[{"id_product":1,"quantite":2}]}'

curl -i -b 'PHPSESSID=e025c2293f8c926538e9922d4288d80d' \
  -X DELETE http://localhost:8000/api/v1/commandes/4

```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | | |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie un tableau vide `[]` avec le statut 200. C'est du JSON valide : une liste vide n'est pas une erreur.

**Partie 2 — Comparez la page `/commandes` et la réponse JSON : quelles données sont identiques, lesquelles diffèrent ?**

Les données viennent du même modèle (`OrderModel`), donc elles sont identiques. Seul le format change : HTML pour la page, JSON pour l'API.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 3–4 | `curl` anonyme était redirigé (303) vers `/login` par `AuthMiddleware` | Les routes GET restent accessibles pour le TP ; les opérations POST, PUT et DELETE vérifient l'utilisateur dans le contrôleur et renvoient 401 sans session valide. |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 4 | Codex | Corriger le contrôleur v1 pour qu'il crée, modifie et supprime des commandes selon les méthodes réelles d'`OrderModel` | Adaptée au modèle réel : client + lignes en entrée, auteur depuis la session, total calculé par le modèle, suppression logique | Lecture des signatures du modèle et `php -l` ; essais HTTP POST/PUT/DELETE à faire |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


