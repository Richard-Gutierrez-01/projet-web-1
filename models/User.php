<?php
namespace App\Models;
use App\Models\CRUD;

class User extends CRUD {
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $fillable = ['first_name', 'last_name', 'email', 'hashed_password', 'role'];

    // Hachage du mot de passe (servira pour l'inscription)
    public function hashPassword(string $password, int $cost = 10): string {
        $options = ['cost' => $cost];
        return password_hash($password, PASSWORD_BCRYPT, $options);
    }

    // Connexion : vérifie le courriel et le mot de passe, puis crée la session
    public function checkUser(string $email, string $password): bool {
        $user = $this->unique('email', $email);

        // Le compte doit exister, être actif et avoir le bon mot de passe
        if ($user && $user['is_active'] == 1 && password_verify($password, $user['hashed_password'])) {
            session_regenerate_id();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_first_name'] = $user['first_name'];
            $_SESSION['user_role'] = $user['role'];
            // Empreinte : navigateur + adresse IP (contre le vol de session)
            $_SESSION['fingerprint'] = md5($_SERVER['HTTP_USER_AGENT'].$_SERVER['REMOTE_ADDR']);
            return true;
        }
        return false;
    }
}