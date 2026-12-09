<?php
namespace App\Controllers;

use App\Models\Favorite;
use App\Models\Shop;
use App\Models\User;
use App\Providers\View;

class FavoriteController {

    // Vérifie la session et retourne le client connecté.
    private function requireClient(bool $api = false): ?array {
        $fingerprint = md5(
            ($_SERVER['HTTP_USER_AGENT'] ?? '') .
            ($_SERVER['REMOTE_ADDR'] ?? '')
        );

        if (
            !isset($_SESSION['user_id'], $_SESSION['fingerprint']) ||
            !hash_equals($_SESSION['fingerprint'], $fingerprint)
        ) {
            if ($api) {
                $this->jsonResponse(401, [
                    'error' => 'Vous devez être connecté pour gérer vos favoris.'
                ]);
            } else {
                View::redirect('login');
            }

            return null;
        }

        $user = (new User)->selectId((int) $_SESSION['user_id']);

        if (!$user || (int) $user['is_active'] !== 1) {
            session_unset();
            session_destroy();

            if ($api) {
                $this->jsonResponse(401, [
                    'error' => 'Votre session a expiré.'
                ]);
            } else {
                View::redirect('login');
            }

            return null;
        }

        if ($user['role'] !== 'client') {
            if ($api) {
                $this->jsonResponse(403, [
                    'error' => 'Seuls les clients peuvent gérer leurs favoris.'
                ]);
            } else {
                http_response_code(403);
                View::render('error', [
                    'message' => 'Seuls les clients peuvent gérer leurs favoris.'
                ]);
            }

            return null;
        }

        return $user;
    }

    // GET /shops/favorites
    public function index(): void {
        $user = $this->requireClient();
        if (!$user) return;

        $favoriteModel = new Favorite;
        $shopModel = new Shop;
        $shops = $favoriteModel->selectByUser((int) $user['id']);

        foreach ($shops as $index => $shop) {
            $shops[$index]['is_favorite'] = true;
            $shops[$index]['categories'] =
            $shopModel->selectCategories((int) $shop['id']);
}

        View::render('shop/favorites', [
            'shops' => $shops
        ]);
    }

    // POST /api/favorites/store
    public function store(array $data = [], array $query = []): void {
        $user = $this->requireClient(true);
        if (!$user) return;

        $shopId = filter_var(
            $data['shop_id'] ?? $query['shop_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($shopId === false || $shopId < 1) {
            $this->jsonResponse(400, [
                'error' => 'Identifiant de crèmerie invalide.'
            ]);
            return;
        }

        $shop = (new Shop)->selectDetail($shopId);

        if (!$shop) {
            $this->jsonResponse(404, [
                'error' => "Cette crèmerie n'existe pas."
            ]);
            return;
        }

        $favoriteModel = new Favorite;
        $userId = (int) $user['id'];

        if ($favoriteModel->existsForUserAndShop($userId, $shopId)) {
            $this->jsonResponse(200, ['favorite' => true]);
            return;
        }

        if (!$favoriteModel->insertFavorite($userId, $shopId)) {
            $this->jsonResponse(500, [
                'error' => "Le favori n'a pas pu être ajouté."
            ]);
            return;
        }

        $this->jsonResponse(200, ['favorite' => true]);
    }

    // POST /api/favorites/delete
    public function delete(array $data = [], array $query = []): void {
        $user = $this->requireClient(true);
        if (!$user) return;

        $shopId = filter_var(
            $data['shop_id'] ?? $query['shop_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($shopId === false || $shopId < 1) {
            $this->jsonResponse(400, [
                'error' => 'Identifiant de crèmerie invalide.'
            ]);
            return;
        }

        $favoriteModel = new Favorite;

        if (!$favoriteModel->deleteFavorite((int) $user['id'], $shopId)) {
            $this->jsonResponse(500, [
                'error' => "Le favori n'a pas pu être retiré."
            ]);
            return;
        }

        $this->jsonResponse(200, ['favorite' => false]);
    }

    // Envoie une réponse JSON avec le statut HTTP indiqué.
    private function jsonResponse(int $status, array $data): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}