<?php
namespace App\Controllers;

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

        return View::render('shop/show', [
            'shop'       => $shop,
            'images'     => $images,
            'products'   => $products,
            'reviews'    => $reviews,
            'categories' => $categories
        ]);
    }
}