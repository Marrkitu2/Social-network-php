<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class SettingsTest extends TestCase
{
    public function testActualizarElPerfil(): void
    {
        $id = $this->loggedInUser('ana');

        $response = $this->post('/settings', [
            'name' => 'Ana García',
            'email' => 'ana.nueva@example.com',
            'bio' => 'Programadora web',
            'location' => 'Girona',
            'website' => 'https://ana.dev',
        ]);

        $this->assertRedirect($response, '/settings');
        $user = $this->app->users->find($id);
        $this->assertSame('Ana García', $user['name']);
        $this->assertSame('Girona', $user['location']);
        $this->assertSee($this->get('/u/ana'), 'Programadora web');
    }

    public function testValidaLaWebYElEmailDuplicado(): void
    {
        $this->createUser('luis');
        $this->loggedInUser('ana');

        $response = $this->post('/settings', [
            'name' => 'Ana',
            'email' => 'luis@example.com',
            'website' => 'javascript:alert(1)',
        ]);

        $this->assertSame(422, $response->status);
        $this->assertSee($response, 'Ya hay otra cuenta con ese email.');
        $this->assertSee($response, 'Introduce una URL que empiece por http:// o https://.');
    }

    public function testSubirYQuitarLaFotoDePerfil(): void
    {
        $id = $this->loggedInUser('ana');

        $this->post('/settings', ['name' => 'Ana', 'email' => 'ana@example.com'], ['avatar' => $this->fakeImageUpload(800, 500)]);

        $path = $this->app->users->find($id)['avatar_path'];
        $file = $this->uploads . substr($path, strlen('/uploads'));
        $this->assertSame([400, 400], array_slice(getimagesize($file), 0, 2)); // recortada en cuadrado

        $this->post('/settings/avatar/delete');
        $this->assertNull($this->app->users->find($id)['avatar_path']);
        $this->assertFileDoesNotExist($file);
    }

    public function testCambiarLaContrasenaExigeLaActual(): void
    {
        $id = $this->loggedInUser('ana');

        $wrong = $this->post('/settings/password', [
            'current_password' => 'NoEsEsta1',
            'password' => 'NuevaClave9',
            'password_confirmation' => 'NuevaClave9',
        ]);
        $this->assertSame(422, $wrong->status);
        $this->assertSee($wrong, 'La contraseña actual no es correcta.');

        $ok = $this->post('/settings/password', [
            'current_password' => 'Secreta123',
            'password' => 'NuevaClave9',
            'password_confirmation' => 'NuevaClave9',
        ]);
        $this->assertRedirect($ok, '/settings');
        $this->assertTrue($this->app->users->passwordMatches($id, 'NuevaClave9'));
    }
}
