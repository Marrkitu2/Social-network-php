<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class PostTest extends TestCase
{
    public function testPublicarTextoApareceEnElInicio(): void
    {
        $this->loggedInUser('ana');

        $this->assertRedirect($this->post('/posts', ['body' => 'Mi primera publicación']));
        $this->assertStringContainsString('Publicado.', $this->flashMessages());
        $this->assertSee($this->get('/'), 'Mi primera publicación');
    }

    public function testNoSePuedePublicarVacioNiDemasiadoLargo(): void
    {
        $this->loggedInUser();

        $this->post('/posts', ['body' => '   ']);
        $this->assertStringContainsString('Escribe algo o añade una imagen.', $this->flashMessages());

        $this->session->takeFlashes();
        $this->post('/posts', ['body' => str_repeat('a', 1001)]);
        $this->assertStringContainsString('no puede superar los 1000 caracteres', $this->flashMessages());

        $this->assertSame(0, (int) $this->app->db->value('SELECT COUNT(*) FROM posts'));
    }

    public function testPublicarConImagenLaGuardaComoWebp(): void
    {
        $this->loggedInUser();

        $this->post('/posts', ['body' => ''], ['image' => $this->fakeImageUpload(2400, 1200)]);

        $path = $this->app->db->value('SELECT image_path FROM posts');
        $this->assertMatchesRegularExpression('#^/uploads/posts/[a-f0-9]{32}\.webp$#', $path);
        $file = $this->uploads . substr($path, strlen('/uploads'));
        $this->assertFileExists($file);
        $this->assertSame(1600, getimagesize($file)[0]); // redimensionada a 1600 px de ancho
    }

    public function testExtraeLosHashtagsYLosMuestraEnSuPagina(): void
    {
        $this->loggedInUser();
        $this->post('/posts', ['body' => 'Aprendiendo #PHP y #SQL con #php']);

        $tags = array_column($this->app->db->all('SELECT tag FROM post_hashtags ORDER BY tag'), 'tag');
        $this->assertSame(['php', 'sql'], $tags);

        $page = $this->get('/tags/php');
        $this->assertSee($page, 'Aprendiendo');
        $this->assertSee($page, 'href="/tags/php"');
        $this->assertDontSee($this->get('/tags/javascript'), 'Aprendiendo');
    }

    public function testPaginaDeUnaPublicacion(): void
    {
        $this->loggedInUser();
        $this->post('/posts', ['body' => 'Hola mundo']);
        $id = (int) $this->app->db->value('SELECT id FROM posts');

        $this->assertSee($this->get("/posts/$id"), 'Hola mundo');
        $this->assertSame(404, $this->get('/posts/9999')->status);
        $this->assertSame(404, $this->get('/posts/abc')->status);
    }

    public function testBorrarUnaPublicacionPropiaBorraTambienSuImagen(): void
    {
        $this->loggedInUser();
        $this->post('/posts', ['body' => 'Con foto'], ['image' => $this->fakeImageUpload()]);
        $post = $this->app->db->first('SELECT id, image_path FROM posts');
        $file = $this->uploads . substr($post['image_path'], strlen('/uploads'));

        $this->assertRedirect($this->post("/posts/{$post['id']}/delete"));

        $this->assertSame(0, (int) $this->app->db->value('SELECT COUNT(*) FROM posts'));
        $this->assertFileDoesNotExist($file);
    }

    public function testLaPaginacionDelFeed(): void
    {
        $me = $this->loggedInUser();
        for ($i = 1; $i <= 17; $i++) {
            $this->app->posts->create($me, "Publicación número $i", null);
        }

        $first = $this->get('/');
        $this->assertSee($first, 'Publicación número 17');
        $this->assertSee($first, 'Más antiguas');
        $this->assertDontSee($first, 'Publicación número 2<');

        $second = $this->get('/?page=2');
        $this->assertSee($second, 'Publicación número 1<');
        $this->assertSee($second, 'Más recientes');
    }
}
