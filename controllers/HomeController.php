<?php
namespace App\Controllers;

use App\Providers\View;
use App\Models\City;
use App\Models\Category;
use App\Models\Shop;

class HomeController {
    public function index() {
        // Villes triées par nom, pour le menu « Ville » des filtres
        $city = new City;
        $cities = $city->select('name');

        // Catégories triées par nom, pour les cases à cocher des filtres
        $category = new Category;
        $categories = $category->select('name');

        // Crèmeries de l'accueil, avec leurs catégories
        $shop = new Shop;
        $shops = $shop->selectHome();
        foreach ($shops as $key => $item) {
            $shops[$key]['categories'] = $shop->selectCategories($item['id']);
        }

        View::render('home', ['cities' => $cities, 'categories' => $categories, 'shops' => $shops]);
    }
}