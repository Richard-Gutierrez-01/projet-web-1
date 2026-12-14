<?php
namespace App\Controllers;

use App\Models\Shop;
use App\Models\User;
use App\Providers\View;

class AdminController {

    // Vérifie la session et retourne l'administrateur connecté. Même principe que requireClient() dans ReviewController.
    private function requireAdmin(): ?array {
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

        if ($user['role'] !== 'admin') {
            http_response_code(403);
            View::render('error', [
                'message' => "Cette page est réservée à l'administrateur."
            ]);
            return null;
        }

        return $user;
    }

    // Lit le filtre de la liste. Retourne '' (tout afficher) si la valeur n'est pas permise.
    private function readFilter(array $data, array $allowed): string {
        $filter = $data['filter'] ?? '';
        return in_array($filter, $allowed) ? $filter : '';
    }

    // Retour à une liste (ex. : 'admin/users'), en gardant le filtre choisi
    private function redirectWithFilter(string $url, string $filter) {
        if ($filter !== '') {
            $url .= '?filter=' . $filter;
        }
        return View::redirect($url);
    }

    // Filtres permis pour la liste des comptes
    private const USER_FILTERS = ['client', 'owner', 'inactive'];

    // Retourne le compte visé (client ou propriétaire seulement), sinon affiche la page 404
    private function findManagedUser(array $params): ?array {
        $id = filter_var($params['id'] ?? '', FILTER_VALIDATE_INT);
        $user = ($id === false) ? false : (new User)->selectId($id);

        // Un compte administrateur ne peut pas être modifié ici
        if (!$user || $user['role'] === 'admin') {
            http_response_code(404);
            View::render('error', ['message' => "Ce compte n'existe pas."]);
            return null;
        }

        return $user;
    }

    // GET /admin/users  (filtre : ?filter=client, owner ou inactive)
    public function users($data = []) {
        $admin = $this->requireAdmin();
        if (!$admin) return;

        $filter = $this->readFilter($data, self::USER_FILTERS);
        $userModel = new User;

        return View::render('admin/users', [
            'users'  => $userModel->selectForAdmin($filter),
            'counts' => $userModel->countForAdmin(),
            'filter' => $filter
        ]);
    }

    // POST /admin/users/deactivate?id=5
    public function deactivateUser($data = [], $params = []) {
        $admin = $this->requireAdmin();
        if (!$admin) return;

        $user = $this->findManagedUser($params);
        if (!$user) return;

        $id = (int) $user['id'];
        $name = $user['first_name'] . ' ' . $user['last_name'];

        if ($user['role'] === 'owner') {
            // Propriétaire : ses crèmeries d'abord, puis son compte (même règle que dans AccountController)
            $deactivated = (new Shop)->deactivateByOwner($id)
                        && (new User)->deactivate($id);
        } else {
            $deactivated = (new User)->deactivate($id);
        }

        $_SESSION['flash'] = $deactivated
            ? "Le compte de $name a été désactivé."
            : "Le compte de $name n'a pas pu être désactivé.";

        return $this->redirectWithFilter('admin/users', $this->readFilter($data, self::USER_FILTERS));
    }

    // POST les crèmeries d'un propriétaire restent désactivées : l'administrateur les réactive une par une.
    public function reactivateUser($data = [], $params = []) {
        $admin = $this->requireAdmin();
        if (!$admin) return;

        $user = $this->findManagedUser($params);
        if (!$user) return;

        $name = $user['first_name'] . ' ' . $user['last_name'];

        if ((new User)->reactivate((int) $user['id'])) {
            $_SESSION['flash'] = "Le compte de $name a été réactivé.";

            if ($user['role'] === 'owner') {
                $_SESSION['flash'] .= ' Ses crèmeries restent désactivées : vous pouvez les réactiver dans la page Les crèmeries.';
            }
        } else {
            $_SESSION['flash'] = "Le compte de $name n'a pas pu être réactivé.";
        }

        return $this->redirectWithFilter('admin/users', $this->readFilter($data, self::USER_FILTERS));
    }

    // Filtres permis pour la liste des crèmeries
    private const SHOP_FILTERS = ['active', 'inactive'];

    // Retourne la crèmerie visée (active ou non), sinon affiche la page 404
    private function findShop(array $params): ?array {
        $id = filter_var($params['id'] ?? '', FILTER_VALIDATE_INT);
        $shop = ($id === false) ? false : (new Shop)->selectId($id);

        if (!$shop) {
            http_response_code(404);
            View::render('error', ['message' => "Cette crèmerie n'existe pas."]);
            return null;
        }

        return $shop;
    }

    // GET /admin/shops  (filtre : ?filter=active ou inactive)
    public function shops($data = []) {
        $admin = $this->requireAdmin();
        if (!$admin) return;

        $filter = $this->readFilter($data, self::SHOP_FILTERS);
        $shopModel = new Shop;

        return View::render('admin/shops', [
            'shops'  => $shopModel->selectForAdmin($filter),
            'counts' => $shopModel->countForAdmin(),
            'filter' => $filter
        ]);
    }

    // POST /admin/shops/deactivate?id=9
    public function deactivateShop($data = [], $params = []) {
        $admin = $this->requireAdmin();
        if (!$admin) return;

        $shop = $this->findShop($params);
        if (!$shop) return;

        $_SESSION['flash'] = (new Shop)->setActiveByAdmin((int) $shop['id'], false)
            ? "La crèmerie {$shop['name']} a été désactivée."
            : "La crèmerie {$shop['name']} n'a pas pu être désactivée.";

        return $this->redirectWithFilter('admin/shops', $this->readFilter($data, self::SHOP_FILTERS));
    }

    // POST /admin/shops/reactivate?id=9 refusé si le propriétaire est désactivé.
    public function reactivateShop($data = [], $params = []) {
        $admin = $this->requireAdmin();
        if (!$admin) return;

        $shop = $this->findShop($params);
        if (!$shop) return;

        $owner = (new User)->selectId((int) $shop['owner_user_id']);

        if (!$owner || (int) $owner['is_active'] !== 1) {
            $_SESSION['flash'] = "Le propriétaire de {$shop['name']} est désactivé : réactivez d'abord son compte dans la page Les comptes.";
        } elseif ((new Shop)->setActiveByAdmin((int) $shop['id'], true)) {
            $_SESSION['flash'] = "La crèmerie {$shop['name']} a été réactivée.";
        } else {
            $_SESSION['flash'] = "La crèmerie {$shop['name']} n'a pas pu être réactivée.";
        }

        return $this->redirectWithFilter('admin/shops', $this->readFilter($data, self::SHOP_FILTERS));
    }

    // POST /admin/shops/delete?id=9  (seulement si la crèmerie n'a aucune commande (vérifié par la requête SQL elle-même))
    public function deleteShop($data = [], $params = []) {
        $admin = $this->requireAdmin();
        if (!$admin) return;

        $shop = $this->findShop($params);
        if (!$shop) return;

        $_SESSION['flash'] = (new Shop)->deleteWithoutOrders((int) $shop['id'])
            ? "La crèmerie {$shop['name']} a été supprimée."
            : "La crèmerie {$shop['name']} a des commandes : elle ne peut pas être supprimée, mais vous pouvez la désactiver.";

        return $this->redirectWithFilter('admin/shops', $this->readFilter($data, self::SHOP_FILTERS));
    }
}