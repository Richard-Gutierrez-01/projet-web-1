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

        // Vérifie si un autre compte utilise déjà ce courriel.
    public function emailUsedByAnother(string $email, int $userId): bool {
        $sql = "SELECT id FROM $this->table
                WHERE email = :email AND id != :id
                LIMIT 1";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':id', $userId);
        $stmt->execute();

        return $stmt->fetch() !== false;
    }

    // Vérifie l'ancien mot de passe et enregistre le nouveau.
    public function updatePassword(
        int $userId,
        string $oldPassword,
        string $newPassword
    ): bool {
        $user = $this->selectId($userId);

        if (!$user || !password_verify($oldPassword, $user['hashed_password'])) {
            return false;
        }

        $oldHash = $user['hashed_password'];
        $newHash = $this->hashPassword($newPassword);

        $sql = "UPDATE $this->table
                SET hashed_password = :new_hash
                WHERE id = :id AND hashed_password = :old_hash";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':new_hash', $newHash);
        $stmt->bindValue(':id', $userId);
        $stmt->bindValue(':old_hash', $oldHash);
        $stmt->execute();

        return $stmt->rowCount() === 1;
    }

    // Désactive un compte au lieu de le supprimer, pour conserver l'historique des commandes. checkUser() refuse ensuite la connexion, puisque is_active vaut 0.
    public function deactivate(int $userId): bool {
        $sql = "UPDATE $this->table SET is_active = 0 WHERE id = :id";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':id', $userId);
        return $stmt->execute();
    }

    // Réactive un compte désactivé. Réservé à l'administrateur (espace administrateur, sprint 3).
    public function reactivate(int $userId): bool {
        $sql = "UPDATE $this->table SET is_active = 1 WHERE id = :id";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':id', $userId);
        return $stmt->execute();
    }

    // Comptes de l'espace administrateur () $filter : 'client', 'owner', 'inactive' ou '' (tous))
    public function selectForAdmin(string $filter = ''): array {
        $sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.is_active, u.created,
                    (SELECT COUNT(*) FROM shops AS s WHERE s.owner_user_id = u.id) AS shop_count
                FROM users AS u
                WHERE u.role != 'admin'";

        if ($filter === 'client') {
            $sql .= " AND u.role = 'client'";
        } elseif ($filter === 'owner') {
            $sql .= " AND u.role = 'owner'";
        } elseif ($filter === 'inactive') {
            $sql .= " AND u.is_active = 0";
        }

        $sql .= " ORDER BY u.last_name ASC, u.first_name ASC";

        $stmt = $this->query($sql);
        return $stmt->fetchAll();
    }

    // Nombres affichés dans les filtres : tous, clients, propriétaires, désactivés (sans les administrateurs)
    public function countForAdmin(): array {
        $sql = "SELECT COUNT(*) AS total,
                    COALESCE(SUM(role = 'client'), 0) AS clients,
                    COALESCE(SUM(role = 'owner'), 0)  AS owners,
                    COALESCE(SUM(is_active = 0), 0)   AS inactive
                FROM users
                WHERE role != 'admin'";

        $stmt = $this->query($sql);
        return $stmt->fetch();
    }
}