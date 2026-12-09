<?php
namespace App\Controllers;

use App\Models\Favorite;
use App\Models\Shop;
use App\Providers\View;

class ShopController {

    // GET /shops/show?id=5
    public function show($data = []) {
        // Pas d'id dans l'URL → page d'erreur
        if (!isset($data['id'])) {
            return View::render('error', ['message' => "Aucune crèmerie sélectionnée."]);
        }

        $shopModel = new Shop;
        $shop = $shopModel->selectDetail($data['id']);

        // Id inexistant ou crèmerie désactivée → page d'erreur
        if (!$shop) {
            return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
        }

        // Les autres informations de la fiche
        $images     = $shopModel->selectImages($data['id']);
        $products   = $shopModel->selectProducts($data['id']);
        $reviews    = $shopModel->selectReviews($data['id']);
        $categories = $shopModel->selectCategories($data['id']);

        // Vérifie si le client connecté a déjà ajouté cette crèmerie à ses favoris
        $isFavorite = false;

        if (
            isset($_SESSION['user_id']) &&
            ($_SESSION['user_role'] ?? '') === 'client'
        ) {
            $favoriteModel = new Favorite;
            $isFavorite = $favoriteModel->existsForUserAndShop(
                (int) $_SESSION['user_id'],
                (int) $data['id']
            );
        }

        return View::render('shop/show', [
            'shop'        => $shop,
            'images'      => $images,
            'products'    => $products,
            'reviews'     => $reviews,
            'categories'  => $categories,
            'is_favorite' => $isFavorite
        ]);
    }
}