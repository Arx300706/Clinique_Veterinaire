<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\utils\AuditLogger;
use app\utils\Liste;
use app\utils\Session;
use flight\Engine;

class CustomerController
{
    private const PAR_PAGE = 10;

    private const CHAMPS = ['nom', 'prenom', 'email', 'telephone', 'adresse'];

    public function __construct(private Engine $app) {}

    public function index(): void
    {
        $model = $this->model();
        $query = $this->app->request()->query;

        $filtres = [];
        foreach (['q'] as $nom) {
            $filtres[$nom] = Liste::texte($query, $nom);
        }

        $tri = Liste::texte($query, 'tri');
        $tri = isset(CustomerModel::TRIS[$tri]) ? $tri : 'nom';
        $ordre = Liste::texte($query, 'ordre');
        $ordre = in_array($ordre, ['asc', 'desc'], true) ? $ordre : 'asc';

        $total = $model->count($filtres);
        $nbPages = max(1, (int) ceil($total / self::PAR_PAGE));

        // ?page=abc, ?page=0 ou ?page=999 sont ramenés dans l'intervalle valide
        $page = Liste::texte($query, 'page');
        $page = ctype_digit($page) ? (int) $page : 1;
        $page = min(max($page, 1), $nbPages);

        Liste::memoriser('/customers', $filtres + ['tri' => $tri, 'ordre' => $ordre, 'page' => $page]);

        $this->app->render('customers/liste', [
            'customers' => $model->getPage(self::PAR_PAGE, ($page - 1) * self::PAR_PAGE, $filtres, $tri, $ordre),
            'total' => $total,
            'page' => $page,
            'nbPages' => $nbPages,
            'params' => $filtres + ['tri' => $tri, 'ordre' => $ordre],
            'filtre' => array_filter($filtres, static fn (string $v): bool => $v !== '') !== [],
            'message' => Session::lireMessage(),
        ]);
    }

    public function show(string $id): void
    {
        $customer = $this->find($id);
        if ($customer === null) {
            $this->renderCustomerNotFound();
            return;
        }

        $this->app->render('customers/detail', [
            'customer' => $customer,
            'orders' => $this->model()->getOrdersByCustomerId((int) $id),
            'message' => Session::lireMessage(),
        ]);
    }

    /** GET /customers/create */
    public function createForm(): void
    {
        $this->renderForm(null, array_fill_keys(self::CHAMPS, ''), []);
    }

    /** POST /customers/create */
    public function store(): void
    {
        if (!$this->checkToken('/customers')) {
            return;
        }

        $data = $this->readForm();
        $errors = $this->validate($data, null);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm(null, $data, $errors);
            return;
        }

        $id = $this->model()->create($data);
        Session::ajouterMessage('succes', 'Le client a été créé.');
        $this->app->redirect('/customers/' . $id);
    }

    /** GET /customers/@id/edit */
    public function editForm(string $id): void
    {
        $customer = $this->find($id);
        if ($customer === null) {
            $this->renderCustomerNotFound();
            return;
        }

        $data = [];
        foreach (self::CHAMPS as $champ) {
            $data[$champ] = (string) ($customer[$champ] ?? '');
        }
        $this->renderForm((int) $id, $data, []);
    }

    /** POST /customers/@id/edit */
    public function update(string $id): void
    {
        if ($this->find($id) === null) {
            $this->renderCustomerNotFound();
            return;
        }
        if (!$this->checkToken('/customers/' . (int) $id)) {
            return;
        }

        $data = $this->readForm();
        $errors = $this->validate($data, (int) $id);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm((int) $id, $data, $errors);
            return;
        }

        $this->model()->update((int) $id, $data);
        Session::ajouterMessage('succes', 'Les modifications ont été enregistrées.');
        $this->app->redirect('/customers/' . (int) $id);
    }

    /** GET /customers/@id/delete : page de confirmation, ne supprime rien */
    public function confirmDelete(string $id): void
    {
        $customer = $this->find($id);
        if ($customer === null) {
            $this->renderCustomerNotFound();
            return;
        }

        $this->app->render('customers/supprimer', [
            'customer' => $customer,
            'nbCommandes' => count($this->model()->getOrdersByCustomerId((int) $id)),
            'jeton' => Session::creerJeton(),
        ]);
    }

    /** POST /customers/@id/delete */
    public function delete(string $id): void
    {
        if ($this->find($id) === null) {
            $this->renderCustomerNotFound();
            return;
        }
        if (!$this->checkToken('/customers')) {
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
            AuditLogger::enregistrer($this->app, 'customer.soft_delete', 'customer', (int) $id);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        Session::ajouterMessage('succes', 'Le client a été supprimé.');
        $this->app->redirect('/customers');
    }

    public function getAll(): void
    {
        $customers = $this->model()->getAll();

        $this->app->json([
            'status' => 'ok',
            'data' => $customers,
        ]);
    }

    private function model(): CustomerModel
    {
        return new CustomerModel($this->app->db());
    }

    private function find(string $id): ?array
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            return null;
        }

        return $this->model()->getById((int) $id);
    }

    /** Refuse un formulaire sans jeton valide (envoi en double, page expirée, requête forgée). */
    private function checkToken(string $retour): bool
    {
        if (Session::consommerJeton($this->app->request()->data['jeton'] ?? null)) {
            return true;
        }

        Session::ajouterMessage('erreur', 'Ce formulaire a déjà été envoyé ou a expiré. Vérifiez la liste avant de recommencer.');
        $this->app->redirect($retour);

        return false;
    }

    /** @return array<string, string> */
    private function readForm(): array
    {
        $data = [];
        foreach (self::CHAMPS as $champ) {
            $valeur = $this->app->request()->data[$champ] ?? '';
            $data[$champ] = is_string($valeur) ? trim($valeur) : '';
        }

        return $data;
    }

    /**
     * Validation côté serveur : la seule qui protège réellement.
     *
     * @param array<string, string> $data
     * @return array<string, string> message d'erreur par champ
     */
    private function validate(array $data, ?int $id): array
    {
        $errors = [];

        foreach (['nom' => 'Le nom', 'prenom' => 'Le prénom'] as $champ => $libelle) {
            if ($data[$champ] === '') {
                $errors[$champ] = $libelle . ' est obligatoire.';
            } elseif (mb_strlen($data[$champ]) > 100) {
                $errors[$champ] = $libelle . ' ne doit pas dépasser 100 caractères.';
            }
        }

        if ($data['telephone'] === '') {
            $errors['telephone'] = 'Le téléphone est obligatoire.';
        } elseif (preg_match('/^\+?[0-9 .\-]{7,20}$/', $data['telephone']) !== 1) {
            $errors['telephone'] = 'Numéro invalide (7 à 20 caractères : chiffres, espaces, points ou tirets).';
        }

        if ($data['email'] !== '') {
            if (mb_strlen($data['email']) > 150) {
                $errors['email'] = 'L’adresse e-mail ne doit pas dépasser 150 caractères.';
            } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Adresse e-mail invalide.';
            } elseif ($this->model()->emailExists($data['email'], $id)) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée (peut-être par un client supprimé).';
            }
        }

        if (mb_strlen($data['adresse']) > 255) {
            $errors['adresse'] = 'L’adresse ne doit pas dépasser 255 caractères.';
        }

        return $errors;
    }

    private function renderForm(?int $id, array $data, array $errors): void
    {
        if ($errors !== []) {
            Session::rendreJeton();
        }

        $this->app->render('customers/formulaire', [
            'id' => $id,
            'data' => $data,
            'errors' => $errors,
            'jeton' => Session::creerJeton(),
        ]);
    }

    private function renderCustomerNotFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('customers/detail', [
            'customer' => null,
            'orders' => [],
        ]);
    }
}
