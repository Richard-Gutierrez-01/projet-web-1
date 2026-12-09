<?php
namespace App\Models;
use App\Models\CRUD;

class Province extends CRUD {
    protected $table = 'provinces';
    protected $primaryKey = 'id';
}