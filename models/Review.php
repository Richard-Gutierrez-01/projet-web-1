<?php
namespace App\Models;

use App\Models\CRUD;

class Review extends CRUD {
    protected $table = 'reviews';
    protected $primaryKey = 'id';
    protected $fillable = ['shop_id', 'user_id', 'rating', 'text'];

    // Vérifie si le client a déjà publié un avis sur cette crèmerie.
    public function existsForUserAndShop(int $userId, int $shopId): bool {
        $sql = "SELECT id
                FROM $this->table
                WHERE user_id = :user_id AND shop_id = :shop_id
                LIMIT 1";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    // Enregistre un avis.
    public function insertReview(
        int $shopId,
        int $userId,
        int $rating,
        string $text
    ): bool {
        $sql = "INSERT INTO $this->table (shop_id, user_id, rating, text)
                VALUES (:shop_id, :user_id, :rating, :text)";

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindValue(':shop_id', $shopId);
            $stmt->bindValue(':user_id', $userId);
            $stmt->bindValue(':rating', $rating);
            $stmt->bindValue(':text', $text);

            return $stmt->execute();
        } catch (\PDOException $error) {
            return false;
        }
    }
}