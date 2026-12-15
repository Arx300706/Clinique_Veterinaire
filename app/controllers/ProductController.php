<?php

namespace app\controllers;

use app\models\ProductModel;
use app\utils\AuditLogger;
use app\utils\Liste;
use app\utils\Session;
use flight\Engine;

class ProductController
{
    private const PAR_PAGE = 10;

    private const CHAMPS = ['nom', 'description', 'prix', 'stock', 'id_categorie'];

    public function __construct(private Engine $app) {}

    /** GET /products */
    public function index(): void
    {
        $model = $this->model();
        $query = $this->app->request()->query;

        $filtres = [];
        foreach (['q', 'categorie', 'stock_bas'] as $nom) {
            $filtres[$nom] = Liste::texte($query, $nom);
        }
        $filtres['stock_bas'] = $filtres['stock_bas'] === '1' ? '1' : '';
        $categories = $model->getCategories();
        if (!in_array($filtres['categorie'], array_map('strval', array_column($categories, 'id_category')), true)) {
            $filtres['categorie'] = '';
        }

        $tri = Liste::texte($query, 'tri');
        $tri = isset(ProductModel::TRIS[$tri]) ? $tri : 'nom';
        $ordre = Liste::texte($query, 'ordre');
        $ordre = in_array($ordre, ['asc', 'desc'], true) ? $ordre : 'asc';

        $total = $model->count($filtres);
        $nbPages = max(1, (int) ceil($total / self::PAR_PAGE));

        // ?page=abc, ?page=0 ou ?page=999 sont ramenés dans l'intervalle valide
        $page = Liste::texte($query, 'page');
        $page = ctype_digit($page) ? (int) $page : 1;
        $page = min(max($page, 1), $nbPages);

        Liste::memoriser('/products', $filtres + ['tri' => $tri, 'ordre' => $ordre, 'page' => $page]);

        $this->app->render('products/liste', [
            'products' => $model->getPage(self::PAR_PAGE, ($page - 1) * self::PAR_PAGE, $filtres, $tri, $ordre),
            'total' => $total,
            'page' => $page,
            'nbPages' => $nbPages,
            'params' => $filtres + ['tri' => $tri, 'ordre' => $ordre],
            'filtre' => array_filter($filtres, static fn (string $v): bool => $v !== '') !== [],
            'categories' => $categories,
            'message' => Session::lireMessage(),
        ]);
    }

    /** GET /products/@id */
    public function show(string $id): void
    {
        $product = $this->find($id);
        if ($product === null) {
            $this->introuvable();
            return;
        }

        $this->app->render('products/detail', [
            'product' => $product,
            'message' => Session::lireMessage(),
        ]);
    }

    /** GET /products/create */
    public function createForm(): void
    {
        $this->renderForm(null, array_fill_keys(self::CHAMPS, ''), []);
    }

    /** POST /products/create */
    public function store(): void
    {
        if (!$this->checkToken('/products')) {
            return;
        }

        $data = $this->readForm();
        $errors = $this->validate($data);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm(null, $data, $errors);
            return;
        }

        $id = $this->model()->create($this->parameters($data));
        Session::ajouterMessage('succes', 'Le produit a été créé.');
        $this->app->redirect('/products/' . $id);
    }

    /** GET /products/@id/edit */
    public function editForm(string $id): void
    {
        $product = $this->find($id);
        if ($product === null) {
            $this->introuvable();
            return;
        }

        $data = [];
        foreach (self::CHAMPS as $champ) {
            $data[$champ] = (string) ($product[$champ] ?? '');
        }
        $this->renderForm((int) $id, $data, []);
    }

    /** POST /products/@id/edit */
    public function update(string $id): void
    {
        if ($this->find($id) === null) {
            $this->introuvable();
            return;
        }
        if (!$this->checkToken('/products/' . (int) $id)) {
            return;
        }

        $data = $this->readForm();
        $errors = $this->validate($data);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm((int) $id, $data, $errors);
            return;
        }

        $this->model()->update((int) $id, $this->parameters($data));
        Session::ajouterMessage('succes', 'Les modifications ont été enregistrées.');
        $this->app->redirect('/products/' . (int) $id);
    }

    /** GET /products/@id/delete : page de confirmation */
    public function confirmDelete(string $id): void
    {
        $product = $this->find($id);
        if ($product === null) {
            $this->introuvable();
            return;
        }

        $this->app->render('confirmation', [
            'titre' => 'Supprimer ce produit ?',
            'texte' => $product['nom'] . ' ne sera plus proposé. Les commandes existantes le conservent.',
            'action' => '/products/' . (int) $id . '/delete',
            'bouton' => 'Oui, supprimer',
            'retour' => '/products/' . (int) $id,
            'jeton' => Session::creerJeton(),
        ]);
    }

    /** POST /products/@id/delete */
    public function delete(string $id): void
    {
        if ($this->find($id) === null) {
            $this->introuvable();
            return;
        }
        if (!$this->checkToken('/products')) {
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
            AuditLogger::enregistrer($this->app, 'product.soft_delete', 'product', (int) $id);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        Session::ajouterMessage('succes', 'Le produit a été supprimé.');
        $this->app->redirect('/products');
    }

    private function model(): ProductModel
    {
        return new ProductModel($this->app->db());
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
     * @param array<string, string> $data
     * @return array<string, string> message d'erreur par champ
     */
    private function validate(array $data): array
    {
        $errors = [];

        if ($data['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['nom']) > 150) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        if (mb_strlen($data['description']) > 500) {
            $errors['description'] = 'La description ne doit pas dépasser 500 caractères.';
        }

        if (preg_match('/^\d{1,9}([.,]\d{1,2})?$/', $data['prix']) !== 1) {
            $errors['prix'] = 'Prix obligatoire : un nombre positif ou nul, sans espace (ex. 35000).';
        }

        if ($data['stock'] !== '' && preg_match('/^\d{1,6}$/', $data['stock']) !== 1) {
            $errors['stock'] = 'Le stock est un nombre entier positif ou nul (vide pour un acte).';
        }

        $categories = array_map('strval', array_column($this->model()->getCategories(), 'id_category'));
        if (!in_array($data['id_categorie'], $categories, true)) {
            $errors['id_categorie'] = 'Choisissez une catégorie dans la liste.';
        }

        return $errors;
    }

    /** @param array<string, string> $data */
    private function parameters(array $data): array
    {
        return [
            'nom' => $data['nom'],
            'description' => $data['description'] === '' ? null : $data['description'],
            'prix' => (float) str_replace(',', '.', $data['prix']),
            'stock' => $data['stock'] === '' ? null : (int) $data['stock'],
            'id_categorie' => (int) $data['id_categorie'],
        ];
    }

    private function renderForm(?int $id, array $data, array $errors): void
    {
        if ($errors !== []) {
            Session::rendreJeton();
        }

        $this->app->render('products/formulaire', [
            'id' => $id,
            'data' => $data,
            'errors' => $errors,
            'categories' => $this->model()->getCategories(),
            'jeton' => Session::creerJeton(),
        ]);
    }
}
