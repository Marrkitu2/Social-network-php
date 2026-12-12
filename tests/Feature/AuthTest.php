<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class AuthTest extends TestCase
{
    private function registerData(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Ana García',
            'username' => 'ana_dev',
            'email' => 'Ana@Example.com',
            'password' => 'Secreta123',
            'password_confirmation' => 'Secreta123',
        ];
    }

    public function testRegistroCreaLaCuentaEIniciaSesion(): void
    {
        $response = $this->post('/register', $this->registerData());

        $this->assertRedirect($response, '/explore');
        $user = $this->app->auth->user();
        $this->assertSame('ana_dev', $user['username']);
        $this->assertSame('ana@example.com', $user['email']); // email normalizado
        $this->assertNotSame('Secreta123', $this->app->db->value('SELECT password_hash FROM users'));
    }

    public function testRegistroValidaLosCampos(): void
    {
        $response = $this->post('/register', $this->registerData([
            'username' => 'ana dev!',
            'email' => 'no-es-email',
            'password' => 'solo-letras',
            'password_confirmation' => 'otra',
        ]));

        $this->assertSame(422, $response->status);
        $this->assertSee($response, 'Solo letras sin tildes, números y guion bajo.');
        $this->assertSee($response, 'Introduce un email válido.');
        $this->assertSee($response, 'Debe tener al menos una letra y un número.');
        $this->assertSee($response, 'Las contraseñas no coinciden.');
        $this->assertDontSee($response, 'solo-letras'); // la contraseña nunca vuelve al formulario
        $this->assertNull($this->app->auth->user());
    }

    public function testNoPermiteUsuariosNiEmailsRepetidos(): void
    {
        $this->createUser('ana_dev');

        $response = $this->post('/register', $this->registerData(['username' => 'ANA_DEV', 'email' => 'ana_dev@EXAMPLE.com']));

        $this->assertSame(422, $response->status);
        $this->assertSee($response, 'Ese nombre de usuario ya está cogido.');
        $this->assertSee($response, 'Ya hay una cuenta con ese email.');
    }

    public function testLoginConEmailOConNombreDeUsuario(): void
    {
        $this->createUser('ana', 'Secreta123');

        $this->assertRedirect($this->post('/login', ['identifier' => 'ANA@example.com', 'password' => 'Secreta123']), '/');
        $this->assertSame('ana', $this->app->auth->user()['username']);

        $this->app->auth->logout();
        $this->assertRedirect($this->post('/login', ['identifier' => 'ana', 'password' => 'Secreta123']), '/');
    }

    public function testLoginIncorrectoDaUnMensajeGenerico(): void
    {
        $this->createUser('ana', 'Secreta123');

        $wrongPassword = $this->post('/login', ['identifier' => 'ana', 'password' => 'mala']);
        $unknownUser = $this->post('/login', ['identifier' => 'nadie', 'password' => 'mala']);

        $this->assertSame(422, $wrongPassword->status);
        $this->assertSee($wrongPassword, 'El usuario o la contraseña no son correctos.');
        $this->assertSee($unknownUser, 'El usuario o la contraseña no son correctos.');
        $this->assertNull($this->app->auth->user());
    }

    public function testBloqueaTrasCincoIntentosFallidos(): void
    {
        $this->createUser('ana', 'Secreta123');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['identifier' => 'ana', 'password' => 'mala'], ip: '10.0.0.1');
        }

        // Ni siquiera la contraseña correcta funciona desde esa IP durante 15 minutos...
        $blocked = $this->post('/login', ['identifier' => 'ana', 'password' => 'Secreta123'], ip: '10.0.0.1');
        $this->assertSame(429, $blocked->status);
        $this->assertSee($blocked, 'Demasiados intentos fallidos');

        // ...pero desde otra IP sí.
        $this->assertRedirect($this->post('/login', ['identifier' => 'ana', 'password' => 'Secreta123'], ip: '10.0.0.2'), '/');
    }

    public function testLasPaginasPrivadasRedirigenAlLogin(): void
    {
        foreach (['/explore', '/notifications', '/settings', '/u/ana', '/posts/1'] as $path) {
            $this->assertRedirect($this->get($path), '/login');
        }
        $this->assertSee($this->get('/'), 'Comparte lo que estás construyendo'); // portada pública
    }

    public function testConSesionIniciadaElLoginRedirigeAlInicio(): void
    {
        $this->loggedInUser();
        $this->assertRedirect($this->get('/login'), '/');
        $this->assertRedirect($this->get('/register'), '/');
    }

    public function testCerrarSesion(): void
    {
        $this->loggedInUser();

        $this->assertRedirect($this->post('/logout'), '/login');
        $this->assertNull($this->app->auth->user());
    }
}
