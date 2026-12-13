<?php
namespace App\Models;

use App\Models\CRUD;

class Order extends CRUD {

    protected $table = 'orders';
    protected $primaryKey = 'id';
    protected $fillable = ['user_id', 'shop_id', 'order_number', 'status'];

    // Crée une commande payée et ses lignes, dans une transaction : tout est enregistré, ou rien.
    public function createWithItems(int $userId, int $shopId, array $items): string|false {
        try {
            $this->beginTransaction();

            // 1. La commande, avec un numéro temporaire unique (le vrai dépend de l'id)
            $sql = "INSERT INTO orders (user_id, shop_id, order_number, status)
                    VALUES (:user_id, :shop_id, :order_number, 'payee')";
            $stmt = $this->prepare($sql);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->bindValue(':shop_id', $shopId, \PDO::PARAM_INT);
            $stmt->bindValue(':order_number', uniqid());
            $stmt->execute();

            $orderId = (int) $this->lastInsertId();

            // 2. Le vrai numéro, même format que les seeds : CMD-année-id sur 4 chiffres
            $orderNumber = 'CMD-' . date('Y') . '-' . str_pad($orderId, 4, '0', STR_PAD_LEFT);

            $sql = "UPDATE orders SET order_number = :order_number WHERE id = :id";
            $stmt = $this->prepare($sql);
            $stmt->bindValue(':order_number', $orderNumber);
            $stmt->bindValue(':id', $orderId, \PDO::PARAM_INT);
            $stmt->execute();

            // 3. Les lignes de la commande, avec le prix au moment de l'achat
            $sql = "INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                    VALUES (:order_id, :product_id, :quantity, :unit_price)";
            $stmt = $this->prepare($sql);

            foreach ($items as $item) {
                $stmt->bindValue(':order_id', $orderId, \PDO::PARAM_INT);
                $stmt->bindValue(':product_id', $item['product_id'], \PDO::PARAM_INT);
                $stmt->bindValue(':quantity', $item['quantity'], \PDO::PARAM_INT);
                $stmt->bindValue(':unit_price', $item['unit_price']);
                $stmt->execute();
            }

            $this->commit();
            return $orderNumber;

        } catch (\Throwable $error) {
            // Une erreur : on annule tout ce qui a été fait depuis beginTransaction()
            if ($this->inTransaction()) {
                $this->rollBack();
            }
            return false;
        }
    }
}