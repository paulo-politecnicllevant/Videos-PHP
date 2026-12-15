<?php

use Core\Session;
use Core\ValidationException;

const BASE_PATH = __DIR__ . '/../';

require BASE_PATH . '/vendor/autoload.php';

require BASE_PATH . 'Core/functions.php';

//Autentifico la sesion del token
if (! wantsJson()) {
    session_start();
}

require base_path('bootstrap.php');

$router = new \Core\Router();
$routes = require base_path('routes.php');

$uri = parse_url($_SERVER['REQUEST_URI'])['path'];
$method = $_POST['_method'] ?? $_SERVER['REQUEST_METHOD'];

try{
    $router->route($uri, $method);
}catch (ValidationException $exception){
    //Si hay erroes, los devuelvo en un JSON
    if (wantsJson()) {
        jsonView('errors.json.php', ['errors' => $exception->errors], 422);
        exit();
    }

    Session::flash('errors', $exception->errors);
    Session::flash('old', $exception->old);

    return redirect($router->previousURL());
}

Session::unflash();