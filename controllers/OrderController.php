<?php
namespace App\Controllers;

use App\Providers\View;

class OrderController {

    // GABARIT : commandes d'exemple, utilisées par index() et show().
    // À IMPLÉMENTER (sprint 3) : les vraies commandes du client connecté
    // (tables orders et order_items, et la vue order_totals pour le total).
    private function sampleOrders(): array {
        return [
            5247 => [
                'id' => 5247,
                'shop_id' => 9,
                'shop_name' => 'Chaeban Ice Cream',
                'created' => '2026-07-26 14:30:00',
                'status' => 'payee',
                'items' => [
                    ['name' => 'Boule double',               'price' => 5.25, 'quantity' => 10],
                    ['name' => 'Cornet gaufré (supplément)', 'price' => 3.45, 'quantity' => 3],
                    ['name' => 'Lait frappé',                'price' => 8.75, 'quantity' => 5],
                    ['name' => 'Sorbet du moment',           'price' => 4.75, 'quantity' => 2]
                ]
            ],
            1234 => [
                'id' => 1234,
                'shop_id' => 8,
                'shop_name' => "Dandy's Artisan Ice Cream",
                'created' => '2026-06-23 19:05:00',
                'status' => 'annulee',
                'items' => [
                    ['name' => 'Boule simple', 'price' => 4.75, 'quantity' => 3],
                    ['name' => 'Lait frappé',  'price' => 7.50, 'quantity' => 1]
                ]
            ],
            974 => [
                'id' => 974,
                'shop_id' => 11,
                'shop_name' => 'Moo Shu Ice Cream & Kitchen',
                'created' => '2026-05-31 16:45:00',
                'status' => 'payee',
                'items' => [
                    ['name' => 'Boule double',               'price' => 6.95, 'quantity' => 2],
                    ['name' => 'Cornet gaufré (supplément)', 'price' => 1.50, 'quantity' => 2]
                ]
            ]
        ];
    }

    // Total d'une commande : la somme des sous-totals
    private function orderTotal(array $items): float {
        $total = 0;
        foreach ($items as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        return $total;
    }

    // GET /user/orders (Les commandes du client, de la plus récente à la plus ancienne)
    public function index() {
        $orders = [];
        foreach ($this->sampleOrders() as $order) {
            $order['total'] = $this->orderTotal($order['items']);
            $orders[] = $order;
        }

        return View::render('order/index', ['orders' => $orders]);
    }

    // GET /user/orders/show?id=5247 (Le détail d'une commande : ses produits, les quantités et les prix)
    public function show($data = []) {
        $orders = $this->sampleOrders();
        $id = (int) ($data['id'] ?? 0);

        // Commande inexistante → page d'erreur
        if (!isset($orders[$id])) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette commande n'existe pas."]);
        }

        $order = $orders[$id];
        $order['total'] = $this->orderTotal($order['items']);

        // À IMPLÉMENTER (sprint 3) : annulation possible seulement si la commande est payée
        $canCancel = $order['status'] === 'payee';

        return View::render('order/show', [
            'order'      => $order,
            'can_cancel' => $canCancel
        ]);
    }
}