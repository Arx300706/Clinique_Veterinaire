<?php

namespace app\controllers;

use app\models\TrashModel;
use app\utils\AuditLogger;
use app\utils\Session;
use flight\Engine;

/** Corbeille : gestionnaire et administrateur; suppression définitive réservée à l’administrateur. */
class TrashController
{
    public function __construct(private Engine $app) {}

    /** GET /trash */
    public function index(): void
    {
        $model = $this->model();
        $groupes = [];
        foreach (TrashModel::TYPES as $type => [3 => $titre]) {
            $lignes = $model->getAll($type);
            foreach ($lignes as &$ligne) {
                $ligne['blocage'] = $model->blocage($type, (int) $ligne['id']);
                $ligne['blocageRestauration'] = $model->blocageRestauration($type, (int) $ligne['id']);
            }
            unset($ligne);
            $groupes[$type] = ['titre' => $titre, 'lignes' => $lignes];
        }

        $this->app->render('trash/liste', [
            'groupes' => $groupes,
            'message' => Session::lireMessage(),
            'jetonRestore' => Session::creerJeton(),
        ]);
    }

    /** GET /trash/@type/@id/delete : page de confirmation, ne supprime rien */
    public function confirm(string $type, string $id): void
    {
        $ligne = $this->find($type, $id);
        if ($ligne === null) {
            $this->introuvable();
            return;
        }
        if ($this->refuser($type, (int) $id)) {
            return;
        }

        $this->app->render('confirmation', [
            'titre' => 'Supprimer définitivement ?',
            'texte' => $ligne['libelle'] . ' sera effacé de la base. Cette action est irréversible.',
            'action' => "/trash/$type/" . (int) $id . '/delete',
            'bouton' => 'Oui, supprimer définitivement',
            'retour' => '/trash',
            'jeton' => Session::creerJeton(),
        ]);
    }

    /** POST /trash/@type/@id/delete */
    public function destroy(string $type, string $id): void
    {
        if ($this->find($type, $id) === null) {
            $this->introuvable();
            return;
        }
        if (!Session::consommerJeton($this->app->request()->data['jeton'] ?? null)) {
            Session::ajouterMessage('erreur', 'Ce formulaire a déjà été envoyé ou a expiré.');
            $this->app->redirect('/trash');
            return;
        }
        if ($this->refuser($type, (int) $id)) {
            return;
        }

        $db = $this->app->db();
        $cible = ['customers' => 'customer', 'products' => 'product', 'orders' => 'order'][$type];
        $db->beginTransaction();
        try {
            if (!$this->model()->destroy($type, (int) $id)) {
                $db->rollBack();
                $this->introuvable();
                return;
            }
            AuditLogger::enregistrer($this->app, $cible . '.permanent_delete', $cible, (int) $id);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        Session::ajouterMessage('succes', 'Suppression définitive effectuée.');
        $this->app->redirect('/trash');
    }

    /** POST /trash/@type/@id/restore */
    public function restore(string $type, string $id): void
    {
        if ($this->find($type, $id) === null) {
            $this->introuvable();
            return;
        }
        if (!Session::consommerJeton($this->app->request()->data['jeton'] ?? null)) {
            Session::ajouterMessage('erreur', 'Ce formulaire a déjà été envoyé ou a expiré.');
            $this->app->redirect('/trash');
            return;
        }

        $idCible = (int) $id;
        $blocage = $this->model()->blocageRestauration($type, $idCible);
        if ($blocage !== null) {
            Session::ajouterMessage('erreur', 'Restauration impossible. ' . $blocage);
            $this->app->redirect('/trash');
            return;
        }

        $cible = ['customers' => 'customer', 'products' => 'product', 'orders' => 'order'][$type];
        $db = $this->app->db();
        $db->beginTransaction();
        try {
            if (!$this->model()->restore($type, $idCible)) {
                $db->rollBack();
                Session::ajouterMessage('erreur', 'L’élément n’a pas pu être restauré.');
                $this->app->redirect('/trash');
                return;
            }
            AuditLogger::enregistrer($this->app, $cible . '.restored', $cible, $idCible);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        Session::ajouterMessage('succes', 'Élément restauré et action journalisée.');
        $this->app->redirect('/trash');
    }

    private function refuser(string $type, int $id): bool
    {
        $blocage = $this->model()->blocage($type, $id);
        if ($blocage === null) {
            return false;
        }
        Session::ajouterMessage('erreur', 'Suppression impossible. ' . $blocage);
        $this->app->redirect('/trash');

        return true;
    }

    private function model(): TrashModel
    {
        return new TrashModel($this->app->db());
    }

    private function find(string $type, string $id): ?array
    {
        if (!isset(TrashModel::TYPES[$type]) || !ctype_digit($id)) {
            return null;
        }

        return $this->model()->getById($type, (int) $id);
    }

    private function introuvable(): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/404');
    }
}
