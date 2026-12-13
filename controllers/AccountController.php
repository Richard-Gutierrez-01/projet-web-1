<?php
namespace App\Controllers;

use App\Models\User;
use App\Providers\Validator;
use App\Providers\View;
use App\Models\Shop;

class AccountController {

    // Vérifie la session et retourne le compte connecté.
    private function requireUser(): ?array {
        $fingerprint = md5(
            ($_SERVER['HTTP_USER_AGENT'] ?? '') .
            ($_SERVER['REMOTE_ADDR'] ?? '')
        );

        if (
            !isset($_SESSION['user_id'], $_SESSION['fingerprint']) ||
            !hash_equals($_SESSION['fingerprint'], $fingerprint)
        ) {
            View::redirect('login');
            return null;
        }

        $user = (new User)->selectId((int) $_SESSION['user_id']);

        if (!$user || (int) $user['is_active'] !== 1) {
            session_unset();
            session_destroy();
            View::redirect('login');
            return null;
        }

        return $user;
    }

    // GET /user
    public function show(): void {
        $user = $this->requireUser();
        if (!$user) return;

        View::render('user/show', ['user' => $user]);
    }

    // GET /user/edit
    public function edit(): void {
        $user = $this->requireUser();
        if (!$user) return;

        View::render('user/edit', ['user' => $user]);
    }

    // POST /user/edit
    public function update(array $data): void {
        $user = $this->requireUser();
        if (!$user) return;

        $firstName = trim($data['first_name'] ?? '');
        $lastName = trim($data['last_name'] ?? '');
        $email = trim($data['email'] ?? '');

        $validator = new Validator;
        $validator->field('first_name', $firstName, 'Prénom')->required()->max(50);
        $validator->field('last_name', $lastName, 'Nom')->required()->max(50);
        $validator->field('email', $email, 'Courriel')
            ->required()->email()->max(100);

        $errors = $validator->getErrors() ?? [];
        $model = new User;

        if (
            $email !== '' &&
            $model->emailUsedByAnother($email, (int) $user['id'])
        ) {
            $errors['email'] = 'Cette adresse courriel est déjà utilisée.';
        }

        if (!empty($errors)) {
            View::render('user/edit', [
                'user' => [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email
                ],
                'errors' => $errors
            ]);
            return;
        }

        $model->update([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email
        ], (int) $user['id']);

        $_SESSION['user_first_name'] = $firstName;
        $_SESSION['flash'] = 'Compte modifié avec succès!';
        View::redirect('user');
    }

    // GET /user/password
    public function password(): void {
        $user = $this->requireUser();
        if (!$user) return;

        View::render('user/password');
    }

    // POST /user/password
    public function updatePassword(array $data): void {
        $user = $this->requireUser();
        if (!$user) return;

        $oldPassword = $data['old_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';
        $confirmation = $data['password_confirmation'] ?? '';

        $validator = new Validator;
        $validator->field('old_password', $oldPassword, 'Mot de passe actuel')
            ->required()->max(64);
        $validator->field('new_password', $newPassword, 'Nouveau mot de passe')
            ->required()->min(8)->max(64)->password();
        $validator->field('password_confirmation', $confirmation, 'Confirmation')
            ->required()->max(64)->confirm($newPassword);

        $errors = $validator->getErrors() ?? [];

        if (empty($errors)) {
            $model = new User;

            if (!$model->updatePassword(
                (int) $user['id'],
                $oldPassword,
                $newPassword
            )) {
                $errors['old_password'] = 'Le mot de passe actuel est incorrect.';
            }
        }

        if (!empty($errors)) {
            View::render('user/password', ['errors' => $errors]);
            return;
        }

        $_SESSION['flash'] = 'Mot de passe modifié avec succès!';
        View::redirect('user');
    }

    // Le compte administrateur ne peut pas être désactivé. (retourne true (et affiche la page d'erreur) si c'est l'administrateur)
    private function refuseAdmin(array $user): bool {
        if ($user['role'] === 'admin') {
            http_response_code(403);
            View::render('error', [
                'message' => "Le compte administrateur ne peut pas être désactivé."
            ]);
            return true;
        }
        return false;
    }

    // GET /user/delete
    public function delete(): void {
        $user = $this->requireUser();
        if (!$user) return;

        if ($this->refuseAdmin($user)) return;

        View::render('user/delete');
    }

    // POST /user/delete (le compte est désactivé au lieu d'être supprimé.)
    public function deleteAccount(): void {
        $user = $this->requireUser();
        if (!$user) return;

        if ($this->refuseAdmin($user)) return;

        $userId = (int) $user['id'];

        if ($user['role'] === 'owner') {
            // Propriétaire : ses crèmeries d'abord, puis son compte
            $deactivated = (new Shop)->deactivateByOwner($userId)
                        && (new User)->deactivate($userId);
        } else {
            // Client : seulement son compte
            $deactivated = (new User)->deactivate($userId);
        }

        if (!$deactivated) {
            View::render('user/delete', [
                'errors' => ['message' => 'Le compte n’a pas pu être désactivé.']
            ]);
            return;
        }

        session_unset();
        session_regenerate_id(true);
        $_SESSION['flash'] = 'Compte désactivé avec succès.';
        View::redirect('login');
    }

}