<?php
use App\Routes\Route;

Route::get('/', 'HomeController@index');
Route::get('/login', 'AuthController@create');

Route::post('/login', 'AuthController@store');
Route::post('/logout', 'AuthController@delete');

Route::get('/register/client', 'UserController@createClient');
Route::post('/register/client', 'UserController@storeClient');

Route::get('/user', 'AccountController@show');

Route::get('/user/edit', 'AccountController@edit');
Route::post('/user/edit', 'AccountController@update');

Route::get('/user/password', 'AccountController@password');
Route::post('/user/password', 'AccountController@updatePassword');

Route::get('/user/delete', 'AccountController@delete');
Route::post('/user/delete', 'AccountController@deleteAccount');

Route::get('/register/owner', 'UserController@createOwner');
Route::post('/register/owner', 'UserController@storeOwner');

Route::get('/shops/show', 'ShopController@show');
Route::get('/shops/owned', 'ShopController@owned');
Route::get('/shops/create', 'ShopController@create');
Route::post('/shops/create', 'ShopController@store');
Route::get('/shops/edit', 'ShopController@edit');
Route::post('/shops/edit', 'ShopController@update');
Route::post('/shops/delete', 'ShopController@delete');

// Gestion des produits
Route::get('/products/create', 'ProductController@create');
Route::post('/products/create', 'ProductController@store');
Route::get('/products/edit', 'ProductController@edit');
Route::post('/products/edit', 'ProductController@update');
Route::post('/products/delete', 'ProductController@delete');

Route::get('/reviews/create', 'ReviewController@create');
Route::post('/reviews/create', 'ReviewController@store');

Route::get('/shops/favorites', 'FavoriteController@index');

// Panier 
Route::get('/cart', 'CartController@show');
Route::post('/cart/add', 'CartController@store');
Route::post('/cart/update', 'CartController@update');
Route::post('/cart/delete', 'CartController@delete');

// Commandes
Route::post('/order/create', 'OrderController@store');
Route::get('/user/orders', 'OrderController@index');
Route::get('/user/orders/show', 'OrderController@show');
Route::post('/user/orders/cancel', 'OrderController@cancel');

// Espace administrateur
Route::get('/admin/users', 'AdminController@users');
Route::post('/admin/users/deactivate', 'AdminController@deactivateUser');
Route::post('/admin/users/reactivate', 'AdminController@reactivateUser');
Route::get('/admin/shops', 'AdminController@shops');
Route::post('/admin/shops/deactivate', 'AdminController@deactivateShop');
Route::post('/admin/shops/reactivate', 'AdminController@reactivateShop');
Route::post('/admin/shops/delete', 'AdminController@deleteShop');


// API JSON
Route::post('/api/account/password/validate', 'ApiController@validatePassword');
Route::post('/api/favorites/store', 'FavoriteController@store');
Route::post('/api/favorites/delete', 'FavoriteController@delete');
Route::get('/api/shops', 'ApiController@shops');
Route::post('/api/cities', 'ApiController@cities');

Route::dispatch();