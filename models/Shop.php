<?php
namespace App\Models;
use App\Models\CRUD;

class Shop extends CRUD {
    protected $table = 'shops';
    protected $primaryKey = 'id';
    protected $fillable = ['owner_user_id', 'name', 'description', 'street_address',
                           'city_id', 'postal_code', 'latitude', 'longitude'];

                           
    // Crèmeries de la page d'accueil, triées par nom
    // Ajoute la ville, la province, la note moyenne et la première image
    public function selectHome(): array {
        $sql = "SELECT s.id, s.name, s.description, s.street_address, s.postal_code,
                       c.name AS city_name,
                       p.name AS province_name,
                       ROUND(COALESCE(r.average_rating, 0), 1) AS average_rating,
                       i.url AS image_url,
                       i.caption AS image_caption
                FROM shops AS s
                INNER JOIN cities AS c ON c.id = s.city_id
                INNER JOIN provinces AS p ON p.id = c.province_id
                LEFT JOIN (
                    SELECT shop_id, AVG(rating) AS average_rating
                    FROM reviews
                    GROUP BY shop_id
                ) AS r ON r.shop_id = s.id
                LEFT JOIN shop_images AS i ON i.shop_id = s.id AND i.position = 1
                WHERE s.is_active = 1
                ORDER BY s.name ASC";
        $stmt = $this->query($sql);
        return $stmt->fetchAll();
    }

    // Catégories d'une crèmerie (avec le nom de l'icône)
    public function selectCategories($shopId): array {
        $sql = "SELECT c.id, c.name, c.icon
                FROM shop_categories AS sc
                INNER JOIN categories AS c ON c.id = sc.category_id
                WHERE sc.shop_id = :shop_id
                ORDER BY c.name ASC";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}