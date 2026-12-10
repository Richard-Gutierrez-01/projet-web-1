<?php
namespace App\Models;

use App\Models\CRUD;

class Product extends CRUD {

    protected $table = 'products';
    protected $primaryKey = 'id';
    protected $fillable = ['shop_id', 'name', 'price'];

    // Produits actifs d'une crèmerie pour l'édition du menu.
    public function selectActiveForShop(int $shopId): array {
        $sql = "SELECT id, shop_id, name, price, is_active,
                    EXISTS (
                        SELECT 1
                        FROM order_items oi
                        WHERE oi.product_id = products.id
                    ) AS has_orders
                FROM products
                WHERE shop_id = :shop_id
                  AND is_active = 1
                ORDER BY id ASC";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Ajoute un produit actif.
    public function insertProduct(int $shopId, string $name, string $price): bool {
        $sql = "INSERT INTO products (shop_id, name, price, is_active)
                VALUES (:shop_id, :name, :price, 1)";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':price', $price);

        return $stmt->execute();
    }

    // Ajoute plusieurs produits actifs en une transaction.
    public function insertMultiple(int $shopId, array $items): bool {
        try {
            $this->beginTransaction();

            $sql = "INSERT INTO products (shop_id, name, price, is_active)
                    VALUES (:shop_id, :name, :price, 1)";
            $stmt = $this->prepare($sql);

            foreach ($items as $item) {
                $stmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);
                $stmt->bindValue(':name', $item['name']);
                $stmt->bindValue(':price', $item['price']);
                $stmt->execute();
            }

            $this->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }
            return false;
        }
    }

    // Met à jour les produits existants et insère les nouveaux pour une crèmerie.
    public function saveMenu(int $shopId, array $existingItems, array $newItems): bool {
        try {
            $this->beginTransaction();

            $updateSql = "UPDATE products
                          SET name = :name, price = :price
                          WHERE id = :id
                            AND shop_id = :shop_id
                            AND is_active = 1";
            $updateStmt = $this->prepare($updateSql);

            foreach ($existingItems as $item) {
                $updateStmt->bindValue(':name', $item['name']);
                $updateStmt->bindValue(':price', $item['price']);
                $updateStmt->bindValue(':id', (int) $item['id'], \PDO::PARAM_INT);
                $updateStmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);
                $updateStmt->execute();
            }

            $insertSql = "INSERT INTO products (shop_id, name, price, is_active)
                          VALUES (:shop_id, :name, :price, 1)";
            $insertStmt = $this->prepare($insertSql);

            foreach ($newItems as $item) {
                $insertStmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);
                $insertStmt->bindValue(':name', $item['name']);
                $insertStmt->bindValue(':price', $item['price']);
                $insertStmt->execute();
            }

            $this->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }
            return false;
        }
    }

    // Supprime définitivement un produit sans commande,
    // ou le désactive s'il est déjà associé à une commande.
    public function deleteOrDeactivate(int $id, int $shopId): bool {
        try {
            $this->beginTransaction();

            $sql = "SELECT id
                    FROM products
                    WHERE id = :id AND shop_id = :shop_id
                    FOR UPDATE";

            $stmt = $this->prepare($sql);
            $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
            $stmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);
            $stmt->execute();

            if (!$stmt->fetch()) {
                $this->rollBack();
                return false;
            }

            $sql = "SELECT COUNT(*)
                    FROM order_items
                    WHERE product_id = :product_id";

            $stmt = $this->prepare($sql);
            $stmt->bindValue(':product_id', $id, \PDO::PARAM_INT);
            $stmt->execute();

            $hasOrders = (int) $stmt->fetchColumn() > 0;

            if ($hasOrders) {
                $sql = "UPDATE products
                        SET is_active = 0
                        WHERE id = :id AND shop_id = :shop_id";
            } else {
                $sql = "DELETE FROM products
                        WHERE id = :id AND shop_id = :shop_id";
            }

            $stmt = $this->prepare($sql);
            $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
            $stmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);
            $stmt->execute();

            $this->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }
            return false;
        }
    }

    // Supprime ou désactive tous les produits d'une crèmerie.
    public function deleteOrDeactivateAllForShop(int $shopId): bool {
        $products = $this->selectActiveForShop($shopId);

        foreach ($products as $product) {
            if (!$this->deleteOrDeactivate((int) $product['id'], $shopId)) {
                return false;
            }
        }

        return true;
    }
}