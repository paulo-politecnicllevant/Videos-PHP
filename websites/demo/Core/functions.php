<?php

use Core\ApiToken;
use Core\Response;

function dd($value)
{
    echo "<pre>";
    var_dump($value);
    echo "</pre>";

    die();
}

function abort($code = 404)
{
    //Compruebo si es un JSON
    if (wantsJson()) {
        $message = $code === Response::FORBIDDEN ? 'Forbidden' : 'Not found';
        jsonView('errors.json.php', ['errors' => ['message' => $message]], $code);
        die();
    }

    http_response_code($code);

    require base_path("views/{$code}.php");

    die();
}

function urlIs($value) {
    return $_SERVER['REQUEST_URI'] === $value;
}

function authorize($condition, $status = Response::FORBIDDEN){
    if(! $condition){
        abort($status);
    }
}

function base_path($path)
{
    return BASE_PATH . $path;
}

function view($path, $attributes = [])
{
    extract($attributes);

    require base_path('views/' . $path);
}

function redirect($path)
{
    header("Location: {$path}");
    exit();
}

function old($key, $default = '')
{
    return Core\Session::get('old')[$key] ?? $default;
}

//Función para leer la cabezera
function requestHeader($name)
{
    $headers = array_change_key_case(getallheaders());

    return $headers[strtolower($name)] ?? '';
}

//Función para extraer el token
function bearerToken()
{
    return preg_match('/^Bearer\s+(\S+)$/i', requestHeader('Authorization'), $matches)
        ? $matches[1]
        : null;
}

//Funcion para comprobar si la peticion viene de un cliente REST o del navegador
function wantsJson()
{
    return str_contains(requestHeader('Accept'), 'application/json')
        || str_contains(requestHeader('Content-Type'), 'application/json')
        || bearerToken() !== null;
}

function input($key, $default = null)
{
    $data = str_contains(requestHeader('Content-Type'), 'application/json')
        ? json_decode(file_get_contents('php://input'), true)
        : $_POST;

    $value = $data[$key] ?? null;

    return is_string($value) ? $value : $default;
}

//Función para añadir el estado y el JSON
function jsonView($path, $attributes = [], $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    view($path, $attributes);
}

//Id del usuario autenticado, uso el token si la petición es REST y si es web uso la sesión
function authUserId()
{
    if (wantsJson()) {
        $user = (new ApiToken)->findUser(bearerToken());

        return $user ? (int) $user['id'] : null;
    }

    return $_SESSION['user']['id'] ?? null;
}