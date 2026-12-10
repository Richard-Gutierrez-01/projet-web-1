<?php
namespace App\Controllers;

use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Providers\Validator;
use App\Providers\View;

class ProductController {

    // Vérifie la session et retourne le propriétaire connecté (même principe que ShopController).
    private function requireOwner(): ?array {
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

        if ($user['role'] !== 'owner') {
            http_response_code(403);
            View::render('error', [
                'message' => "Cette page est réservée aux propriétaires."
            ]);
            return null;
        }

        return $user;
    }

    // Lit les lignes de produits reçues du formulaire.
    private function readItems(array $data): array {
        $rawProducts = $data['products'] ?? [];

        if (!is_array($rawProducts)) {
            return [];
        }

        $items = [];
        foreach ($rawProducts as $row) {
            if (!is_array($row)) {
                continue;
            }
            $items[] = [
                'id'    => trim((string) ($row['id'] ?? '')),
                'name'  => trim((string) ($row['name'] ?? '')),
                'price' => trim((string) ($row['price'] ?? ''))
            ];
        }

        return $items;
    }

    // Valide chaque produit avec Validator et retourne [$validItems, $errors].
    private function validateItems(array $items, bool $requireAtLeastOne = true): array {
        $errors = [];
        $validItems = [];

        foreach ($items as $index => $item) {
            // Ignore les lignes supplémentaires laissées vides.
            if ($item['id'] === '' && $item['name'] === '' && $item['price'] === '' && ($index > 0 || !$requireAtLeastOne)) {
                continue;
            }

            $validator = new Validator;
            $validator->field('name', $item['name'], 'Nom du produit')->required()->max(120);
            $validator->field('price', $item['price'], 'Prix')->required();
            $itemErrors = $validator->getErrors() ?? [];

            $normalizedPrice = str_replace(',', '.', $item['price']);
            if (
                !isset($itemErrors['price']) &&
                (!preg_match('/^\d+(?:\.\d{1,2})?$/', $normalizedPrice) || (float) $normalizedPrice > 999999.99)
            ) {
                $itemErrors['price'] = "Entrez un prix valide entre 0 et 999999,99 $.";
            }

            if (!empty($itemErrors)) {
                $errors[$index] = $itemErrors;
            } else {
                $validItems[] = [
                    'id'    => $item['id'],
                    'name'  => $item['name'],
                    'price' => number_format((float) $normalizedPrice, 2, '.', '')
                ];
            }
        }

        if ($requireAtLeastOne && empty($validItems) && empty($errors)) {
            $errors[0]['name'] = "Ajoutez au moins un produit.";
        }

        return [$validItems, $errors];
    }

    // GET /products/create ou GET /products/create?shop_id=5
    public function create($data = []) {
        $user = $this->requireOwner();
        if (!$user) return;

        $shopModel = new Shop;
        $shops = $shopModel->selectOwned((int) $user['id']);
        $selectedShopId = '';

        if (isset($data['shop_id']) && $data['shop_id'] !== '') {
            $shop = $shopModel->selectForEdit((int) $data['shop_id'], (int) $user['id']);
            if (!$shop) {
                http_response_code(404);
                return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
            }
            $selectedShopId = (string) $shop['id'];
        }

        return View::render('product/create', [
            'shops'   => $shops,
            'shop_id' => $selectedShopId,
            'items'   => [['name' => '', 'price' => '']],
            'errors'  => []
        ]);
    }

    // POST /products/create
    public function store($data = []) {
        $user = $this->requireOwner();
        if (!$user) return;

        $shopModel = new Shop;
        $shops = $shopModel->selectOwned((int) $user['id']);
        $rawShopId = trim((string) ($data['shop_id'] ?? ''));
        $items = $this->readItems($data);

        if (empty($items)) {
            $items = [['id' => '', 'name' => '', 'price' => '']];
        }

        // Bouton « Ajouter un autre produit » (sans JS)
        if (isset($data['add_product'])) {
            $items[] = ['id' => '', 'name' => '', 'price' => ''];
            return View::render('product/create', [
                'shops'   => $shops,
                'shop_id' => $rawShopId,
                'items'   => $items,
                'errors'  => []
            ]);
        }

        $validator = new Validator;
        $validator->field('shop_id', $rawShopId, 'Crèmerie')->required()->int();
        $errors = $validator->getErrors() ?? [];

        $shop = null;
        if (!isset($errors['shop_id'])) {
            $shop = $shopModel->selectForEdit((int) $rawShopId, (int) $user['id']);
            if (!$shop) {
                http_response_code(404);
                return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
            }
        }

        [$validItems, $itemErrors] = $this->validateItems($items, true);
        if (!empty($itemErrors)) {
            $errors['items'] = $itemErrors;
        }

        if (!empty($errors)) {
            http_response_code(422);
            return View::render('product/create', [
                'shops'   => $shops,
                'shop_id' => $rawShopId,
                'items'   => $items,
                'errors'  => $errors
            ]);
        }

        if (!(new Product)->insertMultiple((int) $shop['id'], $validItems)) {
            http_response_code(500);
            return View::render('error', [
                'message' => "Une erreur est survenue lors de l'enregistrement du menu."
            ]);
        }

        $_SESSION['flash'] = 'Menu enregistré avec succès!';
        return View::redirect('shops/show?id=' . $shop['id']);
    }

    // GET /products/edit?shop_id=5
    public function edit($data = []) {
        $user = $this->requireOwner();
        if (!$user) return;

        $shopModel = new Shop;
        $shops = $shopModel->selectOwned((int) $user['id']);
        $shopId = (int) ($data['shop_id'] ?? ($shops[0]['id'] ?? 0));

        $shop = $shopModel->selectForEdit($shopId, (int) $user['id']);

        if (!$shop) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
        }

        $products = (new Product)->selectActiveForShop((int) $shop['id']);

        return View::render('product/edit', [
            'shops'  => $shops,
            'shop'   => $shop,
            'items'  => $products,
            'errors' => []
        ]);
    }

    // POST /products/edit?shop_id=5
    public function update($data = [], $query = []) {
        $user = $this->requireOwner();
        if (!$user) return;

        $shopId = (int) ($query['shop_id'] ?? ($data['shop_id'] ?? 0));
        $shopModel = new Shop;
        $shop = $shopModel->selectForEdit($shopId, (int) $user['id']);

        if (!$shop) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
        }

        $shops = $shopModel->selectOwned((int) $user['id']);
        $items = $this->readItems($data);

        // Bouton « Ajouter un autre produit » (sans JS)
        if (isset($data['add_product'])) {
            $items[] = ['id' => '', 'name' => '', 'price' => ''];
            return View::render('product/edit', [
                'shops'  => $shops,
                'shop'   => $shop,
                'items'  => $items,
                'errors' => []
            ]);
        }

        [$validItems, $itemErrors] = $this->validateItems($items, false);

        if (!empty($itemErrors)) {
            http_response_code(422);
            return View::render('product/edit', [
                'shops'  => $shops,
                'shop'   => $shop,
                'items'  => $items,
                'errors' => ['items' => $itemErrors]
            ]);
        }

        $existingItems = [];
        $newItems = [];

        foreach ($validItems as $item) {
            if ($item['id'] !== '') {
                $existingItems[] = $item;
            } else {
                $newItems[] = $item;
            }
        }

        if (!(new Product)->saveMenu((int) $shop['id'], $existingItems, $newItems)) {
            http_response_code(500);
            return View::render('error', [
                'message' => "Une erreur est survenue lors de la modification du menu."
            ]);
        }

        $_SESSION['flash'] = 'Menu modifié avec succès!';
        return View::redirect('shops/show?id=' . $shop['id']);
    }

    // POST /products/delete
    public function delete($data = [], $query = []) {
        $user = $this->requireOwner();
        if (!$user) return;

        $productModel = new Product;
        $shopModel = new Shop;

        // Suppression / désactivation de tout le menu d'une crèmerie
        if (isset($data['shop_id']) && $data['shop_id'] !== '') {
            $shop = $shopModel->selectForEdit((int) $data['shop_id'], (int) $user['id']);
            if (!$shop) {
                http_response_code(404);
                return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
            }

            if (!$productModel->deleteOrDeactivateAllForShop((int) $shop['id'])) {
                http_response_code(500);
                return View::render('error', ['message' => "Impossible de supprimer le menu."]);
            }

            $_SESSION['flash'] = 'Menu supprimé ou désactivé avec succès.';
            return View::redirect('shops/show?id=' . $shop['id']);
        }

        // Suppression / désactivation d'un produit individuel
        $productId = (int) ($data['id'] ?? 0);
        $product = $productId > 0 ? $productModel->selectId($productId) : false;

        if (!$product) {
            http_response_code(404);
            return View::render('error', ['message' => "Ce produit n'existe pas."]);
        }

        $shop = $shopModel->selectForEdit((int) $product['shop_id'], (int) $user['id']);
        if (!$shop) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
        }

        if (!$productModel->deleteOrDeactivate($productId, (int) $shop['id'])) {
            http_response_code(500);
            return View::render('error', ['message' => "Le produit n'a pas pu être supprimé ou désactivé."]);
        }

        $_SESSION['flash'] = 'Produit supprimé ou désactivé avec succès.';
        return View::redirect('products/edit?shop_id=' . $shop['id']);
    }
}