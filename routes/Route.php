<?php

namespace App\Routes;

use App\Providers\View;

// Enregistre les routes du site, puis envoie chaque requête au bon contrôleur
class Route {

    // Liste de toutes les routes déclarées dans web.php
    private static $routes = [];

    // Enregistre une route GET (afficher une page)
    static public function get(string $url, string $controller): void {
        self::$routes[] = ['url' => $url, 'controller' => $controller, 'method' => 'GET'];
    }

    // Enregistre une route POST (envoyer un formulaire)
    static public function post(string $url, string $controller): void {
        self::$routes[] = ['url' => $url, 'controller' => $controller, 'method' => 'POST'];
    }

    // Trouve la route qui correspond à l'URL demandée et appelle son contrôleur
    static public function dispatch() {

        // Ex. : /shop/show?id=5
        $url = $_SERVER['REQUEST_URI'];

        // Pour séparer le chemin des paramètres après le ? 
        $urlSegments = explode('?', $url);
        $urlPath = $urlSegments[0];

        // GET ou POST
        $method = $_SERVER['REQUEST_METHOD'];

        foreach (self::$routes as $route) {

            // Le chemin ET la méthode doivent correspondre
            if (BASE.$route['url'] == $urlPath && $route['method'] == $method) {

                // 'HomeController@index' devient ['HomeController', 'index']
                $controllerSegments = explode('@', $route['controller']);
                $controllerName = 'App\\Controllers\\'.$controllerSegments[0];
                $methodName = $controllerSegments[1];

                // Crée le contrôleur (ex. : new App\Controllers\HomeController())
                $controllerInstance = new $controllerName();

                if ($method == "GET") {
                    if (isset($urlSegments[1])) {
                        // Transforme 'id=5' en ['id' => '5']
                        parse_str($urlSegments[1], $queryParams);
                        $controllerInstance->$methodName($queryParams);
                    } else {
                        $controllerInstance->$methodName();
                    }

                } elseif ($method == "POST") {
                    if (isset($urlSegments[1])) {
                        parse_str($urlSegments[1], $queryParams);
                        $controllerInstance->$methodName($_POST, $queryParams);
                    } else {
                        $controllerInstance->$methodName($_POST);
                    }
                }

                
                return;
            }
        }

        
        http_response_code(404);
        View::render('error', ['message' => "Cette page n'existe pas."]);
    }
}