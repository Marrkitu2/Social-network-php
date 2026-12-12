<?php

declare(strict_types=1);

/*
 * Funciones de ayuda para las vistas.
 */

/** Escapa texto para HTML. Se usa en TODA salida con datos del usuario (anti-XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** "hace 5 min", "hace 2 h", "3 dic"... */
function time_ago(string $datetime): string
{
    $time = strtotime($datetime . ' UTC');
    $diff = time() - $time;
    return match (true) {
        $diff < 60 => 'ahora',
        $diff < 3600 => 'hace ' . intdiv($diff, 60) . ' min',
        $diff < 86400 => 'hace ' . intdiv($diff, 3600) . ' h',
        $diff < 7 * 86400 => 'hace ' . intdiv($diff, 86400) . ' d',
        default => format_date($datetime),
    };
}

function format_date(string $datetime, bool $withYear = false): string
{
    $months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sept', 'oct', 'nov', 'dic'];
    $time = strtotime($datetime . ' UTC');
    $text = date('j', $time) . ' ' . $months[(int) date('n', $time) - 1];
    if ($withYear || date('Y', $time) !== date('Y')) {
        $text .= ' ' . date('Y', $time);
    }
    return $text;
}

function plural(int $count, string $singular, string $plural): string
{
    return number_format($count, 0, ',', '.') . ' ' . ($count === 1 ? $singular : $plural);
}

/**
 * Texto de una publicación o comentario: primero se escapa todo y después se
 * convierten en enlaces las URLs, las @menciones y los #hashtags.
 */
function render_text(string $text): string
{
    $html = e($text);

    $html = preg_replace_callback(
        '~\bhttps?://[^\s<]+[^\s<.,;:!?)\]"\']~iu',
        static fn (array $m): string => '<a href="' . $m[0] . '" target="_blank" rel="noopener noreferrer nofollow">'
            . (mb_strlen($m[0]) > 45 ? mb_substr($m[0], 0, 42) . '…' : $m[0]) . '</a>',
        $html,
    );
    $html = preg_replace(
        '~(?<![\w/@&])@([a-zA-Z0-9_]{3,20})\b~u',
        '<a href="/u/$1" class="mention">@$1</a>',
        $html,
    );
    $html = preg_replace_callback(
        '~(?<![\w/&#])#([\p{L}\p{N}_]{2,40})~u',
        static fn (array $m): string => '<a href="/tags/' . rawurlencode(mb_strtolower($m[1])) . '" class="hashtag">#' . $m[1] . '</a>',
        $html,
    );

    return nl2br((string) $html, false);
}

/** Avatar del usuario o, si no tiene, un círculo con su inicial y un color estable. */
function avatar(array $user, int $size = 40): string
{
    $name = e($user['name'] ?? $user['username'] ?? '?');
    if (!empty($user['avatar_path'])) {
        return sprintf(
            '<img src="%s" alt="%s" class="avatar" width="%d" height="%d" loading="lazy">',
            e($user['avatar_path']),
            $name,
            $size,
            $size,
        );
    }
    $hue = crc32((string) ($user['username'] ?? '')) % 360;
    $initial = e(mb_strtoupper(mb_substr((string) ($user['name'] ?? '?'), 0, 1)));
    return sprintf(
        '<span class="avatar avatar--initial" style="--size:%dpx;--hue:%d" role="img" aria-label="%s">%s</span>',
        $size,
        $hue,
        $name,
        $initial,
    );
}

/** Campo oculto con el token CSRF para los formularios. */
function csrf_field(string $token): string
{
    return '<input type="hidden" name="_csrf" value="' . e($token) . '">';
}
