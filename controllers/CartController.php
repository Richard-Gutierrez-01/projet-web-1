<?php
namespace App\Controllers;

use App\Providers\View;

class CartController {

    // GET /cart  (données d'exemple pour construire la page)
    // À IMPLÉMENTER (sprint 3) : le vrai panier, gardé dans la session, réservé aux clients.
    public function show() {
        $items = [
            ['product_id' => 43, 'name' => 'Boule double',               'price' => 5.25, 'quantity' => 10],
            ['product_id' => 44, 'name' => 'Cornet gaufré (supplément)', 'price' => 3.45, 'quantity' => 3],
            ['product_id' => 45, 'name' => 'Lait frappé',                'price' => 8.75, 'quantity' => 5],
            ['product_id' => 46, 'name' => 'Sorbet du moment',           'price' => 4.75, 'quantity' => 2]
        ];

        // Total du panier : la somme des sous-totals
        $total = 0;
        foreach ($items as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        return View::render('cart/show', [
            'cart' => [
                'shop'  => ['id' => 9, 'name' => 'Chaeban Ice Cream'],
                'items' => $items,
                'total' => $total
            ]
        ]);
    }
}