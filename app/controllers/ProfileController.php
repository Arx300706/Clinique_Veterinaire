<?php

namespace app\controllers;

use app\models\PreferenceModel;
use app\models\UserModel;
use app\models\EmailVerificationModel;
use app\utils\Auth;
use app\utils\Courriel;
use app\utils\Lang;
use app\utils\Session;
use app\utils\VerificationEmail;
use flight\Engine;

/**
 * Profil de la personne connectée. L'identifiant vient toujours de la session, jamais de la requête,
 * et seuls les champs lus ici sont pris en compte : un champ « role » envoyé à la main est ignoré.
 */
class ProfileController
{
    public function __construct(private Engine $app) {}

    /** GET /profile */
    public function show(): void
    {
        $this->render();
    }

    /** POST /profile : nom et e-mail */
    public function update(): void
    {
        if (!$this->jetonValide()) {
            return;
        }

        $utilisateur = Auth::utilisateur($this->app->db());
        $id = (int) $utilisateur['id_user'];
        $data = ['nom' => trim($this->champ('nom')), 'email' => trim($this->champ('email'))];
        $users = new UserModel($this->app->db());
        $errors = [];

        if ($data['nom'] === '' || mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        $nouvelEmail = strcasecmp($data['email'], $utilisateur['email']) !== 0;
        if (mb_strlen($data['email']) > 254 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Adresse e-mail invalide (254 caractères maximum).';
        } else {
            $existant = $users->findByEmail($data['email']);
            if ($existant !== null && (int) $existant['id_user'] !== $id) {
                $errors['email'] = 'Un compte existe déjà avec cette adresse.';
            }
        }
        if ($nouvelEmail && !password_verify($this->champ('mot_de_passe_actuel'), $users->getPasswordHash($id))) {
            $errors['mot_de_passe_actuel'] = 'Saisissez votre mot de passe actuel pour changer d’adresse.';
        }

        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->render($data, $errors);
            return;
        }

        $users->updateName($id, $data['nom']);

        if (!$nouvelEmail) {
            $demandeAnnulee = false;
            if ($utilisateur['email_verified_at'] !== null) {
                $demandeAnnulee = (new EmailVerificationModel($this->app->db()))->annulerEnAttente($id);
            }
            Session::ajouterMessage(
                'succes',
                $demandeAnnulee
                    ? 'Votre profil a été enregistré et la demande de changement d’adresse a été annulée.'
                    : 'Votre profil a été enregistré.'
            );
            $this->app->redirect('/profile');
            return;
        }
        if (!VerificationEmail::envoyer($this->app, $id, $data['email'])) {
            Session::ajouterMessage('erreur', 'Nom enregistré, mais trop de demandes pour l’adresse. Réessayez dans une heure.');
            $this->app->redirect('/profile');
            return;
        }
        // L'ancienne adresse est prévenue : un changement non voulu se remarque
        Courriel::envoyer(
            $utilisateur['email'],
            'Demande de changement d’adresse',
            'Un changement vers ' . $data['email'] . ' a été demandé. Si ce n’est pas vous, changez votre mot de passe.'
        );
        Session::ajouterMessage('succes', 'Confirmez la nouvelle adresse avec le lien envoyé. L’ancienne reste active jusque-là.');
        $this->app->redirect('/verify-email');
    }

    /** POST /profile/password */
    public function updatePassword(): void
    {
        if (!$this->jetonValide()) {
            return;
        }

        $id = (int) Auth::utilisateur($this->app->db())['id_user'];
        $users = new UserModel($this->app->db());
        $ancien = $this->champ('ancien');
        $nouveau = $this->champ('nouveau');
        $errors = [];

        if (!password_verify($ancien, $users->getPasswordHash($id))) {
            $errors['ancien'] = 'Ancien mot de passe incorrect.';
        }
        // 72 octets : limite de bcrypt
        if (mb_strlen($nouveau) < 8 || strlen($nouveau) > 72) {
            $errors['nouveau'] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if ($nouveau !== $this->champ('confirmation')) {
            $errors['confirmation'] = 'Les deux mots de passe sont différents.';
        }

        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->render(null, $errors);
            return;
        }

        $users->updatePassword($id, $nouveau);
        Auth::connecter($id); // nouvel identifiant de session
        Session::ajouterMessage('succes', 'Votre mot de passe a été changé.');
        $this->app->redirect('/profile');
    }

    /** POST /profile/preferences : langue et notifications. L'identifiant vient de la session, jamais du formulaire. */
    public function updatePreferences(): void
    {
        if (!$this->jetonValide()) {
            return;
        }

        $langue = $this->champ('langue');
        // La liste des langues est dans le code : une valeur inventée est refusée, rien n'est enregistré
        if (!isset(Lang::LANGUES[$langue])) {
            Session::ajouterMessage('erreur', Lang::t('prefs.langue_invalide'));
            $this->app->redirect('/profile');
            return;
        }

        $id = (int) Auth::utilisateur($this->app->db())['id_user'];
        (new PreferenceModel($this->app->db()))->enregistrer($id, $langue, $this->champ('notifications') === '1');

        // Le message s'affiche déjà dans la nouvelle langue
        Lang::definir($langue);
        Session::ajouterMessage('succes', Lang::t('prefs.ok'));
        $this->app->redirect('/profile');
    }

    private function champ(string $nom): string
    {
        $valeur = $this->app->request()->data[$nom] ?? '';

        return is_string($valeur) ? $valeur : '';
    }

    private function jetonValide(): bool
    {
        if (Session::consommerJeton($this->app->request()->data['jeton'] ?? null)) {
            return true;
        }

        Session::ajouterMessage('erreur', 'Ce formulaire a déjà été envoyé ou a expiré. Recommencez.');
        $this->app->redirect('/profile');

        return false;
    }

    private function render(?array $data = null, array $errors = []): void
    {
        if ($errors !== []) {
            Session::rendreJeton();
        }

        $utilisateur = Auth::utilisateur($this->app->db());
        $this->app->render('profile/index', [
            'data' => $data ?? ['nom' => $utilisateur['nom'], 'email' => $utilisateur['email']],
            'role' => $utilisateur['role'],
            'preferences' => ['langue' => $utilisateur['langue'], 'notifications' => (int) $utilisateur['notifications'] === 1],
            'jetonPreferences' => Session::creerJeton(),
            'errors' => $errors,
            'message' => Session::lireMessage(),
            'jetonProfil' => Session::creerJeton(),
            'jetonMotDePasse' => Session::creerJeton(),
        ]);
    }
}
