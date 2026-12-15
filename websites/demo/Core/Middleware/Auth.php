<?php

namespace Core\Middleware;

use Core\ApiToken;

class Auth
{
    public function handle()
    {
        if (wantsJson()) {
            if (! (new ApiToken)->findUser(bearerToken())) {
                jsonView('errors.json.php', ['errors' => ['message' => 'Unauthorized']], 401);
                exit();
            }

            return;
        }

        if(!($_SESSION['user'] ?? false)){
            header('Location: /');
            exit();
        }
    }
}