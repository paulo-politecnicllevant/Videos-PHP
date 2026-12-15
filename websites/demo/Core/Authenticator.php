<?php

namespace Core;

class Authenticator
{
    public function attempt($email, $password)
    {
        $user = $this->validate($email, $password);

        if($user){
            $this->login($user);

            return true;
        }

        return false;
    }

    public function login($user)
    {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'email' => $user['email']
        ];

        session_regenerate_id(true);
    }

    public function logout()
    {
        Session::destroy();
    }

    //Valido la sesion
    public function validate($email, $password)
    {
        $user = App::resolve(Database::class)
            ->query('select * from users where email = :email', [
                'email' => $email
            ])->find();

        if($user && password_verify($password, $user['password'])){
            return $user;
        }

        return false;
    }
}