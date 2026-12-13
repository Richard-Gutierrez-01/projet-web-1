<?php
namespace App\Models;

use App\Models\CRUD;

class Order extends CRUD {

    protected $table = 'orders';
    protected $primaryKey = 'id';
    protected $fillable = ['user_id', 'shop_id', 'order_number', 'status'];

    // Colonnes communes à la liste et au détail :
    // le nom de la crèmerie, le total (vue order_totals) et si la commande peut être annulée (payée et passée depuis moins de 24 h)
    private const ORDER_COLUMNS = "o.id, o.order_number, o.status, o.created, o.shop_id,
                    s.name AS shop_name,
                    s.is_active AS shop_is_active,
                    t.total_amount AS total,
                    (o.status = 'payee' AND o.created >= NOW() - INTERVAL 24 HOUR) AS can_cancel";

    // Les commandes d'un client, de la plus récente à la plus ancienne
    public function selectForUser(int $userId): array {
        $sql = "SELECT " . self::ORDER_COLUMNS . "
                FROM orders AS o
                INNER JOIN shops AS s ON s.id = o.shop_id
                INNER JOIN order_totals AS t ON t.order_id = o.id
                WHERE o.user_id = :user_id
                ORDER BY o.created DESC, o.id DESC";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Une commande, seulement si elle appartient au client (sinon false)
    public function selectForUserById(int $id, int $userId) {
        $sql = "SELECT " . self::ORDER_COLUMNS . "
                FROM orders AS o
                INNER JOIN shops AS s ON s.id = o.shop_id
                INNER JOIN order_totals AS t ON t.order_id = o.id
                WHERE o.id = :id AND o.user_id = :user_id";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    // Les produits d'une commande, avec le prix payé au moment de l'achat
    public function selectItems(int $orderId): array {
        $sql = "SELECT p.name, oi.quantity, oi.unit_price AS price
                FROM order_items AS oi
                INNER JOIN products AS p ON p.id = oi.product_id
                WHERE oi.order_id = :order_id
                ORDER BY p.name ASC";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':order_id', $orderId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }


    // $items : [['product_id' => 43, 'quantity' => 2, 'unit_price' => '5.25'], ...]
    // Retourne le numéro de la commande (ex. : CMD-2026-0006), ou false en cas d'erreur.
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

    // Annule une commande : seulement si elle appartient au client, est payée et a été passée il y a moins de 24 h (retourne true si la commande a bien été annulée)
    public function cancel(int $id, int $userId): bool {
        $sql = "UPDATE orders
                SET status = 'annulee'
                WHERE id = :id
                  AND user_id = :user_id
                  AND status = 'payee'
                  AND created >= NOW() - INTERVAL 24 HOUR";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        // rowCount() = le nombre de lignes modifiées : 1 si l'annulation a fonctionné, 0 sinon
        return $stmt->rowCount() === 1;
    }
}