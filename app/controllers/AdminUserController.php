<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\UserModel;
use app\utils\Auth;
use app\utils\Session;
use flight\Engine;

/** Gestion minimale des rôles, réservée à l'administrateur. */
class AdminUserController
{
    private const ROLES = ['utilisateur', 'gestionnaire', 'administrateur'];

    public function __construct(private Engine $app) {}

    public function index(): void
    {
        $db = $this->app->db();
        $this->app->render('admin/users', [
            'utilisateurs' => (new UserModel($db))->getAllForAdmin(),
            'acteur' => Auth::utilisateur($db),
            'message' => Session::lireMessage(),
        ]);
    }

    public function updateRole(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->introuvable();
            return;
        }
        if (!Session::verifierCsrf($this->app->request()->data['csrf'] ?? null)) {
            Session::ajouterMessage('erreur', 'Ce formulaire a déjà été envoyé ou a expiré.');
            $this->app->redirect('/admin/users');
            return;
        }

        $db = $this->app->db();
        $idCible = (int) $id;
        $acteur = Auth::utilisateur($db);
        $utilisateurs = new UserModel($db);
        $cible = $utilisateurs->findById($idCible);
        $nouveauRole = $this->app->request()->data['role'] ?? null;
        if ($cible === null) {
            $this->introuvable();
            return;
        }
        if (!is_string($nouveauRole) || !in_array($nouveauRole, self::ROLES, true)) {
            Session::ajouterMessage('erreur', 'Le rôle sélectionné est invalide.');
            $this->app->redirect('/admin/users');
            return;
        }
        if ((int) $acteur['id_user'] === $idCible) {
            Session::ajouterMessage('erreur', 'Vous ne pouvez pas modifier votre propre rôle.');
            $this->app->redirect('/admin/users');
            return;
        }
        if ($cible['role'] === 'administrateur' && $nouveauRole !== 'administrateur' && $utilisateurs->countAdministrateurs() <= 1) {
            Session::ajouterMessage('erreur', 'Impossible de retirer le rôle du dernier administrateur.');
            $this->app->redirect('/admin/users');
            return;
        }
        if ($cible['role'] === $nouveauRole) {
            Session::ajouterMessage('succes', 'Le compte possède déjà ce rôle.');
            $this->app->redirect('/admin/users');
            return;
        }

        $db->beginTransaction();
        try {
            if (!$utilisateurs->updateRole($idCible, $nouveauRole)) {
                $db->rollBack();
                Session::ajouterMessage('erreur', 'Le rôle n’a pas été modifié. Rechargez la page et réessayez.');
                $this->app->redirect('/admin/users');
                return;
            }
            (new AuditLogModel($db))->enregistrer(
                (int) $acteur['id_user'],
                $acteur['role'],
                'user.role_changed',
                'user',
                $idCible,
                'success',
                ['old_role' => $cible['role'], 'new_role' => $nouveauRole],
                $_SERVER['REMOTE_ADDR'] ?? null
            );
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        Session::ajouterMessage('succes', 'Le rôle du compte a été modifié et journalisé.');
        $this->app->redirect('/admin/users');
    }

    private function introuvable(): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/404');
    }
}
