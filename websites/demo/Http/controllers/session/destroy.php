<?php

use Core\ApiToken;
use Core\Authenticator;

if (wantsJson()) {
    (new ApiToken)->revoke(bearerToken());

    return jsonView('session/destroy.json.php');
}

(new Authenticator)->logout();

header('Location: /');
exit();