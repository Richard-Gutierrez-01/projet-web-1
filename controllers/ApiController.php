<?php
namespace App\Controllers;

class ApiController {

    // POST /api/account/password/validate
    // Reçoit {"password": "..."} en JSON
    // Retourne les critères non respectés : {"errors": ["length", "uppercase", "digit"]}
    public function validatePassword($data = []) {
        $body = json_decode(file_get_contents('php://input'), true);

        header('Content-Type: application/json; charset=utf-8');

        // Requête invalide : pas de JSON ou pas de champ "password"
        if (!is_array($body) || !isset($body['password']) || !is_string($body['password'])) {
            http_response_code(400);
            echo json_encode(['message' => 'Le champ password est obligatoire.']);
            return;
        }

        $password = $body['password'];
        $errors = [];

        // Mêmes règles que min(8) et password() du Validator
        if (mb_strlen($password) < 8) $errors[] = 'length';
        if (!preg_match('/[A-Z]/', $password)) $errors[] = 'uppercase';
        if (!preg_match('/[0-9]/', $password)) $errors[] = 'digit';

        echo json_encode(['errors' => $errors]);
    }
}