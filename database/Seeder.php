<?php

declare(strict_types=1);

namespace Database;

use App\Core\Database;
use App\Models\PostRepository;

/**
 * Datos de ejemplo para probar la red social nada más instalarla.
 * Las fotos de las publicaciones se dibujan con GD, así no hace falta
 * descargar nada.
 */
final class Seeder
{
    private const USERS = [
        ['demo', 'Usuario Demo', 'Cuenta de demostración. Entra con demo / Demo1234 y curiosea.', 'Internet', null],
        ['lucia_codes', 'Lucía Romero', 'Frontend en una agencia de Barcelona. CSS es mi superpoder ✨', 'Barcelona', 'https://example.com/lucia'],
        ['pablo_backend', 'Pablo Ruiz', 'Backend con PHP y Node. Si no tiene tests, no existe.', 'Madrid', null],
        ['sara_ux', 'Sara Méndez', 'Diseño de producto y accesibilidad. Figma > todo.', 'Valencia', null],
        ['dani_php', 'Dani Ortega', 'PHP desde los tiempos de la versión 5. Ahora Laravel y café.', 'Sevilla', null],
        ['marta_data', 'Marta Gil', 'SQL, Python y gráficos que cuentan historias.', 'Bilbao', null],
        ['javi_mobile', 'Javi Torres', 'Apps móviles con Flutter. Corredor los domingos.', 'Málaga', null],
        ['irene_devops', 'Irene Navarro', 'Docker, CI/CD y que nada se caiga un viernes.', 'Zaragoza', null],
    ];

    /** [autor, texto, foto (paleta) o null, hace cuántas horas] */
    private const POSTS = [
        ['lucia_codes', "Por fin he terminado el rediseño del portfolio 🎉 Todo con CSS Grid y sin frameworks. #css #frontend", 'sunset', 2],
        ['pablo_backend', "Recordatorio: nunca concatenéis datos del usuario en una consulta SQL. Sentencias preparadas siempre. #php #seguridad", null, 3],
        ['sara_ux', "Un botón sin texto visible necesita un aria-label. Vuestros usuarios con lector de pantalla os lo agradecerán. #accesibilidad", null, 5],
        ['dani_php', "Hoy en el meetup de @pablo_backend hablamos de PHP 8.3. Los readonly classes son una maravilla. #php", 'ocean', 8],
        ['marta_data', "Un GROUP BY bien puesto ahorra mil líneas de código. #sql #datos", null, 12],
        ['javi_mobile', "Mañana de domingo: 15 km y luego a programar la app de entrenamiento 🏃", 'forest', 20],
        ['irene_devops', "Si tu despliegue necesita un documento de 10 pasos manuales, necesita un pipeline. #devops #docker", null, 26],
        ['lucia_codes', "¿Tailwind o CSS a mano? Yo cada vez lo tengo menos claro 🤔 #css", null, 30],
        ['demo', "¡Hola, Conecta! Esta es mi primera publicación. #hola", null, 34],
        ['pablo_backend', "Un test que nunca ha fallado no ha demostrado nada. Escribid primero el test que falla. #testing", null, 40],
        ['sara_ux', "Nuevo sistema de diseño para el equipo: colores, tipografía y componentes documentados. #diseño", 'candy', 46],
        ['dani_php', "Composer, PSR-4 y un autoloader de 15 líneas: no hace falta más magia. #php", null, 52],
        ['marta_data', "Visualizar es entender. Hoy, mapa de calor de las ventas por hora 📊 #datos", 'sunset', 60],
        ['irene_devops', "Healthchecks en todos los contenedores, por favor. Gracias, mi yo del futuro. #docker", null, 70],
    ];

    private const FOLLOWS = [
        'demo' => ['lucia_codes', 'pablo_backend', 'sara_ux', 'dani_php'],
        'lucia_codes' => ['sara_ux', 'pablo_backend', 'demo', 'irene_devops'],
        'pablo_backend' => ['dani_php', 'irene_devops', 'lucia_codes', 'marta_data'],
        'sara_ux' => ['lucia_codes', 'javi_mobile'],
        'dani_php' => ['pablo_backend', 'demo'],
        'marta_data' => ['pablo_backend', 'irene_devops'],
        'javi_mobile' => ['sara_ux', 'lucia_codes'],
        'irene_devops' => ['pablo_backend', 'marta_data', 'dani_php'],
    ];

    private const COMMENTS = [
        [0, 'sara_ux', '¡Te ha quedado precioso! Me encanta la animación del menú.'],
        [0, 'demo', 'Brutal 👏'],
        [1, 'dani_php', 'Amén. Y escapar la salida en las vistas, que el XSS sigue vivo.'],
        [3, 'pablo_backend', '¡Gracias por venir! La próxima, sobre testing.'],
        [9, 'irene_devops', 'Y que se ejecuten en el CI en cada push 😉'],
    ];

    /** @var array<string, int> */
    private array $ids = [];

    public function __construct(private readonly Database $db, private readonly string $uploadsPath)
    {
    }

    public function run(): void
    {
        $this->db->transaction(function (): void {
            foreach (['post_hashtags', 'notifications', 'likes', 'comments', 'follows', 'posts', 'login_attempts', 'users'] as $table) {
                $this->db->run("DELETE FROM $table");
            }
            $this->users();
            $postIds = $this->posts();
            $this->follows();
            $this->interactions($postIds);
        });
    }

    private function ago(int $hours): string
    {
        return gmdate('Y-m-d H:i:s', time() - $hours * 3600);
    }

    private function users(): void
    {
        $hash = password_hash('Demo1234', PASSWORD_DEFAULT);
        foreach (self::USERS as $i => [$username, $name, $bio, $location, $website]) {
            $this->ids[$username] = $this->db->insert('users', [
                'username' => $username,
                'name' => $name,
                'email' => "$username@example.com",
                'password_hash' => $hash, // todas las cuentas de ejemplo usan Demo1234
                'bio' => $bio,
                'location' => $location,
                'website' => $website,
                'created_at' => $this->ago(24 * (60 - $i * 5)),
                'updated_at' => $this->ago(24),
            ]);
        }
    }

    /** @return list<int> */
    private function posts(): array
    {
        $ids = [];
        foreach (self::POSTS as [$author, $body, $palette, $hoursAgo]) {
            $id = $this->db->insert('posts', [
                'user_id' => $this->ids[$author],
                'body' => $body,
                'image_path' => $palette ? $this->drawPicture($palette) : null,
                'created_at' => $this->ago($hoursAgo),
            ]);
            foreach (PostRepository::extractHashtags($body) as $tag) {
                $this->db->insert('post_hashtags', ['post_id' => $id, 'tag' => $tag]);
            }
            $ids[] = $id;
        }
        return $ids;
    }

    private function follows(): void
    {
        foreach (self::FOLLOWS as $follower => $followed) {
            foreach ($followed as $i => $target) {
                $this->db->insert('follows', [
                    'follower_id' => $this->ids[$follower],
                    'followed_id' => $this->ids[$target],
                    'created_at' => $this->ago(100 + $i),
                ]);
                $this->notify($target, $follower, 'follow', null, 100 + $i);
            }
        }
    }

    /** @param list<int> $postIds */
    private function interactions(array $postIds): void
    {
        $usernames = array_keys($this->ids);
        foreach (self::POSTS as $index => [$author, , , $hoursAgo]) {
            // Cada publicación recibe likes de una parte de los usuarios (de forma determinista).
            foreach ($usernames as $n => $liker) {
                if ($liker !== $author && ($index + $n) % 3 !== 0) {
                    $this->db->insert('likes', [
                        'user_id' => $this->ids[$liker],
                        'post_id' => $postIds[$index],
                        'created_at' => $this->ago(max(0, $hoursAgo - 1)),
                    ]);
                    $this->notify($author, $liker, 'like', $postIds[$index], max(0, $hoursAgo - 1), $n > 2);
                }
            }
        }
        foreach (self::COMMENTS as [$postIndex, $author, $body]) {
            [$postAuthor, , , $hoursAgo] = self::POSTS[$postIndex];
            $this->db->insert('comments', [
                'post_id' => $postIds[$postIndex],
                'user_id' => $this->ids[$author],
                'body' => $body,
                'created_at' => $this->ago(max(0, $hoursAgo - 1)),
            ]);
            $this->notify($postAuthor, $author, 'comment', $postIds[$postIndex], max(0, $hoursAgo - 1), false);
        }
    }

    private function notify(string $to, string $actor, string $type, ?int $postId, int $hoursAgo, bool $read = true): void
    {
        if ($to === $actor) {
            return;
        }
        $this->db->insert('notifications', [
            'user_id' => $this->ids[$to],
            'actor_id' => $this->ids[$actor],
            'type' => $type,
            'post_id' => $postId,
            'read_at' => $read ? $this->ago($hoursAgo) : null,
            'created_at' => $this->ago($hoursAgo),
        ]);
    }

    /** Dibuja una ilustración abstracta (cielo degradado, sol y colinas) y la guarda en WebP. */
    private function drawPicture(string $palette): string
    {
        $palettes = [
            'sunset' => [[255, 154, 98], [124, 77, 255], [255, 214, 102], [64, 46, 122]],
            'ocean' => [[110, 200, 255], [14, 76, 146], [255, 255, 255], [8, 47, 92]],
            'forest' => [[178, 230, 180], [33, 120, 84], [255, 240, 170], [20, 70, 50]],
            'candy' => [[255, 189, 220], [154, 140, 255], [255, 255, 255], [96, 79, 196]],
        ];
        [$top, $bottom, $sun, $hills] = $palettes[$palette];
        $w = 1200;
        $h = 750;
        $img = imagecreatetruecolor($w, $h);

        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            $color = imagecolorallocate(
                $img,
                (int) ($top[0] + ($bottom[0] - $top[0]) * $t),
                (int) ($top[1] + ($bottom[1] - $top[1]) * $t),
                (int) ($top[2] + ($bottom[2] - $top[2]) * $t),
            );
            imageline($img, 0, $y, $w, $y, $color);
        }

        imagefilledellipse($img, 820, 300, 230, 230, imagecolorallocatealpha($img, $sun[0], $sun[1], $sun[2], 20));
        foreach ([[520, 90], [640, 60], [720, 30]] as $i => [$base, $alpha]) {
            $points = [0, $h];
            for ($x = 0; $x <= $w; $x += 60) {
                $points[] = $x;
                $points[] = (int) ($base + 40 * sin($x / (180 + $i * 70) + $i * 2));
            }
            array_push($points, $w, $h);
            imagefilledpolygon($img, $points, imagecolorallocatealpha($img, $hills[0], $hills[1], $hills[2], $alpha));
        }

        $dir = $this->uploadsPath . '/posts';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = bin2hex(random_bytes(16)) . '.webp';
        imagewebp($img, "$dir/$name", 80);
        imagedestroy($img);
        return "/uploads/posts/$name";
    }
}
