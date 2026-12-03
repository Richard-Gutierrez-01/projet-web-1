<?php
namespace App\Providers;

use Twig\Loader\FilesystemLoader;
use Twig\Environment;

class View {
    static public function render(string $template, $data = []){
        $loader = new FilesystemLoader('views');
        $twig = new Environment($loader);
        $twig->addGlobal('asset', ASSET);
        $twig->addGlobal('base', BASE);
        $twig->addGlobal('session', $_SESSION);

        $guest = true;

        if (isset($_SESSION['fingerprint']) && $_SESSION['fingerprint'] == md5($_SERVER['HTTP_USER_AGENT'].$_SERVER['REMOTE_ADDR'])) {
            $guest = false;
        }

        $twig->addGlobal('guest', $guest);

        // MESSAGE FLASH (technique reprise du projet Go)
        // Un message flash est un message enregistré dans la session juste avant une redirection, pour l'afficher sur la page suivante, une seule fois.
        $flash = $_SESSION['flash'] ?? null;

        // unset() supprime une case d'un tableau. On retire le message de la session dès qu'on l'a lu : s'il restait, il s'afficherait sur toutes les pages suivantes.
        unset($_SESSION['flash']);

        $twig->addGlobal('flash', $flash);

        echo $twig->render($template.".php", $data);
    }

    static public function redirect(string $url){
        header('location:'.BASE.'/'.$url);
        // exit arrête le script : sans lui, PHP continuerait à exécuter le reste du contrôleur après avoir demandé la redirection
        exit;
    }
}