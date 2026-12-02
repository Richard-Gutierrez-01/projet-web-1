<?php
use App\Routes\Route;

Route::get('/', 'HomeController@index');
Route::get('/login', 'AuthController@create');

Route::post('/login', 'AuthController@store');
Route::post('/logout', 'AuthController@delete');

Route::dispatch();