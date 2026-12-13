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

    // Filtre de la liste des comptes : 'client', 'owner', 'inactive' ou '' (tous). Toute autre valeur affiche tous les comptes.
    private function readUserFilter(array $data): string {
        $filter = $data['filter'] ?? '';
        return in_array($filter, ['client', 'owner', 'inactive']) ? $filter : '';
    }

    // Retour à la liste des comptes, en gardant le filtre choisi
    private function redirectToUsers(string $filter) {
        $url = 'admin/users';
        if ($filter !== '') {
            $url .= '?filter=' . $filter;
        }
        return View::redirect($url);
    }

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

        $filter = $this->readUserFilter($data);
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

        return $this->redirectToUsers($this->readUserFilter($data));
    }

    // POST Les crèmeries d'un propriétaire restent désactivées : l'administrateur les réactive une par une.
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

        return $this->redirectToUsers($this->readUserFilter($data));
    }
}