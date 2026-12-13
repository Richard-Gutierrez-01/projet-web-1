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
                'message' => "Seuls les clients ont accès aux commandes."
            ]);
            return null;
        }

        return $user;
    }

    // GET /user/orders (les commandes du client connecté, de la plus récente à la plus ancienne)
    public function index() {
        $user = $this->requireClient();
        if (!$user) return;

        $orders = (new Order)->selectForUser((int) $user['id']);

        return View::render('order/index', ['orders' => $orders]);
    }

    // GET /user/orders/show?id=6 (le détail d'une commande : ses produits, les quantités et les prix)
    public function show($data = []) {
        $user = $this->requireClient();
        if (!$user) return;

        $id = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT);
        $orderModel = new Order;

        // La requête vérifie aussi que la commande appartient au client : la commande d'un autre client donne la même erreur qu'une commande inexistante
        $order = ($id === false) ? false : $orderModel->selectForUserById($id, (int) $user['id']);

        if (!$order) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette commande n'existe pas."]);
        }

        $order['items'] = $orderModel->selectItems($id);

        return View::render('order/show', [
            'order'      => $order,
            'can_cancel' => (int) $order['can_cancel'] === 1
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

        // 5. Commande réussie : on vide le panier (un 2e clic ne recrée donc pas la commande)
        Cart::clear();

        $_SESSION['flash'] = "Commande réussie! Votre commande $orderNumber a été payée.";
        return View::redirect('user/orders');
    }

    // POST /user/orders/cancel?id=6 (bouton « Annuler la commande » du détail)
    public function cancel($data = [], $params = []) {
        $user = $this->requireClient();
        if (!$user) return;

        $id = filter_var($params['id'] ?? '', FILTER_VALIDATE_INT);
        $orderModel = new Order;

        // Même vérification que show() : la commande doit appartenir au client
        $order = ($id === false) ? false : $orderModel->selectForUserById($id, (int) $user['id']);

        if (!$order) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette commande n'existe pas."]);
        }

        if ($orderModel->cancel($id, (int) $user['id'])) {
            $_SESSION['flash'] = "La commande {$order['order_number']} a été annulée.";
        } else {
            $_SESSION['flash'] = "La commande {$order['order_number']} ne peut plus être annulée.";
        }

        return View::redirect('user/orders/show?id=' . $id);
    }
}