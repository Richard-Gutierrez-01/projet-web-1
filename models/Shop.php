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
                    ROUND(COALESCE(AVG(r.rating), 0), 1) AS average_rating,
                    i.url AS image_url,
                    i.caption AS image_caption
                FROM shops AS s
                INNER JOIN cities AS c ON c.id = s.city_id
                INNER JOIN provinces AS p ON p.id = c.province_id
                LEFT JOIN reviews AS r ON r.shop_id = s.id
                LEFT JOIN shop_images AS i ON i.shop_id = s.id AND i.position = 1
                WHERE s.is_active = 1
                GROUP BY s.id, s.name, s.description, s.street_address, s.postal_code,
                        c.name, p.name, i.url, i.caption
                ORDER BY s.name ASC";
        $stmt = $this->query($sql);
        return $stmt->fetchAll();
    }

    // Crèmeries actives d'un propriétaire (page Mes crèmeries)
    // Même requête que selectHome(), filtrée sur le propriétaire
    public function selectOwned(int $ownerId): array {
        $sql = "SELECT s.id, s.name, s.description, s.street_address, s.postal_code,
                    c.name AS city_name,
                    p.name AS province_name,
                    ROUND(COALESCE(AVG(r.rating), 0), 1) AS average_rating,
                    i.url AS image_url,
                    i.caption AS image_caption
                FROM shops AS s
                INNER JOIN cities AS c ON c.id = s.city_id
                INNER JOIN provinces AS p ON p.id = c.province_id
                LEFT JOIN reviews AS r ON r.shop_id = s.id
                LEFT JOIN shop_images AS i ON i.shop_id = s.id AND i.position = 1
                WHERE s.is_active = 1 AND s.owner_user_id = :owner_id
                GROUP BY s.id, s.name, s.description, s.street_address, s.postal_code,
                        c.name, p.name, i.url, i.caption
                ORDER BY s.name ASC";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':owner_id', $ownerId);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Une crèmerie active à modifier, seulement si elle appartient au propriétaire
    // Ajoute la province (par la ville) pour présélectionner le menu, retourne false si la crèmerie n'existe pas ou appartient à quelqu'un d'autre
    public function selectForEdit(int $id, int $ownerId) {
        $sql = "SELECT s.id, s.name, s.description, s.street_address, s.city_id, s.postal_code,
                    c.province_id
                FROM shops AS s
                INNER JOIN cities AS c ON c.id = s.city_id
                WHERE s.id = :id AND s.owner_user_id = :owner_id AND s.is_active = 1";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->bindValue(':owner_id', $ownerId);
        $stmt->execute();
        return $stmt->fetch();
    }


    // Une seule crèmerie active, avec sa ville, sa province et sa note moyenne et retourne false si l'id n'existe pas ou si la crèmerie est désactivée
    public function selectDetail($id) {
        $sql = "SELECT s.id, s.owner_user_id, s.name, s.description, s.street_address,
                    s.postal_code, s.latitude, s.longitude,
                    c.name AS city_name,
                    p.name AS province_name,
                    ROUND(COALESCE(AVG(r.rating), 0), 1) AS average_rating,
                    COUNT(r.id) AS review_count
                FROM shops AS s
                INNER JOIN cities AS c ON c.id = s.city_id
                INNER JOIN provinces AS p ON p.id = c.province_id
                LEFT JOIN reviews AS r ON r.shop_id = s.id
                WHERE s.id = :id AND s.is_active = 1
                GROUP BY s.id, s.owner_user_id, s.name, s.description, s.street_address,
                        s.postal_code, s.latitude, s.longitude, c.name, p.name";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        return $stmt->fetch();
    }

    // Images d'une crèmerie (jusqu'à 3), dans l'ordre de leur position
    public function selectImages($shopId): array {
        $sql = "SELECT url, caption, position
                FROM shop_images
                WHERE shop_id = :shop_id
                ORDER BY position ASC";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Menu d'une crèmerie : seulement les produits actifs, triés par nom
    public function selectProducts($shopId): array {
        $sql = "SELECT id, name, price
                FROM products
                WHERE shop_id = :shop_id AND is_active = 1
                ORDER BY name ASC";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Avis d'une crèmerie, avec le prénom de l'auteur, du plus récent au plus ancien
    public function selectReviews($shopId): array {
        $sql = "SELECT r.id, r.rating, r.text, r.created,
                    u.first_name AS author_first_name
                FROM reviews AS r
                INNER JOIN users AS u ON u.id = r.user_id
                WHERE r.shop_id = :shop_id
                ORDER BY r.created DESC";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();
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

    // Ajoute une image à une crèmerie (position 1, 2 ou 3)
    // Une légende vide est enregistrée comme NULL
    public function insertImage(int $shopId, string $url, string $caption, int $position): bool {
        $sql = "INSERT INTO shop_images (shop_id, url, caption, position)
                VALUES (:shop_id, :url, :caption, :position)";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->bindValue(':url', $url);
        $stmt->bindValue(':caption', $caption === '' ? null : $caption);
        $stmt->bindValue(':position', $position);
        return $stmt->execute();
    }

    // Associe une catégorie à une crèmerie
    public function insertCategory(int $shopId, int $categoryId): bool {
        $sql = "INSERT INTO shop_categories (shop_id, category_id)
                VALUES (:shop_id, :category_id)";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->bindValue(':category_id', $categoryId);
        return $stmt->execute();
    }

    // Retire toutes les images d'une crèmerie (avant de réenregistrer les nouvelles)
    public function deleteImages(int $shopId): bool {
        $sql = "DELETE FROM shop_images WHERE shop_id = :shop_id";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId);
        return $stmt->execute();
    }

    // Retire toutes les catégories d'une crèmerie (avant de réenregistrer les nouvelles)
    public function deleteCategories(int $shopId): bool {
        $sql = "DELETE FROM shop_categories WHERE shop_id = :shop_id";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId);
        return $stmt->execute();
    }

    // Désactive une crèmerie, seulement si elle appartient au propriétaire, Elle disparaît de l'accueil et de Mes crèmeries (WHERE s.is_active = 1)
    // Ses commandes, avis et images restent dans la BD ; l'admin pourra la réactiver
    public function deactivate(int $id, int $ownerId): bool {
        $sql = "UPDATE shops SET is_active = 0
                WHERE id = :id AND owner_user_id = :owner_id";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->bindValue(':owner_id', $ownerId);
        return $stmt->execute();
    }


    // Désactive toutes les crèmeries d'un propriétaire. Elles disparaissent de l'accueil grâce au WHERE s.is_active = 1 de selectHome().
    public function deactivateByOwner(int $ownerId): bool {
        $sql = "UPDATE shops SET is_active = 0 WHERE owner_user_id = :owner_id";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':owner_id', $ownerId);
        return $stmt->execute();
    }
    
    // Recherche et filtre les crèmeries actives (accueil et API /api/shops)
    // Retourne false si la province, la ville, une catégorie ou le tri est invalide
    public function search(array $filters = [], string $sort = 'name') {
        $search = trim((string)($filters['search'] ?? ''));
        $provinceId = trim((string)($filters['province_id'] ?? ''));
        $cityId = isset($filters['city_id']) && $filters['city_id'] !== '' ? (int)$filters['city_id'] : 0;

        $rawCategories = $filters['categories'] ?? [];
        $categoryIds = [];
        if (is_array($rawCategories)) {
            foreach ($rawCategories as $catId) {
                $id = (int)$catId;
                if ($id > 0 && !in_array($id, $categoryIds, true)) {
                    $categoryIds[] = $id;
                }
            }
        }

        if ($provinceId !== '') {
            $stmt = $this->prepare("SELECT 1 FROM provinces WHERE id = :id");
            $stmt->bindValue(':id', $provinceId);
            $stmt->execute();
            if (!$stmt->fetch()) {
                return false;
            }
        }

        if ($cityId > 0) {
            $stmt = $this->prepare("SELECT 1 FROM cities WHERE id = :id");
            $stmt->bindValue(':id', $cityId);
            $stmt->execute();
            if (!$stmt->fetch()) {
                return false;
            }
        }

        foreach ($categoryIds as $categoryId) {
            $stmt = $this->prepare("SELECT 1 FROM categories WHERE id = :id");
            $stmt->bindValue(':id', $categoryId);
            $stmt->execute();
            if (!$stmt->fetch()) {
                return false;
            }
        }

        switch ($sort) {
            case 'rating':
                $orderBy = "ORDER BY average_rating DESC, s.name ASC, s.id ASC";
                break;
            case 'newest':
                $orderBy = "ORDER BY s.created DESC, s.name ASC, s.id ASC";
                break;
            case 'province':
                $orderBy = "ORDER BY p.name ASC, c.name ASC, s.name ASC, s.id ASC";
                break;
            case 'name':
                $orderBy = "ORDER BY s.name ASC, s.id ASC";
                break;
            case 'proximity':
                if (!isset($filters['latitude'], $filters['longitude'])) {
                    return false;
                }
                $orderBy = "ORDER BY
                    POW(SIN(RADIANS(c.latitude - :lat1) / 2), 2)
                    + COS(RADIANS(:lat2)) * COS(RADIANS(c.latitude))
                    * POW(SIN(RADIANS(c.longitude - :lng) / 2), 2) ASC,
                    s.name ASC, s.id ASC";
                break;
            default:
                return false;
        }

        $sql = "SELECT s.id, s.name, s.description, s.street_address, s.postal_code,
                    c.name AS city_name,
                    p.name AS province_name,
                    ROUND(COALESCE(AVG(r.rating), 0), 1) AS average_rating,
                    i.url AS image_url,
                    i.caption AS image_caption
                FROM shops AS s
                INNER JOIN cities AS c ON c.id = s.city_id
                INNER JOIN provinces AS p ON p.id = c.province_id
                LEFT JOIN reviews AS r ON r.shop_id = s.id
                LEFT JOIN shop_images AS i ON i.shop_id = s.id AND i.position = 1
                WHERE s.is_active = 1";

        $params = [];

        if ($search !== '') {
            $sql .= " AND (s.name LIKE :search_name OR s.description LIKE :search_desc)";
            $pattern = '%' . $search . '%';
            $params[':search_name'] = $pattern;
            $params[':search_desc'] = $pattern;
        }

        if ($provinceId !== '') {
            $sql .= " AND c.province_id = :province_id";
            $params[':province_id'] = $provinceId;
        }

        if ($cityId > 0) {
            $sql .= " AND s.city_id = :city_id";
            $params[':city_id'] = $cityId;
        }

        if (!empty($categoryIds)) {
            $placeholders = [];
            foreach ($categoryIds as $index => $categoryId) {
                $key = ':cat_' . $index;
                $placeholders[] = $key;
                $params[$key] = $categoryId;
            }
            $sql .= " AND s.id IN (
                        SELECT sc.shop_id
                        FROM shop_categories AS sc
                        WHERE sc.category_id IN (" . implode(', ', $placeholders) . ")
                        GROUP BY sc.shop_id
                        HAVING COUNT(DISTINCT sc.category_id) = :cat_count
                      )";
            $params[':cat_count'] = count($categoryIds);
        }

        if ($sort === 'proximity') {
            $params[':lat1'] = (float)$filters['latitude'];
            $params[':lat2'] = (float)$filters['latitude'];
            $params[':lng'] = (float)$filters['longitude'];
        }

        $sql .= " GROUP BY s.id, s.name, s.description, s.street_address, s.postal_code,
                           c.name, p.name, c.latitude, c.longitude, s.created, i.url, i.caption
                  $orderBy";

        $stmt = $this->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

        // Crèmeries de l'espace administrateur, avec la ville, le propriétaire et le nombre de commandes.
    // $filter : 'active', 'inactive' ou '' (toutes). Seuls des morceaux de SQL fixes sont ajoutés à la requête, jamais la valeur reçue.
    public function selectForAdmin(string $filter = ''): array {
        $sql = "SELECT s.id, s.name, s.is_active,
                    c.name AS city_name,
                    u.first_name AS owner_first_name,
                    u.last_name AS owner_last_name,
                    (SELECT COUNT(*) FROM orders AS o WHERE o.shop_id = s.id) AS order_count
                FROM shops AS s
                INNER JOIN cities AS c ON c.id = s.city_id
                INNER JOIN users AS u ON u.id = s.owner_user_id";

        if ($filter === 'active') {
            $sql .= " WHERE s.is_active = 1";
        } elseif ($filter === 'inactive') {
            $sql .= " WHERE s.is_active = 0";
        }

        $sql .= " ORDER BY s.name ASC";

        $stmt = $this->query($sql);
        return $stmt->fetchAll();
    }

    // Nombres affichés dans les filtres : toutes, actives, désactivées
    public function countForAdmin(): array {
        $sql = "SELECT COUNT(*) AS total,
                    COALESCE(SUM(is_active = 1), 0) AS active,
                    COALESCE(SUM(is_active = 0), 0) AS inactive
                FROM shops";

        $stmt = $this->query($sql);
        return $stmt->fetch();
    }

    // Désactive (false) ou réactive (true) n'importe quelle crèmerie. Réservé à l'administrateur.
    public function setActiveByAdmin(int $id, bool $isActive): bool {
        $sql = "UPDATE shops SET is_active = :is_active WHERE id = :id";
        $stmt = $this->prepare($sql);
        $stmt->bindValue(':is_active', $isActive ? 1 : 0, \PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        return $stmt->execute();
    }

    // Supprime une crèmerie, seulement si elle n'a aucune commande
    // Ses images, catégories, produits, avis et favoris sont supprimés aussi (ON DELETE CASCADE dans la base).
    public function deleteWithoutOrders(int $id): bool {
        try {
            $sql = "DELETE FROM shops
                    WHERE id = :id
                      AND NOT EXISTS (SELECT 1 FROM orders WHERE orders.shop_id = shops.id)";
            $stmt = $this->prepare($sql);
            $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() === 1;
        } catch (\Throwable $error) {
            // Ex. : la base refuse la suppression (clé étrangère)
            return false;
        }
    }
}