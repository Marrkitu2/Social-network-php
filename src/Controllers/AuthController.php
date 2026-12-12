<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

final class AuthController extends Controller
{
    /** Hash real de una contraseña inventada: se compara cuando el usuario no existe. */
    private const DUMMY_HASH = '$2y$10$NVM7.EUlEl/TQ/Oes4aHF.CR4vtOSp/3a8tIfxgxW72M/On9UDCfS';

    public function showLogin(Request $request): Response
    {
        return $this->render('auth/login', ['old' => [], 'error' => null]);
    }

    public function login(Request $request): Response
    {
        $identifier = $request->input('identifier');
        $password = (string) ($request->body['password'] ?? '');
        $limiter = $this->app->rateLimiter;

        if ($limiter->tooManyAttempts($request->ip, $identifier)) {
            return $this->render('auth/login', [
                'old' => ['identifier' => $identifier],
                'error' => 'Demasiados intentos fallidos. Espera 15 minutos antes de volver a probar.',
            ], 429);
        }

        $user = $identifier !== '' ? $this->app->users->findForLogin($identifier) : null;
        // password_verify siempre se ejecuta, exista o no el usuario, para que
        // la respuesta tarde lo mismo y no delate qué cuentas existen.
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;
        if (!password_verify($password, $hash) || $user === null) {
            $limiter->hit($request->ip, $identifier);
            return $this->render('auth/login', [
                'old' => ['identifier' => $identifier],
                'error' => 'El usuario o la contraseña no son correctos.',
            ], 422);
        }

        $limiter->clear($request->ip, $identifier);
        $this->app->users->rehashIfNeeded((int) $user['id'], $user['password_hash'], $password);
        $this->app->auth->login($user);

        return $this->redirect('/', 'success', '¡Hola de nuevo, ' . $user['name'] . '!');
    }

    public function showRegister(Request $request): Response
    {
        return $this->render('auth/register', ['old' => [], 'errors' => []]);
    }

    public function register(Request $request): Response
    {
        $data = [
            'name' => $request->input('name'),
            'username' => $request->input('username'),
            'email' => mb_strtolower($request->input('email')),
            'password' => (string) ($request->body['password'] ?? ''),
            'password_confirmation' => (string) ($request->body['password_confirmation'] ?? ''),
        ];

        $v = (new Validator($data))
            ->required('name')->length('name', 2, 60)
            ->required('username')->length('username', 3, 20)
            ->pattern('username', '/^[a-zA-Z0-9_]+$/', 'Solo letras sin tildes, números y guion bajo.')
            ->required('email')->email('email')->length('email', 3, 255)
            ->required('password')->length('password', 8, 72)
            ->pattern('password', '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'Debe tener al menos una letra y un número.')
            ->same('password_confirmation', 'password', 'Las contraseñas no coinciden.');

        if (!isset($v->errors()['username']) && $this->app->users->usernameExists($data['username'])) {
            $v->addError('username', 'Ese nombre de usuario ya está cogido.');
        }
        if (!isset($v->errors()['email']) && $this->app->users->emailExists($data['email'])) {
            $v->addError('email', 'Ya hay una cuenta con ese email.');
        }

        if ($v->fails()) {
            unset($data['password'], $data['password_confirmation']); // nunca se devuelve la contraseña al formulario
            return $this->render('auth/register', ['old' => $data, 'errors' => $v->errors()], 422);
        }

        $id = $this->app->users->create($data['username'], $data['name'], $data['email'], $data['password']);
        $this->app->auth->login($this->app->users->find($id));

        return $this->redirect('/explore', 'success', '¡Bienvenido a ' . $this->app->config['app']['name'] . '! Empieza siguiendo a alguien.');
    }

    public function logout(Request $request): Response
    {
        $this->app->auth->logout();
        return $this->redirect('/login', 'info', 'Has cerrado sesión.');
    }
}
