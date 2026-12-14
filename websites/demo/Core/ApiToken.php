<?php

namespace Core;

class ApiToken
{
    public const LIFETIME_SECONDS = 3600;

    public function create($userId)
    {
        $token = bin2hex(random_bytes(32));

        //Guardo el hash del token
        $this->db()->query(
            'INSERT INTO api_tokens(user_id, token_hash, expires_at)
             VALUES(:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL ' . self::LIFETIME_SECONDS . ' SECOND))', [
            'user_id' => $userId,
            'token_hash' => $this->hash($token)
        ]);

        return $token;
    }

    //Funcion para seleccionar un usuario según su token
    public function findUser($token)
    {
        if (! $token) {
            return false;
        }

        return $this->db()->query(
            'SELECT users.id, users.email FROM api_tokens
             JOIN users ON users.id = api_tokens.user_id
             WHERE api_tokens.token_hash = :token_hash AND api_tokens.expires_at > NOW()', [
            'token_hash' => $this->hash($token)
        ])->find();
    }

    public function revoke($token)
    {
        $this->db()->query('DELETE FROM api_tokens WHERE token_hash = :token_hash', [
            'token_hash' => $this->hash($token)
        ]);
    }

    //Hasheo el token
    private function hash($token)
    {
        return hash('sha256', $token);
    }

    private function db()
    {
        return App::resolve(Database::class);
    }
}
