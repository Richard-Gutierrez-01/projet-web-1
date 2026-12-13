<?php
namespace App\Controllers;

use App\Models\Shop;
use App\Models\User;
use App\Providers\Cart;
use App\Providers\View;

class CartController {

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
                'message' => "Seuls les clients peuvent utiliser le panier."
            ]);
            return null;
        }

        return $user;
    }

    // Retourne les id des produits actifs d'une crèmerie 
    private function productIds(array $products): array {
        $ids = [];
        foreach ($products as $product) {
            $ids[] = (int) $product['id'];
        }
        return $ids;
    }

    // GET /cart
    public function show() {
        $user = $this->requireClient();
        if (!$user) return;

        $cart = Cart::get();

        // Panier vide
        if (empty($cart['items'])) {
            return View::render('cart/show', ['cart' => ['items' => []]]);
        }

        $shopModel = new Shop;

        // selectDetail() retourne seulement une crèmerie active
        $shop = $shopModel->selectDetail($cart['shop_id']);

        if (!$shop) {
            Cart::clear();
            $_SESSION['flash'] = "Cette crèmerie n'est plus disponible. Votre panier a été vidé.";
            return View::redirect('cart');
        }

        // On relit les produits dans la base : nom et prix à jour (Un produit retiré du menu depuis l'ajout disparaît du panier)
        $items = [];
        $keptItems = [];
        $total = 0;

        foreach ($shopModel->selectProducts($cart['shop_id']) as $product) {
            $productId = (int) $product['id'];

            if (isset($cart['items'][$productId])) {
                $quantity = $cart['items'][$productId];

                $items[] = [
                    'product_id' => $productId,
                    'name'       => $product['name'],
                    'price'      => $product['price'],
                    'quantity'   => $quantity
                ];

                $keptItems[$productId] = $quantity;
                $total += $product['price'] * $quantity;
            }
        }

        // Met la session à jour si des produits ont été retirés du menu
        Cart::save($cart['shop_id'], $keptItems);

        return View::render('cart/show', [
            'cart' => [
                'shop'  => ['id' => $shop['id'], 'name' => $shop['name']],
                'items' => $items,
                'total' => $total
            ]
        ]);
    }

    // POST /cart/add (formulaire du menu, sur la fiche d'une crèmerie)
    public function store($data = []) {
        $user = $this->requireClient();
        if (!$user) return;

        $shopId = filter_var($data['shop_id'] ?? '', FILTER_VALIDATE_INT);
        $shopModel = new Shop;
        $shop = ($shopId === false) ? false : $shopModel->selectDetail($shopId);

        if (!$shop) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
        }

        $allowedIds = $this->productIds($shopModel->selectProducts($shopId));
        $quantities = Cart::cleanQuantities($data['quantities'] ?? [], $allowedIds);

        // On garde seulement les produits choisis 
        $chosen = [];
        foreach ($quantities as $productId => $quantity) {
            if ($quantity > 0) {
                $chosen[$productId] = $quantity;
            }
        }

        if (empty($chosen)) {
            $_SESSION['flash'] = 'Choisissez au moins un produit.';
            return View::redirect('shops/show?id=' . $shopId);
        }

        $cart = Cart::get();

        // Règle : un panier contient seulement les produits d'une crèmerie
        if (!empty($cart['items']) && $cart['shop_id'] !== $shopId) {
            $_SESSION['flash'] = "Votre panier contient déjà les produits d'une autre crèmerie. Commandez-les ou videz votre panier avant d'ajouter ceux-ci.";
            return View::redirect('shops/show?id=' . $shopId);
        }

        // Ajoute aux quantités déjà dans le panier, sans dépasser 99
        $items = $cart['items'];
        foreach ($chosen as $productId => $quantity) {
            $items[$productId] = min(($items[$productId] ?? 0) + $quantity, Cart::MAX_QUANTITY);
        }

        Cart::save($shopId, $items);

        $_SESSION['flash'] = 'Les produits ont été ajoutés à votre panier.';
        return View::redirect('cart');
    }

    // POST /cart/update (bouton « Mettre à jour le panier »)
    public function update($data = []) {
        $user = $this->requireClient();
        if (!$user) return;

        $cart = Cart::get();

        if (empty($cart['items'])) {
            return View::redirect('cart');
        }

        // Seuls les produits déjà dans le panier peuvent être modifiés
        $quantities = Cart::cleanQuantities($data['quantities'] ?? [], array_keys($cart['items']));

        $items = $cart['items'];
        foreach ($quantities as $productId => $quantity) {
            if ($quantity === 0) {
                unset($items[$productId]);   // 0 = retirer le produit
            } else {
                $items[$productId] = $quantity;
            }
        }

        Cart::save($cart['shop_id'], $items);

        $_SESSION['flash'] = empty($items)
            ? 'Votre panier est maintenant vide.'
            : 'Votre panier a été mis à jour.';
        return View::redirect('cart');
    }

    // POST /cart/delete (bouton « Vider le panier »)
    public function delete($data = []) {
        $user = $this->requireClient();
        if (!$user) return;

        Cart::clear();

        $_SESSION['flash'] = 'Votre panier a été vidé.';
        return View::redirect('cart');
    }
}