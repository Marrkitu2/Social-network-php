-- Esquema de la base de datos para MySQL 8 / MariaDB 10.6+
-- Se aplica con: php bin/console migrate

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(20)  NOT NULL,
    name          VARCHAR(60)  NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    bio           VARCHAR(300) NULL,
    location      VARCHAR(60)  NULL,
    website       VARCHAR(255) NULL,
    avatar_path   VARCHAR(255) NULL,
    created_at    DATETIME     NOT NULL,
    updated_at    DATETIME     NOT NULL,
    UNIQUE KEY users_username_unique (username),
    UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    body       TEXT         NOT NULL,
    image_path VARCHAR(255) NULL,
    created_at DATETIME     NOT NULL,
    KEY posts_user_created_index (user_id, created_at),
    CONSTRAINT posts_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    body       VARCHAR(500) NOT NULL,
    created_at DATETIME     NOT NULL,
    KEY comments_post_index (post_id, created_at),
    CONSTRAINT comments_post_fk FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE,
    CONSTRAINT comments_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Clave primaria compuesta: un usuario solo puede dar un "me gusta" por publicación.
CREATE TABLE IF NOT EXISTS likes (
    user_id    INT UNSIGNED NOT NULL,
    post_id    INT UNSIGNED NOT NULL,
    created_at DATETIME     NOT NULL,
    PRIMARY KEY (user_id, post_id),
    KEY likes_post_index (post_id),
    CONSTRAINT likes_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT likes_post_fk FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS follows (
    follower_id INT UNSIGNED NOT NULL,
    followed_id INT UNSIGNED NOT NULL,
    created_at  DATETIME     NOT NULL,
    PRIMARY KEY (follower_id, followed_id),
    KEY follows_followed_index (followed_id),
    -- "No seguirse a uno mismo" se comprueba en la aplicación: MySQL no permite un CHECK
    -- sobre columnas que usan una clave foránea con ON DELETE CASCADE.
    CONSTRAINT follows_follower_fk FOREIGN KEY (follower_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT follows_followed_fk FOREIGN KEY (followed_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,             -- quien recibe la notificación
    actor_id   INT UNSIGNED NOT NULL,             -- quien la provoca
    type       VARCHAR(10)  NOT NULL,             -- like | comment | follow
    post_id    INT UNSIGNED NULL,
    read_at    DATETIME     NULL,
    created_at DATETIME     NOT NULL,
    KEY notifications_user_index (user_id, read_at, created_at),
    CONSTRAINT notifications_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT notifications_actor_fk FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT notifications_post_fk FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    key_hash     CHAR(64) NOT NULL,
    attempted_at DATETIME NOT NULL,
    KEY login_attempts_key_index (key_hash, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hashtags de cada publicación, extraídos al publicar: búsquedas exactas por #tag y tendencias.
CREATE TABLE IF NOT EXISTS post_hashtags (
    post_id INT UNSIGNED NOT NULL,
    tag     VARCHAR(40)  NOT NULL,
    PRIMARY KEY (post_id, tag),
    KEY post_hashtags_tag_index (tag),
    CONSTRAINT post_hashtags_post_fk FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
