<?php
namespace App\Controllers;

use App\Providers\View;
use App\Models\City;
use App\Models\Category;
use App\Models\Shop;

class HomeController {
    public function index() {
        $city = new City;
        $cities = $city->select('name');

        $category = new Category;
        $categories = $category->select('name');

        $form = [
            'search' => $_GET['search'] ?? '',
            'city_id' => $_GET['city_id'] ?? '',
            'categories' => is_array($_GET['categories'] ?? null) ? array_map('intval', $_GET['categories']) : [],
            'sort' => $_GET['sort'] ?? 'name',
        ];

        $filters = $form;
        if (isset($_GET['latitude'], $_GET['longitude']) && is_numeric($_GET['latitude']) && is_numeric($_GET['longitude'])) {
            $filters['latitude'] = (float)$_GET['latitude'];
            $filters['longitude'] = (float)$_GET['longitude'];
        }

        $shop = new Shop;
        $shops = $shop->search($filters, $form['sort']);
        if ($shops === false) {
            http_response_code(400);
            View::render('error', ['message' => 'Paramètres de recherche invalides.']);
            return;
        }

        foreach ($shops as $key => $item) {
            $shops[$key]['categories'] = $shop->selectCategories($item['id']);
        }

        View::render('home', [
            'cities' => $cities,
            'categories' => $categories,
            'shops' => $shops,
            'form' => $form,
        ]);
    }
}