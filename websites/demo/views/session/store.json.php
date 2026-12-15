<?php

//Declaro aqui las variables para evitar los mensajes de error
/**
 * @var string $token
 * @var array $user
 */


echo json_encode([
    'token' => $token,
    'token_type' => 'Bearer',
    'expires_in' => \Core\ApiToken::LIFETIME_SECONDS,
    'user' => ['id' => $user['id'], 'email' => $user['email']]
]);