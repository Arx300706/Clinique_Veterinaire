<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\models\OrderModel;
use app\models\UserModel;
use app\utils\AuditLogger;
use app\utils\Auth;
use app\utils\Courriel;
use app\utils\Lang;
use app\utils\Liste;
use app\utils\OrderRules;
use app\utils\Session;
use flight\Engine;

class OrderController
{
    private const PAR_PAGE = 10;

    private const LIGNES_VIDES = 3;

    public function __construct(private Engine $app) {}

    /** GET /orders */
    public function index(): void
    {
        $model = $this->model();
        $query = $this->app->request()->query;

        $filtres = [];
        foreach (['q', 'statut', 'du', 'au', 'retard'] as $nom) {
            $filtres[$nom] = Liste::texte($query, $nom);
        }
        $filtres['retard'] = $filtres['retard'] === '1' ? '1' : '';
        // Une valeur inconnue est ignorée plutôt que de vider la liste sans explication
        $filtres['du'] = Liste::date($filtres['du']);
        $filtres['au'] = Liste::date($filtres['au']);
        if (!isset(OrderModel::STATUTS[$filtres['statut']])) {
            $filtres['statut'] = '';
        }

        $tri = Liste::texte($query, 'tri');
        $tri = isset(OrderModel::TRIS[$tri]) ? $tri : 'date';
        $ordre = Liste::texte($query, 'ordre');
        $ordre = in_array($ordre, ['asc', 'desc'], true) ? $ordre : 'desc';

        $total = $model->count($filtres);
        $nbPages = max(1, (int) ceil($total / self::PAR_PAGE));

        // ?page=abc, ?page=0 ou ?page=999 sont ramenés dans l'intervalle valide
        $page = Liste::texte($query, 'page');
        $page = ctype_digit($page) ? (int) $page : 1;
        $page = min(max($page, 1), $nbPages);

        Liste::memoriser('/orders', $filtres + ['tri' => $tri, 'ordre' => $ordre, 'page' => $page]);

        $this->app->render('orders/liste', [
            'orders' => $model->getPage(self::PAR_PAGE, ($page - 1) * self::PAR_PAGE, $filtres, $tri, $ordre),
            'total' => $total,
            'montant' => $model->sum($filtres),
            'page' => $page,
            'nbPages' => $nbPages,
            'params' => $filtres + ['tri' => $tri, 'ordre' => $ordre],
            'filtre' => array_filter($filtres, static fn (string $v): bool => $v !== '') !== [],
            'message' => Session::lireMessage(),
        ]);
    }

    /** GET /orders/@id */
    public function show(string $id): void
    {
        $order = $this->find($id);
        if ($order === null) {
            $this->introuvable();
            return;
        }

        $user = $this->utilisateur();
        $this->app->render('orders/detail', [
            'order' => $order,
            'lines' => $this->model()->getLines((int) $id),
            'historique' => $this->model()->getStatusHistory((int) $id),
            'peutModifier' => OrderRules::peutModifier($user, $order),
            'suivant' => OrderRules::statutSuivant($user, $order),
            'peutAnnuler' => OrderRules::peutAnnuler($user, $order),
            'peutSupprimer' => OrderRules::peutSupprimer($user, $order),
            'message' => Session::lireMessage(),
            'jeton' => Session::creerJeton(),
        ]);
    }

    /** GET /orders/create */
    public function createForm(): void
    {
        $client = $this->app->request()->query['client'] ?? '';
        $this->renderForm(null, is_string($client) ? $client : '', [], []);
    }

    /** POST /orders/create */
    public function store(): void
    {
        if (!$this->checkToken('/orders')) {
            return;
        }

        $client = $this->app->request()->data['id_customer'] ?? '';
        $client = is_string($client) ? $client : '';
        [$rows, $lines, $errors] = $this->readLines();

        if (!ctype_digit($client) || (new CustomerModel($this->app->db()))->getById((int) $client) === null) {
            $errors['id_customer'] = 'Choisissez un client dans la liste.';
        }
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm(null, $client, $rows, $errors);
            return;
        }

        $id = $this->model()->create((int) $client, (int) $this->utilisateur()['id_user'], $lines);
        Session::ajouterMessage('succes', 'La commande a été créée en brouillon.');
        $this->app->redirect('/orders/' . $id);
    }

    /** GET /orders/@id/edit */
    public function editForm(string $id): void
    {
        $order = $this->find($id);
        if ($order === null) {
            $this->introuvable();
            return;
        }
        if (!OrderRules::peutModifier($this->utilisateur(), $order)) {
            $this->interdit();
            return;
        }

        $rows = [];
        foreach ($this->model()->getLines((int) $id) as $line) {
            $rows[] = ['produit' => (string) $line['id_product'], 'quantite' => (string) $line['quantite']];
        }
        $this->renderForm($order, (string) $order['id_customer'], $rows, []);
    }

    /** POST /orders/@id/edit */
    public function update(string $id): void
    {
        $order = $this->find($id);
        if ($order === null) {
            $this->introuvable();
            return;
        }
        // Le droit est revérifié à l'envoi : cacher le bouton ne protège rien
        if (!OrderRules::peutModifier($this->utilisateur(), $order)) {
            $this->interdit();
            return;
        }
        if (!$this->checkToken('/orders/' . (int) $id)) {
            return;
        }

        // Un produit supprimé depuis reste autorisé s'il était déjà sur la commande
        $dejaPresents = array_column($this->model()->getLines((int) $id), 'id_product');
        [$rows, $lines, $errors] = $this->readLines($dejaPresents);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm($order, (string) $order['id_customer'], $rows, $errors);
            return;
        }

        $this->model()->updateLines((int) $id, $lines);
        Session::ajouterMessage('succes', 'La commande a été modifiée et son total recalculé.');
        $this->app->redirect('/orders/' . (int) $id);
    }

    /** POST /orders/@id/status */
    public function changeStatus(string $id): void
    {
        $order = $this->find($id);
        if ($order === null) {
            $this->introuvable();
            return;
        }
        $nouveau = OrderRules::statutSuivant($this->utilisateur(), $order);
        if ($nouveau === null || ($this->app->request()->data['statut'] ?? null) !== $nouveau) {
            $this->interdit();
            return;
        }
        if (!$this->checkToken('/orders/' . (int) $id)) {
            return;
        }

        $this->appliquer((int) $id, $order['statut'], $nouveau);
    }

    /** GET /orders/@id/cancel : page de confirmation */
    public function confirmCancel(string $id): void
    {
        $order = $this->find($id);
        if ($order === null) {
            $this->introuvable();
            return;
        }
        if (!OrderRules::peutAnnuler($this->utilisateur(), $order)) {
            $this->interdit();
            return;
        }

        $this->app->render('orders/annuler', ['order' => $order, 'jeton' => Session::creerJeton()]);
    }

    /** POST /orders/@id/cancel */
    public function cancel(string $id): void
    {
        $order = $this->find($id);
        if ($order === null) {
            $this->introuvable();
            return;
        }
        if (!OrderRules::peutAnnuler($this->utilisateur(), $order)) {
            $this->interdit();
            return;
        }
        if (!$this->checkToken('/orders/' . (int) $id)) {
            return;
        }

        $this->appliquer((int) $id, $order['statut'], 'annulee');
    }

    /** GET /orders/@id/delete : page de confirmation */
    public function confirmDelete(string $id): void
    {
        $order = $this->find($id);
        if ($order === null) {
            $this->introuvable();
            return;
        }
        if (!OrderRules::peutSupprimer($this->utilisateur(), $order)) {
            $this->interdit();
            return;
        }

        $this->app->render('confirmation', [
            'titre' => 'Supprimer la commande n° ' . (int) $id . ' ?',
            'texte' => 'Elle disparaîtra des listes et de la fiche du client.',
            'action' => '/orders/' . (int) $id . '/delete',
            'bouton' => 'Oui, supprimer',
            'retour' => '/orders/' . (int) $id,
            'jeton' => Session::creerJeton(),
        ]);
    }

    /** POST /orders/@id/delete */
    public function delete(string $id): void
    {
        $order = $this->find($id);
        if ($order === null) {
            $this->introuvable();
            return;
        }
        if (!OrderRules::peutSupprimer($this->utilisateur(), $order)) {
            $this->interdit();
            return;
        }
        if (!$this->checkToken('/orders/' . (int) $id)) {
            return;
        }

        $db = $this->app->db();
        $db->beginTransaction();
        try {
            if (!$this->model()->softDelete((int) $id)) {
                $db->rollBack();
                $this->app->response()->status(404);
                $this->app->render('errors/404');
                return;
            }
            AuditLogger::enregistrer($this->app, 'order.soft_delete', 'order', (int) $id);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        Session::ajouterMessage('succes', 'La commande a été supprimée.');
        $this->app->redirect('/orders');
    }

    // private function appliquer(int $id, string $ancien, string $nouveau): void
    // {
    //     if ($this->model()->changeStatus($id, $ancien, $nouveau)) {
    //         Session::ajouterMessage('succes', 'Nouveau statut : ' . OrderModel::STATUTS[$nouveau] . '.');
    //     } else {
    //         Session::ajouterMessage('erreur', 'La commande a changé entre-temps. Vérifiez son statut.');
    //     }
    //     $this->app->redirect('/orders/' . $id);
    // }

    private function appliquer(int $id, string $ancien, string $nouveau): void
    {
        $utilisateur = $this->utilisateur();

        if (
            $utilisateur !== null
            && $this->model()->changeStatus(
                $id,
                $ancien,
                $nouveau,
                (int) $utilisateur['id_user']
            )
        ) {
            Session::ajouterMessage(
                'succes',
                'Nouveau statut : ' . OrderModel::STATUTS[$nouveau] . '.'
            );
            $this->prevenirAuteur($id, $nouveau, $utilisateur);
        } else {
            Session::ajouterMessage(
                'erreur',
                'La commande a changé entre-temps. Vérifiez son statut.'
            );
        }

        $this->app->redirect('/orders/' . $id);
    }

    /**
     * E-mail (simulé) à l'auteur de la commande, dans sa langue, s'il a activé les notifications,
     * si son adresse est vérifiée et si ce n'est pas lui qui a fait le changement.
     */
    private function prevenirAuteur(int $idCommande, string $nouveauStatut, array $acteur): void
    {
        $commande = $this->model()->getById($idCommande);
        if ($commande === null || (int) $commande['id_user'] === (int) $acteur['id_user']) {
            return;
        }
        $auteur = (new UserModel($this->app->db()))->findById((int) $commande['id_user']);
        if ($auteur === null || (int) $auteur['notifications'] !== 1 || $auteur['email_verified_at'] === null) {
            return;
        }

        $langue = $auteur['langue'];
        Courriel::envoyer(
            $auteur['email'],
            Lang::t('mail.statut.sujet', ['n' => $idCommande], $langue),
            Lang::t('mail.statut.corps', [
                'n' => $idCommande,
                'acteur' => $acteur['nom'],
                'statut' => Lang::t('statut.' . $nouveauStatut, [], $langue),
            ], $langue)
        );
    }

    /**
     * Lit les champs produit[] et quantite[]. Les lignes sans produit sont ignorées.
     *
     * @param array<int> $autorises produits supprimés mais déjà présents sur la commande
    * @return array{0: array, 1: array<int, int>, 2: array<string, string>} saisie, lignes valides, erreurs par champ
     */
    private function readLines(array $autorises = []): array
    {
        $produits = $this->app->request()->data['produit'] ?? [];
        $quantites = $this->app->request()->data['quantite'] ?? [];
        $existants = array_merge(array_column($this->model()->getProducts(), 'id_product'), $autorises);

        $rows = [];
        $lines = [];
        $errors = [];
        foreach (is_array($produits) ? $produits : [] as $i => $produit) {
            $quantite = is_array($quantites) && is_string($quantites[$i] ?? null) ? trim($quantites[$i]) : '';
            if (!is_string($produit) || $produit === '') {
                continue;
            }
            $rowIndex = count($rows);
            $rows[] = ['produit' => $produit, 'quantite' => $quantite];

            if (!ctype_digit($produit) || !in_array((int) $produit, array_map('intval', $existants), true)) {
                $errors['produit_' . $rowIndex] = 'Choisissez un produit existant.';
            } elseif (preg_match('/^[1-9]\d{0,3}$/', $quantite) !== 1) {
                $errors['quantite_' . $rowIndex] = 'La quantité doit être un entier entre 1 et 9999.';
            } elseif (isset($lines[(int) $produit])) {
                $errors['produit_' . $rowIndex] = 'Ce produit est déjà choisi sur une autre ligne.';
            } else {
                $lines[(int) $produit] = (int) $quantite;
            }
        }

        if ($rows === []) {
            $errors['lignes'] = 'Ajoutez au moins une ligne avec un produit.';
        }

        return [$rows, $lines, $errors];
    }

    private function renderForm(?array $order, string $client, array $rows, array $errors): void
    {
        if ($errors !== []) {
            Session::rendreJeton();
        }

        $produits = $this->model()->getProducts();
        // En modification, garder dans les listes les produits supprimés déjà commandés
        if ($order !== null) {
            $connus = array_column($produits, 'id_product');
            foreach ($this->model()->getLines((int) $order['id_order']) as $line) {
                if (!in_array($line['id_product'], $connus)) {
                    $produits[] = ['id_product' => $line['id_product'], 'nom' => $line['nom'], 'prix' => $line['prix_unitaire']];
                }
            }
        }

        $vides = array_fill(0, self::LIGNES_VIDES, ['produit' => '', 'quantite' => '1']);
        $this->app->render('orders/formulaire', [
            'order' => $order,
            'client' => $client,
            'clients' => (new CustomerModel($this->app->db()))->getAll(),
            'produits' => $produits,
            'rows' => array_merge($rows, $vides),
            'errors' => $errors,
            'jeton' => Session::creerJeton(),
        ]);
    }

    private function model(): OrderModel
    {
        return new OrderModel($this->app->db());
    }

    private function utilisateur(): ?array
    {
        return Auth::utilisateur($this->app->db());
    }

    private function find(string $id): ?array
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            return null;
        }

        return $this->model()->getById((int) $id);
    }

    private function introuvable(): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/404');
    }

    private function interdit(): void
    {
        $this->app->response()->status(403);
        $this->app->render('errors/403');
    }

    private function checkToken(string $retour): bool
    {
        if (Session::consommerJeton($this->app->request()->data['jeton'] ?? null)) {
            return true;
        }

        Session::ajouterMessage('erreur', 'Ce formulaire a déjà été envoyé ou a expiré. Vérifiez avant de recommencer.');
        $this->app->redirect($retour);

        return false;
    }
}
