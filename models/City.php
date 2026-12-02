<?php
namespace App\Models;
use App\Models\CRUD;

class City extends CRUD {
    protected $table = 'cities';
    protected $primaryKey = 'id';
}