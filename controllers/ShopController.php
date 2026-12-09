<?php
namespace App\Controllers;

use App\Models\Category;
use App\Models\City;
use App\Models\Favorite;
use App\Models\Province;
use App\Models\Shop;
use App\Models\User;
use App\Providers\Validator;
use App\Providers\View;

class ShopController {

    // Vérifie la session et retourne le propriétaire connecté. Même principe que requireClient() dans ReviewController.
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

    // Lit les valeurs reçues du formulaire (ajout et modification) et trim enlève les espaces au début et à la fin
    private function readForm(array $data): array {
        $form = [
            'name'           => trim($data['name'] ?? ''),
            'description'    => trim($data['description'] ?? ''),
            'street_address' => trim($data['street_address'] ?? ''),
            'province_id'    => $data['province_id'] ?? '',
            'city_id'        => $data['city_id'] ?? '',
            'postal_code'    => strtoupper(trim($data['postal_code'] ?? '')),
            'image1_url'     => trim($data['image1_url'] ?? ''),
            'image1_caption' => trim($data['image1_caption'] ?? ''),
            'image2_url'     => trim($data['image2_url'] ?? ''),
            'image2_caption' => trim($data['image2_caption'] ?? ''),
            'image3_url'     => trim($data['image3_url'] ?? ''),
            'image3_caption' => trim($data['image3_caption'] ?? ''),
            'categories'     => $data['categories'] ?? []
        ];

        // Si quelqu'un modifie la page, categories pourrait ne pas être un tableau
        if (!is_array($form['categories'])) {
            $form['categories'] = [];
        }
        // Retire les doublons (une catégorie ne peut être liée qu'une fois)
        $form['categories'] = array_unique($form['categories']);

        return $form;
    }

    // Valide le formulaire et retourne les erreurs (tableau vide si tout est valide)
    private function validateForm(array $form): array {
        // --- Validation avec le Validator ---
        $validator = new Validator;
        $validator->field('name', $form['name'], 'Nom')->required()->max(120);
        $validator->field('description', $form['description'], 'Description')->max(1000);
        $validator->field('street_address', $form['street_address'], 'Adresse')->required()->max(255);
        $validator->field('province_id', $form['province_id'], 'Province')->required();
        $validator->field('city_id', $form['city_id'], 'Ville')->required()->int();
        $validator->field('postal_code', $form['postal_code'], 'Code postal')->required();
        $validator->field('image1_url', $form['image1_url'], "URL de l'image 1")->required()->url()->max(500);
        $validator->field('image1_caption', $form['image1_caption'], "Légende de l'image 1")->required()->max(255);
        $validator->field('image2_url', $form['image2_url'], "URL de l'image 2")->url()->max(500);
        $validator->field('image2_caption', $form['image2_caption'], "Légende de l'image 2")->max(255);
        $validator->field('image3_url', $form['image3_url'], "URL de l'image 3")->url()->max(500);
        $validator->field('image3_caption', $form['image3_caption'], "Légende de l'image 3")->max(255);

        $errors = $validator->getErrors() ?? [];

        // --- Vérifications que le Validator ne fait pas ---

        // Code postal canadien : lettre-chiffre-lettre, espace facultatif, chiffre-lettre-chiffre
        if (!isset($errors['postal_code']) && !preg_match('/^[A-Z][0-9][A-Z] ?[0-9][A-Z][0-9]$/', $form['postal_code'])) {
            $errors['postal_code'] = "Entrez un code postal valide (ex. : H1V 2S7).";
        }

        // La ville doit exister et appartenir à la province choisie
        if (!isset($errors['city_id'])) {
            $city = (new City)->selectId((int) $form['city_id']);
            if (!$city || $city['province_id'] !== $form['province_id']) {
                $errors['city_id'] = "Choisissez une ville de la province sélectionnée.";
            }
        }

        // Une légende sans URL ne sert à rien
        if ($form['image2_url'] === '' && $form['image2_caption'] !== '') {
            $errors['image2_url'] = "Ajoutez l'URL de l'image 2, ou retirez sa légende.";
        }
        if ($form['image3_url'] === '' && $form['image3_caption'] !== '') {
            $errors['image3_url'] = "Ajoutez l'URL de l'image 3, ou retirez sa légende.";
        }

        // Au moins une catégorie, et seulement des catégories qui existent
        if (count($form['categories']) === 0) {
            $errors['categories'] = "Choisissez au moins une catégorie.";
        } else {
            $categoryModel = new Category;
            foreach ($form['categories'] as $categoryId) {
                if (!$categoryModel->selectId((int) $categoryId)) {
                    $errors['categories'] = "Une des catégories choisies n'existe pas.";
                    break;
                }
            }
        }

        return $errors;
    }

    // Code postal toujours au format « H1V 2S7 » (CHAR(7) dans la BD)
    private function formatPostalCode(string $postalCode): string {
        $postalCode = str_replace(' ', '', $postalCode);
        return substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3);
    }

    // Enregistre les images : positions 1, 2, 3 sans trou (si l'image 2 est vide mais pas l'image 3, l'image 3 prend la position 2)
    private function saveImages(Shop $shopModel, int $shopId, array $form): void {
        $position = 1;
        $shopModel->insertImage($shopId, $form['image1_url'], $form['image1_caption'], $position);

        if ($form['image2_url'] !== '') {
            $position++;
            $shopModel->insertImage($shopId, $form['image2_url'], $form['image2_caption'], $position);
        }
        if ($form['image3_url'] !== '') {
            $position++;
            $shopModel->insertImage($shopId, $form['image3_url'], $form['image3_caption'], $position);
        }
    }

    // Enregistre les catégories cochées
    private function saveCategories(Shop $shopModel, int $shopId, array $form): void {
        foreach ($form['categories'] as $categoryId) {
            $shopModel->insertCategory($shopId, (int) $categoryId);
        }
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

    // GET /shops/owned (Les crèmeries actives du propriétaire connecté)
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

    // GET /shops/create (Affiche le formulaire vide)
    public function create() {
        $user = $this->requireOwner();
        if (!$user) return;

        return View::render('shop/create', $this->formLists() + [
            'form'   => [],
            'errors' => []
        ]);
    }

    // POST /shops/create (Valide le formulaire, puis enregistre la crèmerie, ses images et ses catégories)
    public function store($data = []) {
        $user = $this->requireOwner();
        if (!$user) return;

        $form = $this->readForm($data);
        $errors = $this->validateForm($form);

        // Des erreurs → on réaffiche le formulaire avec les valeurs saisies
        if (!empty($errors)) {
            http_response_code(422);
            return View::render('shop/create', $this->formLists() + [
                'form'   => $form,
                'errors' => $errors
            ]);
        }

        // 1. La crèmerie (insert() du CRUD retourne le nouvel id)
        $shopModel = new Shop;
        $shopId = $shopModel->insert([
            'owner_user_id'  => $user['id'],
            'name'           => $form['name'],
            'description'    => $form['description'] === '' ? null : $form['description'],
            'street_address' => $form['street_address'],
            'city_id'        => (int) $form['city_id'],
            'postal_code'    => $this->formatPostalCode($form['postal_code'])
        ]);

        if (!$shopId) {
            http_response_code(500);
            return View::render('error', [
                'message' => "Une erreur est survenue lors de l'ajout de la crèmerie."
            ]);
        }

        // 2. Les images et 3. les catégories
        $this->saveImages($shopModel, (int) $shopId, $form);
        $this->saveCategories($shopModel, (int) $shopId, $form);

        $_SESSION['flash'] = 'Crèmerie ajoutée avec succès!';
        return View::redirect('shops/owned');
    }

    // GET /shops/edit?id=5 (Affiche le formulaire prérempli avec les valeurs actuelles)
    public function edit($data = []) {
        $user = $this->requireOwner();
        if (!$user) return;

        // La crèmerie doit exister, être active et appartenir au propriétaire connecté
        $shopModel = new Shop;
        $shop = $shopModel->selectForEdit((int) ($data['id'] ?? 0), (int) $user['id']);

        if (!$shop) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
        }

        // Les valeurs actuelles, avec les mêmes clés que le formulaire
        $form = [
            'name'           => $shop['name'],
            'description'    => $shop['description'] ?? '',
            'street_address' => $shop['street_address'],
            'province_id'    => $shop['province_id'],
            'city_id'        => $shop['city_id'],
            'postal_code'    => $shop['postal_code'],
            'image1_url'     => '',
            'image1_caption' => '',
            'image2_url'     => '',
            'image2_caption' => '',
            'image3_url'     => '',
            'image3_caption' => '',
            'categories'     => []
        ];

        // L'image de position 1 remplit image1_url, la position 2 remplit image2_url, etc.
        foreach ($shopModel->selectImages($shop['id']) as $image) {
            $form['image' . $image['position'] . '_url'] = $image['url'];
            $form['image' . $image['position'] . '_caption'] = $image['caption'] ?? '';
        }

        // Les id des catégories, pour cocher les bonnes cases
        foreach ($shopModel->selectCategories($shop['id']) as $category) {
            $form['categories'][] = $category['id'];
        }

        return View::render('shop/edit', $this->formLists() + [
            'shop'   => $shop,
            'form'   => $form,
            'errors' => []
        ]);
    }

    // POST /shops/edit?id=5
    // Valide le formulaire, puis met à jour la crèmerie, ses images et ses catégories
    public function update($data = [], $query = []) {
        $user = $this->requireOwner();
        if (!$user) return;

        // Même vérification que edit() : on ne modifie que ses propres crèmeries
        $shopModel = new Shop;
        $shop = $shopModel->selectForEdit((int) ($query['id'] ?? 0), (int) $user['id']);

        if (!$shop) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
        }

        $form = $this->readForm($data);
        $errors = $this->validateForm($form);

        // Des erreurs → on réaffiche le formulaire avec les valeurs saisies
        if (!empty($errors)) {
            http_response_code(422);
            return View::render('shop/edit', $this->formLists() + [
                'shop'   => $shop,
                'form'   => $form,
                'errors' => $errors
            ]);
        }

        // 1. La crèmerie (update() du CRUD)
        $shopModel->update([
            'name'           => $form['name'],
            'description'    => $form['description'] === '' ? null : $form['description'],
            'street_address' => $form['street_address'],
            'city_id'        => (int) $form['city_id'],
            'postal_code'    => $this->formatPostalCode($form['postal_code'])
        ], $shop['id']);

        // 2. Les images : on retire les anciennes, puis on enregistre les nouvelles
        $shopModel->deleteImages((int) $shop['id']);
        $this->saveImages($shopModel, (int) $shop['id'], $form);

        // 3. Les catégories : même principe
        $shopModel->deleteCategories((int) $shop['id']);
        $this->saveCategories($shopModel, (int) $shop['id'], $form);

        $_SESSION['flash'] = 'Crèmerie modifiée avec succès!';
        return View::redirect('shops/show?id=' . $shop['id']);
    }

    // POST /shops/delete?id=5 « Supprime » une crèmerie du propriétaire connecté (bouton dans la page de modification)
    public function delete($data = [], $query = []) {
        $user = $this->requireOwner();
        if (!$user) return;

        // Même vérification que edit() : on ne désactive que ses propres crèmeries
        $shopModel = new Shop;
        $shop = $shopModel->selectForEdit((int) ($query['id'] ?? 0), (int) $user['id']);

        if (!$shop) {
            http_response_code(404);
            return View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
        }

        $shopModel->deactivate((int) $shop['id'], (int) $user['id']);

        $_SESSION['flash'] = 'Crèmerie désactivée avec succès.';
        return View::redirect('shops/owned');
    }
}