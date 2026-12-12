<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session\ArraySession;
use Database\Migrator;
use PHPUnit\Framework\TestCase as BaseTestCase;

/**
 * Base de los tests: levanta la aplicación completa con una base de datos
 * SQLite en memoria (o MySQL si DB_DRIVER=mysql, como en el CI) y permite
 * simular peticiones HTTP sin servidor web.
 */
abstract class TestCase extends BaseTestCase
{
    protected App $app;
    protected ArraySession $session;
    protected string $uploads;

    protected function setUp(): void
    {
        $config = require dirname(__DIR__) . '/config/config.php';
        $driver = getenv('DB_DRIVER') ?: 'sqlite';
        $config['db']['driver'] = $driver;
        $config['db']['sqlite_path'] = ':memory:';
        $config['app']['debug'] = true;
        $config['app']['url'] = 'http://localhost';

        $this->uploads = sys_get_temp_dir() . '/conecta-tests-' . bin2hex(random_bytes(4));
        $config['uploads']['path'] = $this->uploads;

        $db = new Database($config['db']);
        if ($driver === 'mysql') {
            Migrator::dropAll($db);
        }
        Migrator::migrate($db);

        $this->session = new ArraySession();
        $this->app = new App($config, $db, $this->session);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->uploads)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->uploads, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($files as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
            rmdir($this->uploads);
        }
    }

    // ---------- Peticiones ----------

    /** @param array<string, string> $headers */
    protected function get(string $uri, array $headers = []): Response
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);
        return $this->app->handle(new Request('GET', $path, $query, [], [], $headers));
    }

    /**
     * Envía un formulario. Añade el token CSRF salvo que se pida lo contrario.
     *
     * @param array<string, mixed> $data
     * @param array<string, array<string, mixed>> $files
     * @param array<string, string> $headers
     */
    protected function post(string $path, array $data = [], array $files = [], array $headers = [], bool $withCsrf = true, string $ip = '127.0.0.1'): Response
    {
        if ($withCsrf) {
            $data['_csrf'] = $this->app->csrf->token();
        }
        return $this->app->handle(new Request('POST', $path, [], $data, $files, $headers, $ip));
    }

    /** @param array<string, mixed> $data */
    protected function postJson(string $path, array $data = []): Response
    {
        return $this->app->handle(new Request('POST', $path, [], $data, [], [
            'accept' => 'application/json',
            'x-csrf-token' => $this->app->csrf->token(),
        ]));
    }

    // ---------- Datos ----------

    protected function createUser(string $username, string $password = 'Secreta123', ?string $name = null): int
    {
        return $this->app->users->create($username, $name ?? ucfirst($username), "$username@example.com", $password);
    }

    protected function actingAs(int $userId): void
    {
        $this->session->set('user_id', $userId);
        $this->app->auth->refresh();
    }

    protected function loggedInUser(string $username = 'ana'): int
    {
        $id = $this->createUser($username);
        $this->actingAs($id);
        return $id;
    }

    /** Crea un fichero de imagen PNG real como si se hubiera subido por un formulario. */
    protected function fakeImageUpload(int $width = 300, int $height = 200): array
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 109, 93, 252));
        $path = tempnam(sys_get_temp_dir(), 'img');
        imagepng($image, $path);
        imagedestroy($image);
        return ['name' => 'foto.png', 'type' => 'image/png', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize($path)];
    }

    /** Un fichero que dice ser una imagen pero contiene código PHP. */
    protected function fakeMaliciousUpload(): array
    {
        $path = tempnam(sys_get_temp_dir(), 'evil');
        file_put_contents($path, "<?php system(\$_GET['cmd']); ?>");
        return ['name' => 'foto.jpg', 'type' => 'image/jpeg', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize($path)];
    }

    // ---------- Comprobaciones ----------

    protected function assertRedirect(Response $response, ?string $to = null): void
    {
        $this->assertSame(303, $response->status, "Se esperaba una redirección y llegó {$response->status}");
        if ($to !== null) {
            $this->assertSame($to, $response->headers['Location'] ?? null);
        }
    }

    protected function assertSee(Response $response, string $text): void
    {
        $this->assertStringContainsString($text, $response->body);
    }

    protected function assertDontSee(Response $response, string $text): void
    {
        $this->assertStringNotContainsString($text, $response->body);
    }

    /** Lee los avisos flash pendientes (los que se verían en la siguiente página). */
    protected function flashMessages(): string
    {
        return implode(' | ', array_column($this->session->get('_flash', []), 'message'));
    }
}
