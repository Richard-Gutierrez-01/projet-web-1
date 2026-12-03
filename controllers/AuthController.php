<?php
namespace App\Controllers;

use App\Models\User;
use App\Providers\View;
use App\Providers\Validator;

class AuthController {

    // Affiche le formulaire de connexion
    public function create() {
        View::render('auth/login');
    }

    // Vérifie les identifiants
    public function store(array $data) {
        // Validation simple (pas de unique ici : le compte doit exister)
        $val = new Validator;
        $val->field('email', $data['email'] ?? '', 'Courriel')->required()->email();
        $val->field('password', $data['password'] ?? '', 'Mot de passe')->required();

        if (!$val->isSuccess()) {
            $errors = $val->getErrors();
            return View::render('auth/login', ['errors' => $errors, 'user' => $data]);
        }

        // Authentification (la logique est dans le modèle User)
        $user = new User;
        if ($user->checkUser($data['email'], $data['password'])) {
            return View::redirect('');
        }

        // Message générique : on ne dit pas si c'est le courriel ou le mot de passe
        $errors['message'] = 'Courriel ou mot de passe incorrect.';
        return View::render('auth/login', ['errors' => $errors, 'user' => $data]);
    }

   // Déconnexion
    public function delete() {
        // session_unset() vide toutes les données de la session (user_id, user_role, fingerprint...), mais garde la session ouverte.
        // En cours, on utilisait session_destroy(), qui supprime la session au complet : on ne pourrait alors plus y enregistrer le message flash.
        session_unset();

        
        // true supprime l'ancienne session sur le serveur au lieu de seulement changer l'identifiant.
        // Personne ne peut donc réutiliser l'ancien identifiant pour se faire passer pour l'utilisateur.
        session_regenerate_id(true);

        // Message flash : il sera lu et affiché par View::render() sur la page de connexion
        $_SESSION['flash'] = 'Vous êtes maintenant déconnecté.';

        return View::redirect('login');
    }
}