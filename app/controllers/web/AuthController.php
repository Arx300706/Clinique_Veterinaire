<?php

namespace app\controllers;

use app\models\UserModel;
use app\utils\Auth;
use app\utils\AuditLogger;
use app\utils\Session;
use app\utils\VerificationEmail;
use flight\Engine;

class AuthController
{
    public function __construct(private Engine $app) {}

    /** GET /login */
    public function loginForm(): void
    {
        if ($this->dejaConnecte()) {
            return;
        }
        $this->renderLogin('', null, []);
    }

    /** POST /login */
    public function login(): void
    {
        if ($this->dejaConnecte() || !$this->jetonValide('/login')) {
            return;
        }

        $email = $this->champ('email');
        $motDePasse = $this->champ('mot_de_passe', false);

        $errors = [];
        if ($email === '' || mb_strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide (254 caractères maximum).';
        }
        if ($motDePasse === '') {
            $errors['mot_de_passe'] = 'Le mot de passe est obligatoire.';
        }
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderLogin($email, null, $errors);
            return;
        }

        $user = (new UserModel($this->app->db()))->findByEmail($email);

        // Même message que l'e-mail existe ou non, pour ne pas révéler les comptes
        if ($user === null || !password_verify($motDePasse, $user['mot_de_passe'])) {
            AuditLogger::enregistrer(
                $this->app,
                'auth.login_failed',
                $user === null ? null : 'user',
                $user === null ? null : (int) $user['id_user'],
                'failure',
                ['reason' => 'credentials_rejected'],
                null,
                'visiteur'
            );
            $this->app->response()->status(401);
            $this->renderLogin($email, 'E-mail ou mot de passe incorrect.', [
                'mot_de_passe' => 'E-mail ou mot de passe incorrect.',
            ]);
            return;
        }

        Session::demarrer();
        $retour = $_SESSION['apres_connexion'] ?? '/customers';
        // Uniquement une adresse interne (pas de redirection vers un autre site)
        if (preg_match('#^/(?![/\\\\])#', (string) $retour) !== 1) {
            $retour = '/customers';
        }

        Auth::connecter((int) $user['id_user']);
        AuditLogger::enregistrer($this->app, 'auth.login_succeeded', 'user', (int) $user['id_user']);
        Session::ajouterMessage('succes', 'Vous êtes connecté.');
        $this->app->redirect($retour);
    }

    /** GET /register */
    public function registerForm(): void
    {
        if ($this->dejaConnecte()) {
            return;
        }
        $this->renderRegister(['nom' => '', 'email' => ''], []);
    }

    /** POST /register */
    public function register(): void
    {
        if ($this->dejaConnecte() || !$this->jetonValide('/register')) {
            return;
        }

        $data = ['nom' => $this->champ('nom'), 'email' => $this->champ('email')];
        $motDePasse = $this->champ('mot_de_passe', false);
        $users = new UserModel($this->app->db());
        $errors = [];

        if ($data['nom'] === '' || mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if (mb_strlen($data['email']) > 254) {
            $errors['email'] = 'L’adresse e-mail ne doit pas dépasser 254 caractères.';
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif (mb_strlen($data['email']) > 254) {
            $errors['email'] = 'L’adresse e-mail ne doit pas dépasser 254 caractères.';
        } elseif ($users->findByEmail($data['email']) !== null) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse.';
        }
        // 72 octets : limite de bcrypt, au-delà la fin du mot de passe serait ignorée
        if (mb_strlen($motDePasse) < 8 || strlen($motDePasse) > 72) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if ($motDePasse !== $this->champ('confirmation', false)) {
            $errors['confirmation'] = 'Les deux mots de passe sont différents.';
        }

        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderRegister($data, $errors);
            return;
        }

        $id = $users->create($data['nom'], $data['email'], $motDePasse);
        VerificationEmail::envoyer($this->app, $id, $data['email']);
        Auth::connecter($id);
        Session::ajouterMessage('succes', 'Votre compte a été créé. Un lien de confirmation vous a été envoyé.');
        $this->app->redirect('/verify-email');
    }

    /** POST /logout */
    public function logout(): void
    {
        if (!Session::verifierCsrf($this->app->request()->data['jeton'] ?? null)) {
            $this->app->redirect('/customers');
            return;
        }

        Auth::deconnecter();
        $this->app->redirect('/login?deconnecte=1');
    }

    private function dejaConnecte(): bool
    {
        if (Auth::utilisateur($this->app->db()) === null) {
            return false;
        }
        $this->app->redirect('/customers');

        return true;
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

    private function champ(string $nom, bool $nettoyer = true): string
    {
        $valeur = $this->app->request()->data[$nom] ?? '';
        if (!is_string($valeur)) {
            return '';
        }

        return $nettoyer ? trim($valeur) : $valeur;
    }

    private function renderLogin(string $email, ?string $erreur, array $errors): void
    {
        if ($erreur !== null || $errors !== []) {
            Session::rendreJeton();
        }

        $this->app->render('auth/login', [
            'email' => $email,
            'erreur' => $erreur,
            'errors' => $errors,
            'deconnecte' => ($this->app->request()->query['deconnecte'] ?? '') === '1',
            'reinitialise' => ($this->app->request()->query['reinitialise'] ?? '') === '1',
            'message' => Session::lireMessage(),
            'jeton' => Session::creerJeton(),
        ]);
    }

    private function renderRegister(array $data, array $errors): void
    {
        if ($errors !== []) {
            Session::rendreJeton();
        }

        $this->app->render('auth/register', [
            'data' => $data,
            'errors' => $errors,
            'message' => Session::lireMessage(),
            'jeton' => Session::creerJeton(),
        ]);
    }
}
