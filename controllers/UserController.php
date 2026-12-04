<?php
namespace App\Controllers;

use App\Models\User;
use App\Providers\View;
use App\Providers\Validator;

class UserController {

    // Vérifie si le courriel est déjà utilisé par un compte actif ou désactivé et retourne le message d'erreur à afficher, ou null si le courriel est libre.
    private function emailError(string $email): ?string {
        $existingUser = (new User)->unique('email', $email);

        if (!$existingUser) {
            return null;
        }

        if ($existingUser['is_active'] == 1) {
            return 'Cette adresse courriel est déjà utilisée.';
        }

        // Compte désactivé : seul l'administrateur peut le réactiver
        return 'Ce compte a été désactivé. Contactez l’administrateur pour le réactiver, ou utilisez une autre adresse courriel.';
    }

    // Affiche le formulaire d'inscription client
    public function createClient() {
        return View::render('user/register_client');
    }

    // Traite l'inscription client
    public function storeClient(array $data) {
        $firstName    = trim($data['first_name'] ?? '');
        $lastName     = trim($data['last_name'] ?? '');
        $email        = trim($data['email'] ?? '');
        $password     = $data['password'] ?? '';
        $confirmation = $data['password_confirmation'] ?? '';

        $val = new Validator;
        $val->field('email', $email, 'Courriel')->required()->email()->max(100);
        $val->field('first_name', $firstName, 'Prénom')->required()->max(50);
        $val->field('last_name', $lastName, 'Nom')->required()->max(50);
        $val->field('password', $password, 'Mot de passe')->required()->min(8)->max(64)->password();
        $val->field('password_confirmation', $confirmation, 'Confirmation')->required()->confirm($password);

        $errors = $val->getErrors() ?? [];

        // Courriel déjà utilisé (compte actif ou désactivé), seulement si le format du courriel est déjà valide
        if (!isset($errors['email'])) {
            $emailError = $this->emailError($email);
            if ($emailError) {
                $errors['email'] = $emailError;
            }
        }

        if (!empty($errors)) {
            // Erreurs : on réaffiche le formulaire, sans jamais renvoyer le mot de passe
            return View::render('user/register_client', [
                'errors' => $errors,
                'user'   => ['email' => $email, 'first_name' => $firstName, 'last_name' => $lastName]
            ]);
        }

        $model = new User;

        // Le rôle est imposé ici : il n'est jamais lu du formulaire
        $newUser = [
            'first_name'      => $firstName,
            'last_name'       => $lastName,
            'email'           => $email,
            'hashed_password' => $model->hashPassword($password),
            'role'            => 'client'
        ];

        if ($model->insert($newUser)) {
            // Message flash : affiché une seule fois sur la page de connexion
            $_SESSION['flash'] = 'Compte créé avec succès!';
            return View::redirect('login');
        }

        // L'insertion a échoué : page d'erreur avec un message
        return View::render('error', ['message' => "Une erreur est survenue lors de la création du compte."]);
    }

    // Affiche le formulaire d'inscription propriétaire
    public function createOwner() {
        return View::render('user/register_owner');
    }

    // Traite l'inscription propriétaire
    public function storeOwner(array $data) {
        $firstName    = trim($data['first_name'] ?? '');
        $lastName     = trim($data['last_name'] ?? '');
        $email        = trim($data['email'] ?? '');
        $password     = $data['password'] ?? '';
        $confirmation = $data['password_confirmation'] ?? '';

        $val = new Validator;
        $val->field('email', $email, 'Courriel')->required()->email()->max(100);
        $val->field('first_name', $firstName, 'Prénom')->required()->max(50);
        $val->field('last_name', $lastName, 'Nom')->required()->max(50);
        $val->field('password', $password, 'Mot de passe')->required()->min(8)->max(64)->password();
        $val->field('password_confirmation', $confirmation, 'Confirmation')->required()->confirm($password);

        $errors = $val->getErrors() ?? [];

        // Courriel déjà utilisé (compte actif ou désactivé)
        if (!isset($errors['email'])) {
            $emailError = $this->emailError($email);
            if ($emailError) {
                $errors['email'] = $emailError;
            }
        }

        if (!empty($errors)) {
            // Erreurs : on réaffiche le formulaire, sans jamais renvoyer le mot de passe
            return View::render('user/register_owner', [
                'errors' => $errors,
                'user'   => ['email' => $email, 'first_name' => $firstName, 'last_name' => $lastName]
            ]);
        }

        $model = new User;

        // Le rôle est imposé ici : il n'est jamais lu du formulaire
        $newUser = [
            'first_name'      => $firstName,
            'last_name'       => $lastName,
            'email'           => $email,
            'hashed_password' => $model->hashPassword($password),
            'role'            => 'owner'
        ];

        if ($model->insert($newUser)) {
            // Message flash : affiché une seule fois sur la page de connexion
            $_SESSION['flash'] = 'Compte propriétaire créé avec succès!';
            return View::redirect('login');
        }

        // L'insertion a échoué : page d'erreur avec un message
        return View::render('error', ['message' => "Une erreur est survenue lors de la création du compte."]);
    }
}