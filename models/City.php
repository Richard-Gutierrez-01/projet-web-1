<?php
namespace App\Models;
use App\Models\CRUD;

class City extends CRUD {
    protected $table = 'cities';
    protected $primaryKey = 'id';

    /// Retourne les identifiants des villes appartenant à une province donnée
    public function selectIdsByProvince(string $provinceId): array {
        $sql = "SELECT id
                FROM cities
                WHERE province_id = :province_id
                ORDER BY name ASC";

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':province_id', $provinceId);
        $stmt->execute();

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }
}