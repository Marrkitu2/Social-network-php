<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Subida segura de imágenes:
 *  1. Comprueba el tamaño y el tipo REAL del fichero (por su contenido, no por la extensión).
 *  2. Abre la imagen con GD y la vuelve a codificar desde cero. Así se descarta
 *     cualquier contenido escondido (código PHP, scripts) y los datos EXIF
 *     (por ejemplo, la ubicación GPS de una foto del móvil).
 *  3. La guarda con un nombre aleatorio, en formato WebP y redimensionada.
 */
final class ImageUploader
{
    private const ALLOWED = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public function __construct(
        private readonly string $basePath,
        private readonly string $baseUrl,
        private readonly int $maxBytes,
    ) {
    }

    /**
     * @param array<string, mixed> $file  entrada de $_FILES
     * @param 'posts'|'avatars' $folder
     * @return string  ruta pública de la imagen guardada
     * @throws ValidationException
     */
    public function store(array $file, string $folder): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new ValidationException('La imagen es demasiado grande (máximo 5 MB).');
        }
        if ($error !== UPLOAD_ERR_OK || !is_file($file['tmp_name'] ?? '')) {
            throw new ValidationException('No se pudo subir la imagen. Inténtalo de nuevo.');
        }
        if (filesize($file['tmp_name']) > $this->maxBytes) {
            throw new ValidationException('La imagen es demasiado grande (máximo 5 MB).');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED, true) || @getimagesize($file['tmp_name']) === false) {
            throw new ValidationException('Solo se admiten imágenes JPG, PNG, GIF o WEBP.');
        }

        $image = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
        if ($image === false) {
            throw new ValidationException('La imagen está dañada o no se puede leer.');
        }

        $image = $folder === 'avatars' ? $this->squareCrop($image, 400) : $this->fit($image, 1600);

        $name = bin2hex(random_bytes(16)) . '.webp';
        $dir = $this->basePath . '/' . $folder;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        imagewebp($image, "$dir/$name", 82);
        imagedestroy($image);

        return "{$this->baseUrl}/$folder/$name";
    }

    /** Borra una imagen subida antes (al sustituir el avatar o borrar una publicación). */
    public function delete(?string $publicPath): void
    {
        if ($publicPath === null || !preg_match('#^' . preg_quote($this->baseUrl, '#') . '/(posts|avatars)/[a-f0-9]{32}\.webp$#', $publicPath)) {
            return; // nunca borramos nada fuera de la carpeta de subidas
        }
        $file = $this->basePath . substr($publicPath, strlen($this->baseUrl));
        if (is_file($file)) {
            unlink($file);
        }
    }

    private function fit(\GdImage $image, int $max): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $max / max($w, $h));
        return $this->resample($image, 0, 0, $w, $h, (int) round($w * $scale), (int) round($h * $scale));
    }

    private function squareCrop(\GdImage $image, int $size): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $side = min($w, $h);
        return $this->resample($image, intdiv($w - $side, 2), intdiv($h - $side, 2), $side, $side, $size, $size);
    }

    private function resample(\GdImage $src, int $x, int $y, int $w, int $h, int $toW, int $toH): \GdImage
    {
        $dst = imagecreatetruecolor(max(1, $toW), max(1, $toH));
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $x, $y, $toW, $toH, $w, $h);
        imagedestroy($src);
        return $dst;
    }
}
