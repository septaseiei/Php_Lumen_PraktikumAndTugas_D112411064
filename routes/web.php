<?php

/** @var \Laravel\Lumen\Routing\Router $router */

// Endpoint 1: GET /
$router->get('/', 'UsersController@status');

// Endpoint 2: GET /users
$router->get('/users', 'UsersController@index');

// Endpoint 3: GET /users/{userId}
$router->get('/users/{userId}', 'UsersController@show');

$router->get('/posts', 'PostsController@index');

$router->get('products/expensive', 'ProductsController@getExpensiveProducts');

$router->get('/posts', 'PostsController@index');
$router->post('/posts', 'PostsController@store');
$router->get('/post/{id}', 'PostsController@show');
$router->put('/post/{id}', 'PostsController@update');
$router->delete('/post/{id}', 'PostsController@destroy');

$router->get('/customers', 'CustomersController@index');
$router->post('/customers', 'CustomersController@store');
$router->get('/customer/{id}', 'CustomersController@show');
$router->put('/customer/{id}', 'CustomersController@update');
$router->delete('/customer/{id}', 'CustomersController@destroy');

$router->group(['prefix' => 'auth'], function () use ($router) {

    $router->post('/register', 'AuthController@register');
    $router->post('/login', 'AuthController@login');
});

$router->group(['middleware' => 'auth'], function ($router) {
    $router->get('/posts', 'PostsController@index');
    $router->post('/posts', 'PostsController@store');
    $router->get('/post/{id}', 'PostsController@show');
    $router->put('/post/{id}', 'PostsController@update');
    $router->delete('/post/{id}', 'PostsController@destroy');

    $router->post('/profiles', 'ProfilesController@store');
});

$router->group(['middleware' => ['auth']], function () use ($router) {
    $router->get('/products', 'ProductController@index');
    $router->post('/products', 'ProductController@store');
    $router->get('/products/{id}', 'ProductController@show');
    $router->put('/products/{id}', 'ProductController@update');
    $router->delete('/products/{id}', 'ProductController@destroy');
});


// public routing
$router->get('/public/posts', 'PublicController\PostsController@index');
$router->get('/public/post/{id}', 'PublicController\PostsController@show');

// tantangan comment
$router->get('/public/post/{postId}/comments', 'PublicController\CommentsController@indexByPost');
$router->post('/public/post/{postId}/comments', 'PublicController\CommentsController@store');

// tantangan profile
$router->get('/public/user/{userId}/profile', 'PublicController\ProfilesController@show');
$router->post('/public/user/{userId}/profile', 'PublicController\ProfilesController@upsert');

// profile routing
$router->get('/profile/{userId}', 'ProfilesController@show');
$router->get('/profile/image/{imageName}', 'ProfilesController@image');

$router->get('/post/image/{imageName}', 'PostsController@image');