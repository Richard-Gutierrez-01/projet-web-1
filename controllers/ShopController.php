<?php
namespace App\Controllers;

use App\Providers\View;

class ShopController {

    // GET /shops/show?id=5
    public function show($data = []) {
        // Pour tester : on affiche seulement l'id reçu dans l'URL
        echo "Fiche de la crèmerie " . ($data['id'] ?? 'aucun id');
    }
}