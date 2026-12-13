<?php
namespace App\Controllers;

use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use App\Providers\Cart;
use App\Providers\View;

class OrderController {

    // Vérifie la session et retourne le client connecté. Même principe que requireClient() dans ReviewController.
    private function requireClient(): ?array {
        $fingerprint = md5(
            ($_SERVER['HTTP_USER_AGENT'] ?? '') .
            ($_SERVER['REMOTE_ADDR'] ?? '')
        );

        if (
            !isset($_SESSION['user_id'], $_SESSION['fingerprint']) ||
            !hash_equals($_SESSION['fingerprint'], $fingerprint)
        ) {
            View::redirect('login');
            return null;
        }

        $user = (new User)->selectId((int) $_SESSION['user_id']);

        if (!$user || (int) $user['is_active'] !== 1) {
            session_unset();
            session_destroy();
            View::redirect('login');
            return null;
        }

        if ($user['role'] !== 'client') {
            http_response_code(403);
            View::render('error', [
                'message' => "Seuls les clients peuvent passer une commande."
            ]);
            return null;
        }

        return $user;
    }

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

    // POST /order/create (bouton « Commander » du panier). Le paiement est simulé : la commande est enregistrée comme payée.
    public function store($data = []) {
        $user = $this->requireClient();
        if (!$user) return;

        $cart = Cart::get();

        if (empty($cart['items'])) {
            $_SESSION['flash'] = 'Votre panier est vide.';
            return View::redirect('cart');
        }

        // 1. Applique les quantités du formulaire (le client a pu les changer sans cliquer « Mettre à jour »)
        $quantities = Cart::cleanQuantities($data['quantities'] ?? [], array_keys($cart['items']));

        $cartItems = $cart['items'];
        foreach ($quantities as $productId => $quantity) {
            if ($quantity === 0) {
                unset($cartItems[$productId]);
            } else {
                $cartItems[$productId] = $quantity;
            }
        }

        // 2. La crèmerie doit encore être active (selectDetail() ne retourne que les crèmeries actives)
        $shopModel = new Shop;
        $shop = $shopModel->selectDetail($cart['shop_id']);

        if (!$shop) {
            Cart::clear();
            $_SESSION['flash'] = "Cette crèmerie n'est plus disponible. Votre panier a été vidé.";
            return View::redirect('cart');
        }

        // 3. Les prix viennent de la base de données, jamais du formulaire ni de la session
        $items = [];
        foreach ($shopModel->selectProducts($cart['shop_id']) as $product) {
            $productId = (int) $product['id'];

            if (isset($cartItems[$productId])) {
                $items[] = [
                    'product_id' => $productId,
                    'quantity'   => $cartItems[$productId],
                    'unit_price' => $product['price']
                ];
            }
        }

        if (empty($items)) {
            Cart::clear();
            $_SESSION['flash'] = 'Aucun produit de votre panier n\'est disponible. Votre panier a été vidé.';
            return View::redirect('cart');
        }

        // 4. Crée la commande et ses lignes
        $orderNumber = (new Order)->createWithItems((int) $user['id'], $cart['shop_id'], $items);

        if ($orderNumber === false) {
            $_SESSION['flash'] = 'Votre commande n\'a pas pu être enregistrée. Veuillez réessayer.';
            return View::redirect('cart');
        }

        // 5. Commande réussie : on vide le panier 
        Cart::clear();

        $_SESSION['flash'] = "Commande réussie! Votre commande $orderNumber a été payée.";
        return View::redirect('user/orders');
    }
}