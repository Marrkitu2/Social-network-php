<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class SecurityTest extends TestCase
{
    public function testLosFormulariosSinTokenCsrfSeRechazan(): void
    {
        $this->loggedInUser();

        $response = $this->post('/posts', ['body' => 'Hola'], withCsrf: false);
        $this->assertSame(419, $response->status);

        $forged = $this->post('/posts', ['body' => 'Hola', '_csrf' => str_repeat('a', 64)], withCsrf: false);
        $this->assertSame(419, $forged->status);

        $this->assertSame(0, (int) $this->app->db->value('SELECT COUNT(*) FROM posts'));
    }

    public function testElHtmlDeLosUsuariosSeEscapa(): void
    {
        $this->loggedInUser();
        $this->post('/posts', ['body' => '<script>alert("xss")</script> <img src=x onerror=alert(1)>']);

        $page = $this->get('/');
        $this->assertDontSee($page, '<script>alert');
        $this->assertDontSee($page, '<img src=x');
        $this->assertSee($page, '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;');
    }

    public function testRenderTextEnlazaMencionesHashtagsYUrlsSinRomperElEscapado(): void
    {
        $html = render_text("Hola @ana_dev, mira #php en https://example.com/a?b=1&c=2 <b>\"x\"</b>");

        $this->assertStringContainsString('<a href="/u/ana_dev" class="mention">@ana_dev</a>', $html);
        $this->assertStringContainsString('<a href="/tags/php" class="hashtag">#php</a>', $html);
        $this->assertStringContainsString('href="https://example.com/a?b=1&amp;c=2"', $html);
        $this->assertStringContainsString('&lt;b&gt;&quot;x&quot;&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>', $html);
        // Un email no es una mención y una entidad HTML no es un hashtag.
        $this->assertStringNotContainsString('/u/example', render_text('ana@example.com'));
        $this->assertStringNotContainsString('/tags/039', render_text("it's"));
    }

    public function testCabecerasDeSeguridad(): void
    {
        $response = $this->get('/');

        $this->assertStringContainsString("script-src 'self'", $response->headers['Content-Security-Policy']);
        $this->assertSame('DENY', $response->headers['X-Frame-Options']);
        $this->assertSame('nosniff', $response->headers['X-Content-Type-Options']);
    }

    public function testNoSePuedenBorrarPublicacionesAjenas(): void
    {
        $luis = $this->createUser('luis');
        $postId = $this->app->posts->create($luis, 'De Luis', null);
        $this->loggedInUser('ana');

        $this->assertSame(403, $this->post("/posts/$postId/delete")->status);
        $this->assertSame(1, (int) $this->app->db->value('SELECT COUNT(*) FROM posts'));
    }

    public function testNoSePuedenBorrarComentariosAjenosEnPublicacionesAjenas(): void
    {
        $luis = $this->createUser('luis');
        $marta = $this->createUser('marta');
        $postId = $this->app->posts->create($luis, 'De Luis', null);
        $commentId = $this->app->comments->create($postId, $marta, 'De Marta');
        $this->loggedInUser('ana');

        $this->assertSame(403, $this->post("/comments/$commentId/delete")->status);
    }

    public function testRechazaFicherosQueNoSonImagenes(): void
    {
        $this->loggedInUser();

        $this->post('/posts', ['body' => 'Mira'], ['image' => $this->fakeMaliciousUpload()]);

        $this->assertStringContainsString('Solo se admiten imágenes', $this->flashMessages());
        $this->assertSame(0, (int) $this->app->db->value('SELECT COUNT(*) FROM posts'));
        $this->assertSame([], glob($this->uploads . '/posts/*') ?: []);
    }

    public function testLaRedireccionDeVueltaNoSaleDeLaWeb(): void
    {
        $this->loggedInUser();

        $response = $this->post('/posts', ['body' => 'Hola'], headers: ['referer' => 'https://malicioso.example/phishing']);

        $this->assertRedirect($response, '/');
    }

    public function testLasRespuestasJsonNoRedirigenSinSesion(): void
    {
        $response = $this->app->handle(new \App\Core\Request('POST', '/posts/1/like', [], [
            '_csrf' => $this->app->csrf->token(),
        ], [], ['accept' => 'application/json']));

        $this->assertSame(401, $response->status);
        $this->assertSame(['error' => 'Necesitas iniciar sesión.'], json_decode($response->body, true));
    }
}
