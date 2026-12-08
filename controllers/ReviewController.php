<?php
namespace App\Controllers;

use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use App\Providers\View;

class ReviewController {

    // Vérifie la session et retourne le client connecté.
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
                'message' => "Seuls les clients peuvent rédiger un avis."
            ]);
            return null;
        }

        return $user;
    }

    // GET /reviews/create?shop_id=5
    public function create(array $data = []): void {
        $user = $this->requireClient();
        if (!$user) return;

        $shopId = filter_var(
            $data['shop_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($shopId === false || $shopId < 1) {
            http_response_code(404);
            View::render('error', [
                'message' => "Aucune crèmerie sélectionnée."
            ]);
            return;
        }

        $shop = (new Shop)->selectDetail($shopId);

        if (!$shop) {
            http_response_code(404);
            View::render('error', [
                'message' => "Cette crèmerie n'existe pas."
            ]);
            return;
        }

        if ((int) $shop['owner_user_id'] === (int) $user['id']) {
            http_response_code(403);
            View::render('error', [
                'message' => "Vous ne pouvez pas rédiger un avis sur votre crèmerie."
            ]);
            return;
        }

        View::render('review/create', [
            'shop' => $shop,
            'form' => ['rating' => '', 'text' => ''],
            'errors' => []
        ]);
    }

    // POST /reviews/create
    public function store(array $data = [], array $query = []): void {
        $user = $this->requireClient();
        if (!$user) return;

        $shopId = filter_var(
            $query['shop_id'] ?? $data['shop_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($shopId === false || $shopId < 1) {
            http_response_code(404);
            View::render('error', [
                'message' => "Aucune crèmerie sélectionnée."
            ]);
            return;
        }

        $shop = (new Shop)->selectDetail($shopId);

        if (!$shop) {
            http_response_code(404);
            View::render('error', [
                'message' => "Cette crèmerie n'existe pas."
            ]);
            return;
        }

        if ((int) $shop['owner_user_id'] === (int) $user['id']) {
            http_response_code(403);
            View::render('error', [
                'message' => "Vous ne pouvez pas rédiger un avis sur votre crèmerie."
            ]);
            return;
        }

        $rating = filter_var(
            $data['rating'] ?? '',
            FILTER_VALIDATE_INT
        );
        $text = $data['text'] ?? '';

        if (!is_string($text)) {
            $text = '';
        }

        $form = [
            'rating' => $rating === false ? '' : $rating,
            'text' => $text
        ];
        $errors = [];

        if ($rating === false || !in_array($rating, [1, 2, 3, 4, 5], true)) {
            $errors['rating'] = "Veuillez choisir une note entre 1 et 5.";
        }

        if (trim($text) === '') {
            $errors['text'] = "L'avis est obligatoire.";
        } else {
            $textLength = preg_match_all('/./us', $text, $characters);

            if ($textLength === false || $textLength > 2000) {
                $errors['text'] = "L'avis ne peut pas dépasser 2000 caractères.";
            }
        }

        if (!empty($errors)) {
            http_response_code(422);
            View::render('review/create', [
                'shop' => $shop,
                'form' => $form,
                'errors' => $errors
            ]);
            return;
        }

        $reviewModel = new Review;

        if ($reviewModel->existsForUserAndShop((int) $user['id'], $shopId)) {
            http_response_code(422);
            View::render('review/create', [
                'shop' => $shop,
                'form' => $form,
                'errors' => [
                    'message' => "Vous avez déjà publié un avis sur cette crèmerie."
                ]
            ]);
            return;
        }

        if (!$reviewModel->insertReview(
            $shopId,
            (int) $user['id'],
            $rating,
            $text
        )) {
            if ($reviewModel->existsForUserAndShop((int) $user['id'], $shopId)) {
                http_response_code(422);
                View::render('review/create', [
                    'shop' => $shop,
                    'form' => $form,
                    'errors' => [
                        'message' => "Vous avez déjà publié un avis sur cette crèmerie."
                    ]
                ]);
                return;
            }

            http_response_code(500);
            View::render('error', [
                'message' => "Une erreur est survenue lors de la publication de l'avis."
            ]);
            return;
        }

        $_SESSION['flash'] = 'Avis publié avec succès!';
        View::redirect('shops/show?id=' . $shopId);
    }
}