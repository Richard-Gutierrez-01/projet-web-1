<?php
namespace App\Controllers;

use App\Providers\Validator;

class ApiController {

    // POST /api/account/password/validate, reçoit {"password": "..."} en JSON
    // Valide : 200 {"valid": true},  Invalide : 422 {"valid": false, "field_errors": {"password": "message"}}
    public function validatePassword($data = []) {
        $body = json_decode(file_get_contents('php://input'), true);

        header('Content-Type: application/json; charset=utf-8');

        // Comme dans Go : un champ absent compte comme un mot de passe vide
        $password = is_array($body) ? ($body['password'] ?? '') : null;

        // Requête invalide : pas de JSON, ou un mot de passe qui n'est pas du texte
        if (!is_string($password)) {
            http_response_code(400);
            echo json_encode(['message' => 'Requête invalide.']);
            return;
        }

        // Mêmes règles que dans storeClient() et storeOwner()
        $validator = new Validator;
        $validator->field('password', $password, 'Mot de passe')->required()->min(8)->max(64)->password();

        if ($validator->isSuccess()) {
            echo json_encode(['valid' => true]);
            return;
        }

        http_response_code(422);
        echo json_encode([
            'valid' => false,
            'field_errors' => ['password' => $validator->getErrors()['password']]
        ]);
    }
}