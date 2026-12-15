<?php
namespace App\Controllers;

use App\Providers\Validator;
use App\Models\Shop;
use App\Models\City;
use App\Models\Category;
use App\Models\Province;

class ApiController {

    // GET /api/shops — Recherche, filtrage et tri des crèmeries en JSON
    public function shops($data = []) {
        header('Content-Type: application/json; charset=utf-8');

        $sort = $_GET['sort'] ?? 'name';
        $filters = [
            'search' => $_GET['search'] ?? '',
            'province_id' => $_GET['province_id'] ?? '',
            'city_id' => $_GET['city_id'] ?? '',
            'categories' => $_GET['categories'] ?? [],
        ];

        if (isset($_GET['latitude'], $_GET['longitude']) && $_GET['latitude'] !== '' && $_GET['longitude'] !== '') {
            if (!is_numeric($_GET['latitude']) || !is_numeric($_GET['longitude'])) {
                http_response_code(400);
                echo json_encode(['message' => 'Paramètres de coordonnées invalides.']);
                return;
            }
            $filters['latitude'] = (float)$_GET['latitude'];
            $filters['longitude'] = (float)$_GET['longitude'];
        }

        $shopModel = new Shop;
        $shops = $shopModel->search($filters, $sort);

        if ($shops === false) {
            http_response_code(400);
            echo json_encode(['message' => 'Paramètres de recherche invalides.']);
            return;
        }

        $formattedShops = [];
        foreach ($shops as $item) {
            $categories = $shopModel->selectCategories($item['id']);
            $categoryNames = array_map(fn($cat) => $cat['name'], $categories);

            $formattedShops[] = [
                'id' => (int)$item['id'],
                'name' => $item['name'],
                'description' => $item['description'] ?? '',
                'address' => [
                    'street' => $item['street_address'],
                    'city' => $item['city_name'],
                    'province' => $item['province_name'],
                ],
                'average_rating' => (float)$item['average_rating'],
                'categories' => $categoryNames,
                'image' => !empty($item['image_url']) ? [
                    'url' => $item['image_url'],
                    'caption' => $item['image_caption'] ?? '',
                ] : null,
            ];
        }

        $provinceModel = new Province;
        $provinces = array_map(fn($p) => [
            'id' => $p['id'],
            'name' => $p['name'],
        ], $provinceModel->select('name'));

        $cityModel = new City;
        $cities = array_map(fn($c) => [
            'id' => (int)$c['id'],
            'name' => $c['name'],
            'province_id' => $c['province_id'],
        ], $cityModel->select('name'));

        $categoryModel = new Category;
        $categories = array_map(fn($cat) => [
            'id' => (int)$cat['id'],
            'name' => $cat['name'],
        ], $categoryModel->select('name'));

        echo json_encode([
            'shops' => $formattedShops,
            'categories' => $categories,
            'cities' => $cities,
            'provinces' => $provinces,
        ]);
    }

    // POST /api/account/password/validate, reçoit {"password": "..."} en JSON
    // Valide : 200 {"valid": true},  Invalide : 422 {"valid": false, "field_errors": {"password": "message"}}
    public function validatePassword($data = []) {
        $body = json_decode(file_get_contents('php://input'), true);

        header('Content-Type: application/json; charset=utf-8');

        // Comme dans Go : un champ absent compte comme un mot de passe vide
        $password = is_array($body) ? ($body['password'] ?? '') : null;

        // Requête invalide : pas de JSON, ou un mot de passe qui n'est pas du texte
        if (!is_string($password)) {
            http_response_code(400);
            echo json_encode(['message' => 'Requête invalide.']);
            return;
        }

        // Mêmes règles que dans storeClient() et storeOwner()
        $validator = new Validator;
        $validator->field('password', $password, 'Mot de passe')->required()->min(8)->max(64)->password();

        if ($validator->isSuccess()) {
            echo json_encode(['valid' => true]);
            return;
        }

        http_response_code(422);
        echo json_encode([
            'valid' => false,
            'field_errors' => ['password' => $validator->getErrors()['password']]
        ]);
    }

    // POST /api/cities — Retourne les identifiants des villes d'une province en JSON
    public function cities($data = []) {
        $body = json_decode(file_get_contents('php://input'), true);

        header('Content-Type: application/json; charset=utf-8');

        $provinceId = is_array($body) ? ($body['province_id'] ?? null) : null;

        if (!is_string($provinceId) || trim($provinceId) === '') {
            http_response_code(400);
            echo json_encode(['message' => 'Requête invalide.']);
            return;
        }

        $provinceId = trim($provinceId);
        $province = (new Province)->selectId($provinceId);

        if (!$province) {
            http_response_code(400);
            echo json_encode(['message' => 'Province invalide.']);
            return;
        }

        $cityIds = (new City)->selectIdsByProvince($provinceId);

        echo json_encode([
            'city_ids' => $cityIds
        ]);
    }
}