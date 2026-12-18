# Organisation du binome
## contexte 

- Bema est un salarié qui apprend à gérer son argent pour payer son loyer, ses plaisirs et sa nourriture ,etc.. . Après avoir recu son salaire du mois, il note ses dépenses dans un petit carnet, et lorsqu'il a besoin d'argent, il calcul toutes ses dépenses du mois avec une calculatrice pour savoir combien il peut encore dépenser et combien il peut épargner.

## Nom du projet 
- Volako

## Lien dépot git ( Armando)
- https://github.com/Arx300706/Clinique_Veterinaire

## squelette avec gitignore (Miora)

## Règles de travail 
- branches : main , dev , release , hotfix
- message de commit commence par le nom de la fonctionnalité ou de la tâche, suivi d'un tiret et d'une description courte de ce qui a été fait. Exemple : "authentification - ajout de la page de connexion"



1. audit_logs
```bash
php -r '$db=new PDO("sqlite:database/clinique.sqlite"); print_r($db->query("SELECT actor_role, action, result , created_at, details , ip_address  FROM audit_logs")->fetchAll(PDO::FETCH_ASSOC));'
```
2. orders
```bash
php -r '$db=new PDO("sqlite:database/clinique.sqlite"); print_r($db->query("SELECT id_order, id_customer, id_user , date , statut, total , deleted_at  FROM orders")->fetchAll(PDO::FETCH_ASSOC));'
```

3. order_satus_history
```bash
php -r '$db=new PDO("sqlite:database/clinique.sqlite"); print_r($db->query("SELECT * FROM order_status_history ORDER BY id_order_status_history DESC")->fetchAll(PDO::FETCH_ASSOC));'
```

4. # pour api v1 , avec un utilisateur connecté, on peut faire un test de l'audit_logs avec la commande suivante : 6af8013219142016844258da4315d3c0
```bash
curl -i -b 'PHPSESSID=6af8013219142016844258da4315d3c0' \
  -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -d '{"id_customer":1,"lines":[{"id_product":1,"quantite":1}]}'
```
# Modification
```bash
curl -i -b 'PHPSESSID=e025c2293f8c926538e9922d4288d80d' \
  -X PUT http://localhost:8000/api/v1/commandes/7 \
  -H 'Content-Type: application/json' \
  -d '{"lines":[{"id_product":1,"quantite":2}]}'
```

# Suppression
```bash
curl -i -b 'PHPSESSID=e025c2293f8c926538e9922d4288d80d' \
  -X DELETE http://localhost:8000/api/v1/commandes/4

```

```bash
php -r '$db=new PDO("sqlite:database/clinique.sqlite"); print_r($db->query("SELECT actor_role, action, result , created_at, details , ip_address  FROM audit_logs")->fetchAll(PDO::FETCH_ASSOC));'
```
```bash
php -r '$db=new PDO("sqlite:database/clinique.sqlite"); print_r($db->query("SELECT actor_role, action, result , created_at, details , ip_address  FROM audit_logs")->fetchAll(PDO::FETCH_ASSOC));'
```
