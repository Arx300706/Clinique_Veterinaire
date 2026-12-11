<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\utils\Auth;
use app\utils\Session;
use app\utils\VerificationEmail;
use flight\Engine;

/** Vérification de l'adresse e-mail (niveau 3, étape 2). */
class EmailVerificationController
{
    public function __construct(private Engine $app) {}

    /** GET /verify-email : état du compte et bouton de renvoi */
    public function notice(): void
    {
        $utilisateur = Auth::utilisateur($this->app->db());
        $this->app->render('auth/verify', [
            'compte' => $utilisateur,
            'enAttente' => (new EmailVerificationModel($this->app->db()))->adresseEnAttente((int) $utilisateur['id_user']),
            'jeton' => Session::creerJeton(),
        ]);
    }

    /** POST /verify-email/resend */
    public function resend(): void
    {
        if (!$this->jetonValide('/verify-email')) {
            return;
        }

        $utilisateur = Auth::utilisateur($this->app->db());
        $id = (int) $utilisateur['id_user'];
        // Un changement en cours est prioritaire ; sinon c'est l'adresse du compte, si elle reste à vérifier
        $email = (new EmailVerificationModel($this->app->db()))->adresseEnAttente($id)
            ?? ($utilisateur['email_verified_at'] === null ? $utilisateur['email'] : null);

        if ($email === null) {
            Session::ajouterMessage('succes', 'Votre adresse est déjà vérifiée.');
        } elseif (VerificationEmail::envoyer($this->app, $id, $email)) {
            Session::ajouterMessage('succes', 'Un nouveau lien a été envoyé. Les précédents ne fonctionnent plus.');
        } else {
            Session::ajouterMessage('erreur', 'Trop de demandes. Réessayez dans une heure.');
        }
        $this->app->redirect('/verify-email');
    }

    /**
     * GET /verify-email/confirm?token=… : affiche un bouton sans rien modifier,
     * car certaines messageries ouvrent les liens toutes seules pour les analyser.
     */
    public function confirmForm(): void
    {
        $token = $this->app->request()->query['token'] ?? '';
        $token = is_string($token) ? $token : '';
        $email = (new EmailVerificationModel($this->app->db()))->adresseDuJeton($token);

        // Le jeton est dans l'adresse : elle ne doit pas être transmise à d'autres pages
        $this->app->response()->header('Referrer-Policy', 'no-referrer');
        if ($email === null) {
            $this->app->response()->status(410);
        }
        $this->app->view()->set('utilisateur', Auth::utilisateur($this->app->db()));
        $this->app->render('auth/verify_confirm', [
            'token' => $token,
            'email' => $email,
            'jeton' => Session::creerJeton(),
        ]);
    }

    /** POST /verify-email/confirm */
    public function confirm(): void
    {
        $token = $this->app->request()->data['token'] ?? '';
        $token = is_string($token) ? $token : '';
        if (!$this->jetonValide('/verify-email/confirm?token=' . rawurlencode($token))) {
            return;
        }

        $reussi = (new EmailVerificationModel($this->app->db()))->confirmer($token);
        Session::ajouterMessage(
            $reussi ? 'succes' : 'erreur',
            $reussi ? 'Votre adresse e-mail est vérifiée.' : 'Ce lien n’est plus valable ou cette adresse n’est plus disponible.'
        );
        $this->app->redirect(Auth::utilisateur($this->app->db()) === null ? '/login' : '/profile');
    }

    private function jetonValide(string $retour): bool
    {
        if (Session::consommerJeton($this->app->request()->data['jeton'] ?? null)) {
            return true;
        }
        Session::ajouterMessage('erreur', 'Le formulaire a expiré ou a déjà été envoyé. Recommencez.');
        $this->app->redirect($retour);

        return false;
    }
}
