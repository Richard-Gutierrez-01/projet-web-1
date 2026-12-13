<?php
namespace App\Providers;


class Cart {

    // Quantité maximale d'un produit (même limite que le max="99" des champs)
    const MAX_QUANTITY = 99;

    // Retourne le panier (vide s'il n'existe pas encore)
    static public function get(): array {
        return $_SESSION['cart'] ?? ['shop_id' => null, 'items' => []];
    }

    // Enregistre le panier. Un panier sans produit est supprimé.
    static public function save(int $shopId, array $items): void {
        if (empty($items)) {
            self::clear();
            return;
        }

        $_SESSION['cart'] = ['shop_id' => $shopId, 'items' => $items];
    }

    // Vide le panier
    static public function clear(): void {
        unset($_SESSION['cart']);
    }

    // Garde seulement les quantités valides : un entier de 0 à 99, pour un produit permis.
    // Retourne [id du produit => quantité]. Les quantités de 0 sont gardées : elles servent à retirer un produit du panier.
    static public function cleanQuantities($quantities, array $allowedIds): array {
        $clean = [];

        if (!is_array($quantities)) {
            return $clean;
        }

        foreach ($quantities as $productId => $quantity) {
            $productId = filter_var($productId, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

            // On ignore ce qui n'est pas un entier, ce qui est hors limites, et les produits qui ne font pas partie de la liste permise
            if ($productId === false || $quantity === false) continue;
            if ($quantity < 0 || $quantity > self::MAX_QUANTITY) continue;
            if (!in_array($productId, $allowedIds)) continue;

            $clean[$productId] = $quantity;
        }

        return $clean;
    }
}