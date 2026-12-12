# Conecta · Red social en PHP sin frameworks

[![CI](https://github.com/Marrkitu2/Social-network-php/actions/workflows/ci.yml/badge.svg)](https://github.com/Marrkitu2/Social-network-php/actions/workflows/ci.yml)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Bootstrap 5](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Licencia MIT](https://img.shields.io/badge/licencia-MIT-green)

Red social completa hecha con **PHP 8 sin frameworks**, sobre un **MVC propio**: router, controladores, vistas, acceso a datos, sesiones y seguridad escritos desde cero. Tiene registro e inicio de sesión, perfiles con foto, publicaciones con imágenes, «me gusta», comentarios, seguidores, un feed personalizado, hashtags, búsqueda y notificaciones.

Funciona con **MySQL** en producción y con **SQLite** en desarrollo, sin instalar nada. **No tiene ninguna dependencia en producción**: solo PHP y sus extensiones estándar.

![Inicio de Conecta](docs/home.png)

## Índice

1. [Funcionalidades](#funcionalidades)
2. [Probarla](#probarla)
3. [Cómo se usa](#1-cómo-se-usa)
4. [Cómo funciona por dentro](#2-cómo-funciona-por-dentro)
5. [Seguridad](#seguridad)
6. [Estructura del proyecto](#estructura-del-proyecto)
7. [Tests y CI](#tests-y-ci)
8. [Desplegar en un hosting](#desplegar-en-un-hosting)

## Funcionalidades

| | |
|---|---|
| **Cuentas** | Registro con validación, inicio de sesión con email o nombre de usuario, cambio de contraseña y bloqueo temporal tras 5 intentos fallidos. |
| **Perfiles** | Foto (recortada y optimizada al subirla), biografía, ubicación, web y contadores de publicaciones, seguidores y seguidos. Avatar con inicial y color propio si no hay foto. |
| **Publicaciones** | Texto de hasta 1.000 caracteres e imagen opcional, con vista previa antes de publicar. Las URLs, las **@menciones** y los **#hashtags** se convierten en enlaces. |
| **Interacción** | «Me gusta» y «seguir» al instante, sin recargar la página (y siguen funcionando si el navegador no tiene JavaScript). Comentarios que puede borrar su autor o el dueño de la publicación. |
| **Feed** | El **inicio** muestra tus publicaciones y las de la gente a la que sigues. **Explorar** muestra las de todo el mundo. Las dos páginas están paginadas. |
| **Descubrir** | Sugerencias de «a quién seguir» (primero, quienes siguen tus contactos), tendencias de la semana, páginas por hashtag y búsqueda de personas. |
| **Notificaciones** | Avisos de «me gusta», comentarios y nuevos seguidores, con contador de no leídas. Si alguien quita su «me gusta» o deja de seguirte, el aviso desaparece. |
| **Diseño** | Bootstrap 5 con un estilo propio, adaptado a móvil, y una página de error para cada caso (403, 404, 419, 500). |

| Perfil | Publicación con comentarios |
|---|---|
| ![Perfil](docs/profile.png) | ![Publicación](docs/post.png) |

| Notificaciones | Ajustes | Móvil |
|---|---|---|
| ![Notificaciones](docs/notifications.png) | ![Ajustes](docs/settings.png) | ![Versión móvil](docs/mobile.png) |

## Probarla

### Opción A: con PHP instalado (la más rápida)

Necesitas PHP 8.2 o superior con las extensiones `pdo_sqlite`, `gd`, `mbstring` y `fileinfo`, que vienen activadas casi siempre.

```bash
git clone https://github.com/Marrkitu2/Social-network-php.git
cd Social-network-php
php bin/console fresh     # crea la base de datos SQLite y carga datos de ejemplo
php bin/console serve     # http://localhost:8000
```

No hace falta Composer ni MySQL.

### Opción B: con Docker (Apache + MySQL, como en producción)

```bash
docker compose up --build
```

Después abre <http://localhost:8080>. La primera vez se crean las tablas en MySQL y se cargan los datos de ejemplo automáticamente.

### Usuario de ejemplo

Entra con el usuario **`demo`** y la contraseña **`Demo1234`**. Las demás cuentas de ejemplo (`lucia_codes`, `pablo_backend`, `sara_ux`…) usan la misma contraseña.

![Portada para visitantes](docs/landing.png)

---

## 1. Cómo se usa

- **Publicar**: escribe en el cuadro de arriba del inicio o de tu perfil. Con el icono de imagen añades una foto, que verás en una vista previa antes de publicar. Escribe `#tema` para etiquetar la publicación y `@usuario` para mencionar a alguien.
- **Seguir**: pulsa **Seguir** en las sugerencias, en un perfil o en los resultados de búsqueda. Al pasar el ratón por encima de **Siguiendo**, puedes dejar de seguir.
- **Me gusta y comentarios**: el corazón da o quita el «me gusta» al instante. Al pulsar el bocadillo, o la hora de la publicación, se abre su página con los comentarios.
- **Buscar**: la barra superior busca personas por nombre o usuario. Si empiezas por `#` (por ejemplo, `#php`), te lleva a las publicaciones de ese hashtag.
- **Notificaciones**: la campana muestra cuántos avisos tienes sin leer. Al abrirla, se marcan como leídos.
- **Ajustes**: desde el menú de tu foto puedes cambiar el nombre, el email, la biografía, la ubicación, la web, la foto de perfil y la contraseña.
- **Borrar**: en tus publicaciones, menú **···** → **Eliminar** (pide confirmación). Los comentarios se borran con la papelera.

---

## 2. Cómo funciona por dentro

### El ciclo de una petición

Todas las peticiones entran por un único fichero, `public/index.php` (el *front controller*). `public/` es la única carpeta accesible desde el navegador: el código, la configuración y la base de datos quedan fuera de su alcance.

```mermaid
flowchart LR
    B[Navegador] -->|HTTP| I["public/index.php<br/><small>front controller</small>"]
    I --> RQ["Request::fromGlobals()"]
    RQ --> APP["App::handle()"]
    APP --> RT["Router<br/><small>/u/{username} → ProfileController::show</small>"]
    RT --> CS["CSRF<br/><small>en todo POST</small>"]
    CS --> MW["Middleware<br/><small>auth · guest</small>"]
    MW --> C["Controlador"]
    C --> M["Repositorios<br/><small>SQL con PDO</small>"]
    M --> DB[(MySQL / SQLite)]
    C --> V["Vista PHP<br/><small>+ layout</small>"]
    V --> RS[Response]
    RS -->|"+ cabeceras de seguridad"| B
```

`App::handle()` recibe un objeto `Request` y devuelve un objeto `Response`, sin tocar nunca `$_GET`, `$_POST` ni `$_SESSION` directamente. Gracias a eso, **los tests ejecutan la aplicación entera sin servidor web**: construyen la petición, llaman a `handle()` y comprueban la respuesta.

### El MVC propio, pieza a pieza

| Pieza | Fichero | Qué hace |
|---|---|---|
| Autoloader | `src/bootstrap.php` | Carga las clases `App\...` desde `src/` (PSR-4) sin Composer |
| Router | `src/Core/Router.php` | Rutas con parámetros (`/posts/{id}`), y 404/405 automáticos |
| Request / Response | `src/Core/Request.php`, `Response.php` | Petición y respuesta HTTP como objetos, fáciles de crear en los tests |
| Kernel | `src/Core/App.php` | Crea los servicios, registra las rutas, aplica CSRF y middlewares, y convierte las excepciones en páginas de error |
| Base de datos | `src/Core/Database.php` | PDO con sentencias preparadas, transacciones y compatibilidad MySQL/SQLite |
| Vistas | `src/Core/View.php` + `src/Views/` | Plantillas en PHP puro con layout, *partials* y escapado con `e()` |
| Sesión | `src/Core/Session/` | Interfaz con dos implementaciones: `NativeSession` (real) y `ArraySession` (tests) |
| Seguridad | `Csrf.php`, `Auth.php`, `RateLimiter.php` | Tokens CSRF, usuario de la sesión y límite de intentos de login |
| Validación | `src/Core/Validator.php` | Reglas encadenadas: `->required('email')->email('email')` |
| Imágenes | `src/Core/ImageUploader.php` | Valida, recodifica, redimensiona y guarda las imágenes en WebP |
| Modelos | `src/Models/*Repository.php` | Todas las consultas SQL, agrupadas por entidad |
| Controladores | `src/Controllers/` | Reciben la petición, usan los repositorios y devuelven una vista, una redirección o JSON |

### Modelo de datos

```mermaid
erDiagram
    users ||--o{ posts : publica
    users ||--o{ comments : escribe
    users ||--o{ likes : da
    users ||--o{ follows : "sigue a"
    users ||--o{ notifications : recibe
    posts ||--o{ comments : tiene
    posts ||--o{ likes : recibe
    posts ||--o{ post_hashtags : etiquetada

    users {
        int id PK
        string username UK
        string email UK
        string password_hash
        string avatar_path
    }
    posts {
        int id PK
        int user_id FK
        text body
        string image_path
    }
    likes {
        int user_id PK
        int post_id PK
    }
    follows {
        int follower_id PK
        int followed_id PK
    }
    comments {
        int id PK
        int post_id FK
        int user_id FK
    }
    notifications {
        int id PK
        int user_id FK
        int actor_id FK
        string type
        datetime read_at
    }
    post_hashtags {
        int post_id PK
        string tag PK
    }
```

Algunas decisiones de diseño:

- **Claves primarias compuestas** en `likes (user_id, post_id)` y `follows (follower_id, followed_id)`: la propia base de datos impide los «me gusta» y seguimientos duplicados, aunque lleguen dos clics a la vez.
- **`ON DELETE CASCADE`**: si se borra una publicación, desaparecen con ella sus likes, comentarios, hashtags y notificaciones.
- **Tabla `post_hashtags`**: los hashtags se extraen al publicar. Buscar `#php` es una consulta exacta con índice (no un `LIKE '%#php%'`, que también encontraría `#phpunit`), y permite calcular las tendencias con un `GROUP BY`.
- **Feed sin el problema N+1**: una sola consulta trae las publicaciones con su autor, número de likes, número de comentarios y si te gustan, mediante subconsultas. No hace falta una consulta extra por publicación.
- **Un esquema por motor** (`database/schema.mysql.sql` y `schema.sqlite.sql`). Las fechas se generan en PHP (UTC), así el mismo SQL funciona en los dos.

### JavaScript: mejora progresiva

Cada acción es un formulario HTML normal y funciona sin JavaScript. `public/assets/app.js` intercepta los formularios de «me gusta» y «seguir», y los envía con `fetch()` y la cabecera `Accept: application/json`. El controlador ve esa cabecera y responde con JSON (`{"liked": true, "count": 5}`) en lugar de redirigir, así que el contador se actualiza sin recargar la página.

---

## Seguridad

| Amenaza | Defensa |
|---|---|
| **Inyección SQL** | Todas las consultas usan sentencias preparadas de PDO (`ATTR_EMULATE_PREPARES = false`), y los comodines de `LIKE` se escapan |
| **XSS** | Toda salida pasa por `e()` (`htmlspecialchars`), y una **Content-Security-Policy** solo permite scripts propios: aunque se colase HTML, no se ejecutaría |
| **CSRF** | Cada formulario y cada `fetch()` lleva un token secreto ligado a la sesión, que se compara con `hash_equals`. Además, la cookie es `SameSite=Lax` |
| **Robo de sesión** | Cookie `HttpOnly` (y `Secure` con HTTPS), `session.use_strict_mode` y un nuevo id de sesión al iniciar sesión y al cambiar la contraseña |
| **Contraseñas** | `password_hash()` con bcrypt, que se actualiza solo si PHP cambia de algoritmo. El login tarda lo mismo aunque el usuario no exista |
| **Fuerza bruta** | 5 intentos fallidos por IP y usuario cada 15 minutos. Se guarda un hash, no el dato en claro |
| **Subida de ficheros** | Se comprueba el tipo real (`finfo`) y la imagen se **recodifica con GD**: se descarta cualquier código escondido y los datos EXIF (como la ubicación GPS). Nombre aleatorio, formato WebP y `php_flag engine off` en la carpeta de subidas |
| **Redirecciones abiertas** | «Volver a la página anterior» solo acepta rutas de la propia web |
| **Clickjacking y otros** | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` y `Permissions-Policy` |
| **Permisos** | Solo puedes borrar tus publicaciones y tus comentarios, o los comentarios de tus propias publicaciones |

Cada una de estas defensas tiene su test en `tests/Feature/SecurityTest.php`.

## Estructura del proyecto

```
public/                  única carpeta accesible desde el navegador
├── index.php            front controller
├── assets/              app.css, app.js, favicon y Bootstrap (incluido en el proyecto, sin CDN)
└── uploads/             imágenes subidas (avatars/ y posts/)
src/
├── bootstrap.php        autoloader PSR-4 propio
├── Core/                el "framework": App, Router, Request, Response, View, Database, Csrf, Auth...
├── Controllers/         un controlador por área (Auth, Post, Like, Follow, Profile...)
├── Models/              repositorios con todo el SQL
└── Views/               plantillas: layout, partials/, feed/, profile/, posts/...
config/config.php        configuración desde variables de entorno o .env
database/                esquemas MySQL y SQLite, migrador y datos de ejemplo
bin/console              migrate · seed · fresh · serve
tests/Feature/           tests de integración (PHPUnit)
Dockerfile · docker-compose.yml · .github/workflows/ci.yml
```

## Tests y CI

```bash
composer install          # solo instala PHPUnit
vendor/bin/phpunit
```

Los **40 tests de integración** levantan la aplicación completa con una base de datos SQLite en memoria y simulan peticiones reales. Entre otras cosas, cubren:

- el registro (validaciones y duplicados), el login con email o usuario, el bloqueo por intentos y el cierre de sesión;
- publicar con y sin imagen, el redimensionado a WebP, los hashtags, la paginación y el borrado (que también elimina la imagen);
- seguir, el feed solo con la gente que sigues, los «me gusta» por JSON, los comentarios, las notificaciones y las sugerencias;
- la seguridad: CSRF, XSS, CSP, permisos, ficheros maliciosos y redirecciones abiertas;
- los ajustes: perfil, foto recortada en cuadrado y cambio de contraseña.

En cada `push`, **GitHub Actions** ejecuta los tests con **SQLite** y con **MySQL 8.4**, y además levanta la aplicación con **Docker Compose** (Apache + MySQL) e inicia sesión con el usuario de ejemplo para comprobar que todo funciona desplegado.

## Desplegar en un hosting

Funciona en cualquier hosting compartido con PHP 8.2+ y MySQL:

1. Sube el proyecto y haz que el dominio apunte a la carpeta **`public/`**. El `.htaccess` incluido ya redirige todo a `index.php`.
2. Crea una base de datos MySQL y un fichero `.env` (copia `.env.example`) con `DB_DRIVER=mysql`, los datos de conexión, `APP_DEBUG=false` y tu `APP_URL`.
3. Ejecuta `php bin/console migrate` para crear las tablas, o importa `database/schema.mysql.sql` desde phpMyAdmin.
4. Da permisos de escritura a `public/uploads/`.

Con Docker basta con `docker compose up -d --build`. Las fotos y la base de datos se guardan en volúmenes persistentes.

## Tecnologías

- **PHP 8.3** (propiedades `readonly`, `match`, *first-class callables*, tipos estrictos), sin frameworks
- **MySQL 8 / SQLite** con **PDO**
- **Bootstrap 5.3** y **Bootstrap Icons**, con CSS propio
- **JavaScript** sin librerías (`fetch`, mejora progresiva)
- **GD** para procesar imágenes
- **PHPUnit 11**, **Docker** y **GitHub Actions**

## Licencia

MIT © Marcos López Medina. Bootstrap y Bootstrap Icons se distribuyen con su propia licencia MIT, incluida en `public/assets/vendor/`.
