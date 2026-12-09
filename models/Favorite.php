<?php
namespace App\Models;

use App\Models\CRUD;

class Favorite extends CRUD {
    protected $table = 'favorites';
    protected $primaryKey = 'user_id';
    protected $fillable = ['user_id', 'shop_id'];

    // Retourne les crèmeries favorites d'un client pour la page des favoris.
    public function selectByUser(int $userId): array {
        $sql = "SELECT
                    s.id,
                    s.name,
                    s.description,
                    s.street_address,
                    s.postal_code,
                    c.name AS city_name,
                    p.name AS province_name,
                    ROUND(COALESCE(AVG(r.rating), 0), 1) AS average_rating,
                    i.url AS image_url,
                    i.caption AS image_caption
                FROM $this->table AS f
                INNER JOIN shops AS s ON s.id = f.shop_id
                INNER JOIN cities AS c ON c.id = s.city_id
                INNER JOIN provinces AS p ON p.id = c.province_id
                LEFT JOIN reviews AS r ON r.shop_id = s.id
                LEFT JOIN shop_images AS i
                    ON i.shop_id = s.id AND i.position = 1
                WHERE f.user_id = :user_id
                    AND s.is_active = 1
                GROUP BY
                    s.id, s.name, s.description, s.street_address,
                    s.postal_code, c.name, p.name, i.url, i.caption
                ORDER BY s.name ASC";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Vérifie si cette crèmerie figure déjà dans les favoris du client.
    public function existsForUserAndShop(int $userId, int $shopId): bool {
        $sql = "SELECT 1
                FROM $this->table
                WHERE user_id = :user_id AND shop_id = :shop_id
                LIMIT 1";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    // Ajoute une crèmerie aux favoris du client.
    public function insertFavorite(int $userId, int $shopId): bool {
        $sql = "INSERT INTO $this->table (user_id, shop_id)
                VALUES (:user_id, :shop_id)";

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);

            return $stmt->execute();
        } catch (\PDOException $error) {
            // Une insertion concurrente peut avoir déjà créé ce favori.
            return $this->existsForUserAndShop($userId, $shopId);
        }
    }

    // Retire une crèmerie des favoris du client.
    public function deleteFavorite(int $userId, int $shopId): bool {
        $sql = "DELETE FROM $this->table
                WHERE user_id = :user_id AND shop_id = :shop_id";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);

        return $stmt->execute();
    }
}