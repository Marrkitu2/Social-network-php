<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class SocialTest extends TestCase
{
    public function testSeguirYDejarDeSeguir(): void
    {
        $ana = $this->loggedInUser('ana');
        $luis = $this->createUser('luis');

        $this->assertRedirect($this->post('/u/luis/follow'));
        $this->assertTrue($this->app->follows->isFollowing($ana, $luis));
        $this->assertSame(1, $this->app->notifications->unreadCount($luis));

        $this->post('/u/luis/follow');
        $this->assertFalse($this->app->follows->isFollowing($ana, $luis));
        $this->assertSame(0, $this->app->notifications->unreadCount($luis)); // el aviso se retira
    }

    public function testSeguirConFetchDevuelveJson(): void
    {
        $this->loggedInUser('ana');
        $this->createUser('luis');

        $response = $this->postJson('/u/luis/follow');

        $this->assertSame(200, $response->status);
        $this->assertSame(['following' => true, 'followers' => 1], json_decode($response->body, true));
    }

    public function testNadiePuedeSeguirseASiMismo(): void
    {
        $this->loggedInUser('ana');
        $this->assertSame(422, $this->post('/u/ana/follow')->status);
        $this->assertSame(404, $this->post('/u/no_existe/follow')->status);
    }

    public function testElInicioMuestraSoloLoDeQuienSigues(): void
    {
        $ana = $this->loggedInUser('ana');
        $luis = $this->createUser('luis');
        $marta = $this->createUser('marta');
        $this->app->posts->create($luis, 'Post de Luis', null);
        $this->app->posts->create($marta, 'Post de Marta', null);
        $this->app->posts->create($ana, 'Post de Ana', null);
        $this->app->follows->toggle($ana, $luis);

        $home = $this->get('/');
        $this->assertSee($home, 'Post de Luis');
        $this->assertSee($home, 'Post de Ana');
        $this->assertDontSee($home, 'Post de Marta');

        $this->assertSee($this->get('/explore'), 'Post de Marta'); // Explorar muestra todo
    }

    public function testMeGustaConFetchYNotificacion(): void
    {
        $this->loggedInUser('ana');
        $luis = $this->createUser('luis');
        $postId = $this->app->posts->create($luis, 'Mi proyecto', null);

        $liked = json_decode($this->postJson("/posts/$postId/like")->body, true);
        $this->assertSame(['liked' => true, 'count' => 1], $liked);
        $this->assertSame(1, $this->app->notifications->unreadCount($luis));

        $unliked = json_decode($this->postJson("/posts/$postId/like")->body, true);
        $this->assertSame(['liked' => false, 'count' => 0], $unliked);
        $this->assertSame(0, $this->app->notifications->unreadCount($luis));
    }

    public function testDarMeGustaATuPropiaPublicacionNoTeNotifica(): void
    {
        $ana = $this->loggedInUser('ana');
        $postId = $this->app->posts->create($ana, 'Mío', null);

        $this->postJson("/posts/$postId/like");

        $this->assertSame(0, $this->app->notifications->unreadCount($ana));
    }

    public function testComentarYBorrarComentarios(): void
    {
        $ana = $this->loggedInUser('ana');
        $luis = $this->createUser('luis');
        $postId = $this->app->posts->create($luis, 'Opiniones?', null);

        $this->assertRedirect($this->post("/posts/$postId/comments", ['body' => '¡Me encanta!']));
        $this->assertSee($this->get("/posts/$postId"), '¡Me encanta!');
        $this->assertSame(1, $this->app->notifications->unreadCount($luis));

        $commentId = (int) $this->app->db->value('SELECT id FROM comments');
        $this->assertRedirect($this->post("/comments/$commentId/delete"));
        $this->assertSame(0, (int) $this->app->db->value('SELECT COUNT(*) FROM comments'));
    }

    public function testElAutorDeLaPublicacionPuedeBorrarComentariosAjenos(): void
    {
        $luis = $this->createUser('luis');
        $ana = $this->loggedInUser('ana');
        $postId = $this->app->posts->create($ana, 'Mi post', null);
        $commentId = $this->app->comments->create($postId, $luis, 'Spam');

        $this->assertRedirect($this->post("/comments/$commentId/delete"));
        $this->assertSame(0, (int) $this->app->db->value('SELECT COUNT(*) FROM comments'));
    }

    public function testLasNotificacionesSeMarcanComoLeidas(): void
    {
        $ana = $this->loggedInUser('ana');
        $luis = $this->createUser('luis', name: 'Luis Pérez');
        $this->app->notifications->notify($ana, $luis, 'follow');

        $this->assertSee($this->get('/'), 'notif-badge');
        $page = $this->get('/notifications');
        $this->assertSee($page, 'Luis Pérez');
        $this->assertSee($page, 'ha empezado a seguirte');
        $this->assertSame(0, $this->app->notifications->unreadCount($ana));
        $this->assertDontSee($this->get('/'), 'notif-badge');
    }

    public function testSugerenciasYBusqueda(): void
    {
        $ana = $this->loggedInUser('ana');
        $luis = $this->createUser('luis');
        $this->createUser('lucia');
        $this->app->follows->toggle($ana, $luis);

        $suggested = array_column($this->app->users->suggestions($ana), 'username');
        $this->assertSame(['lucia'], $suggested); // ni ella misma ni a quien ya sigue

        $search = $this->get('/search?q=lu');
        $this->assertSee($search, '@luis');
        $this->assertSee($search, '@lucia');
        $this->assertSee($search, '2 personas encontradas');

        // Los comodines de SQL se buscan como texto normal.
        $this->assertSee($this->get('/search?q=%25'), '0 personas encontradas');

        // Buscar "#tema" lleva a la página del hashtag.
        $this->assertRedirect($this->get('/search?q=%23PHP'), '/tags/php');
    }

    public function testPerfilesYListasDeSeguidores(): void
    {
        $ana = $this->loggedInUser('ana');
        $luis = $this->createUser('luis', name: 'Luis Pérez');
        $this->app->follows->toggle($luis, $ana);
        $this->app->posts->create($luis, 'Hola desde mi perfil', null);

        $profile = $this->get('/u/luis');
        $this->assertSee($profile, 'Luis Pérez');
        $this->assertSee($profile, 'Hola desde mi perfil');
        $this->assertSee($profile, 'Te sigue');

        $this->assertSee($this->get('/u/ana/followers'), '@luis');
        $this->assertSame(404, $this->get('/u/no_existe')->status);
    }
}
