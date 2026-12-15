<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\PasswordResetModel;
use app\models\UserModel;
use app\utils\Auth;
use app\utils\Courriel;
use app\utils\Session;
use flight\Engine;

/** Mot de passe oublié (niveau 3, étape 1). */
class PasswordResetController
{
    public function __construct(private Engine $app) {}

    /** GET /forgot-password */
    public function forgotForm(): void
    {
        $this->renderForgot('', null, ($this->app->request()->query['envoye'] ?? '') === '1');
    }

    /** POST /forgot-password */
    public function forgot(): void
    {
        if (!$this->jetonValide('/forgot-password')) {
            return;
        }

        $email = trim($this->champ('email'));
        if (mb_strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->app->response()->status(422);
            $this->renderForgot($email, 'Saisissez une adresse e-mail valide (254 caractères maximum).', false);
            return;
        }

        $resets = new PasswordResetModel($this->app->db());
        if ($resets->autoriserDemande($email, (string) ($_SERVER['REMOTE_ADDR'] ?? ''))) {
            $user = (new UserModel($this->app->db()))->findByEmail($email);
            if ($user !== null) {
                // L'adresse vient de la configuration, jamais de l'en-tête « Host » envoyé par le client
                $url = rtrim((string) ($this->app->get('app.url') ?: 'http://localhost:8000'), '/');
                Courriel::envoyer(
                    $user['email'],
                    'Réinitialisation de votre mot de passe',
                    'Lien valable ' . PasswordResetModel::VALIDITE_MINUTES . " minutes, utilisable une seule fois :\n"
                        . $url . '/reset-password?token=' . $resets->creer((int) $user['id_user'])
                );
            }
        }

        // Même réponse que le compte existe ou non, et même si la limite est atteinte
        $this->app->redirect('/forgot-password?envoye=1');
    }

    /** GET /reset-password?token=… */
    public function resetForm(): void
    {
        $token = $this->app->request()->query['token'] ?? '';
        $this->renderReset(is_string($token) ? $token : '', []);
    }

    /** POST /reset-password */
    public function reset(): void
    {
        $token = $this->champ('token');
        if (!$this->jetonValide('/reset-password?token=' . rawurlencode($token))) {
            return;
        }

        $resets = new PasswordResetModel($this->app->db());
        if ($resets->compteDuJeton($token) === null) {
            $this->renderReset($token, []);
            return;
        }

        $motDePasse = $this->champ('mot_de_passe');
        $errors = [];
        // 72 octets : limite de bcrypt
        if (mb_strlen($motDePasse) < 8 || strlen($motDePasse) > 72) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if ($motDePasse !== $this->champ('confirmation')) {
            $errors['confirmation'] = 'Les deux mots de passe sont différents.';
        }
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderReset($token, $errors);
            return;
        }

        if (!$resets->utiliser($token, $motDePasse)) {
            $this->renderReset($token, []);
            return;
        }

        // La personne doit se reconnecter avec le nouveau mot de passe
        if (Auth::utilisateur($this->app->db()) !== null) {
            Auth::deconnecter();
        }
        $this->app->redirect('/login?reinitialise=1');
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

    private function champ(string $nom): string
    {
        $valeur = $this->app->request()->data[$nom] ?? '';

        return is_string($valeur) ? $valeur : '';
    }

    private function renderForgot(string $email, ?string $erreur, bool $envoye): void
    {
        if ($erreur !== null) {
            Session::rendreJeton();
        }

        $this->app->render('auth/forgot', [
            'email' => $email,
            'erreur' => $erreur,
            'envoye' => $envoye,
            'validite' => PasswordResetModel::VALIDITE_MINUTES,
            'maximum' => PasswordResetModel::MAX_PAR_EMAIL,
            'message' => Session::lireMessage(),
            'jeton' => Session::creerJeton(),
        ]);
    }

    private function renderReset(string $token, array $errors): void
    {
        // Le jeton est dans l'adresse : elle ne doit pas être transmise à d'autres pages
        $this->app->response()->header('Referrer-Policy', 'no-referrer');

        $valide = (new PasswordResetModel($this->app->db()))->compteDuJeton($token) !== null;
        if (!$valide) {
            $this->app->response()->status(410);
        }
        if ($errors !== []) {
            Session::rendreJeton();
        }

        $this->app->render('auth/reset', [
            'token' => $token,
            'valide' => $valide,
            'errors' => $errors,
            'message' => Session::lireMessage(),
            'jeton' => Session::creerJeton(),
        ]);
    }
}
