<?php
namespace App\Controllers;

use App\Models\Category;
use App\Models\City;
use App\Models\Favorite;
use App\Models\Province;
use App\Models\Shop;
use App\Models\User;
use App\Providers\View;

class ShopController {

    // Vérifie la session et retourne le propriétaire connecté. (même principe que requireClient() dans ReviewController)
    private function requireOwner(): ?array {
        $fingerprint = md5(
            ($_SERVER['HTTP_USER_AGENT'] ?? '') .
            ($_SERVER['REMOTE_ADDR'] ?? '')
        );

        // Pas connecté → page de connexion
        if (
            !isset($_SESSION['user_id'], $_SESSION['fingerprint']) ||
            !hash_equals($_SESSION['fingerprint'], $fingerprint)
        ) {
            View::redirect('login');
            return null;
        }

        $user = (new User)->selectId((int) $_SESSION['user_id']);

        // Compte supprimé ou désactivé → on vide la session
        if (!$user || (int) $user['is_active'] !== 1) {
            session_unset();
            session_destroy();
            View::redirect('login');
            return null;
        }

        // Connecté, mais pas propriétaire → accès refusé
        if ($user['role'] !== 'owner') {
            http_response_code(403);
            View::render('error', [
                'message' => "Cette page est réservée aux propriétaires."
            ]);
            return null;
        }

        return $user;
    }

    // Listes des menus du formulaire (provinces, villes et catégories)
    private function formLists(): array {
        return [
            'provinces'  => (new Province)->select('name'),
            'cities'     => (new City)->select('name'),
            'categories' => (new Category)->select('name')
        ];
    }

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

    // GET /shops/owned,  les crèmeries actives du propriétaire connecté
    public function owned() {
        $user = $this->requireOwner();
        if (!$user) return;

        $shopModel = new Shop;
        $shops = $shopModel->selectOwned((int) $user['id']);

        // Même chose que l'accueil : on ajoute les catégories de chaque crèmerie
        foreach ($shops as $key => $item) {
            $shops[$key]['categories'] = $shopModel->selectCategories($item['id']);
        }

        return View::render('shop/owned', ['shops' => $shops]);
    }

    // GET /shops/create, affiche le formulaire vide
    public function create() {
        $user = $this->requireOwner();
        if (!$user) return;

        return View::render('shop/create', $this->formLists() + [
            'form'   => [],
            'errors' => []
        ]);
    }
}