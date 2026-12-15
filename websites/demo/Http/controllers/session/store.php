<?php

use Core\ApiToken;
use Core\Authenticator;
use Http\Forms\LoginForm;

$form = LoginForm::validate($attributes = [
    'email' => input('email', ''),
    'password' => input('password', '')
]);

$auth = new Authenticator;
$errorMessage = 'No matching account found for that email address and password.';

//Si la petición es REST, devuelvo un token
if (wantsJson()) {
    $user = $auth->validate($attributes['email'], $attributes['password']);

    if (! $user) {
        return jsonView('errors.json.php', [
            'errors' => ['email' => $errorMessage]
        ], 401);
    }

    return jsonView('session/store.json.php', [
        'token' => (new ApiToken)->create($user['id']),
        'user' => $user
    ], 201);
}

$signedIn = $auth->attempt(
    $attributes['email'], $attributes['password']
);

if (!$signedIn) {
    $form->error('email', $errorMessage)->throw();
}

redirect('/');