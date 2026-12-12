<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Motor de plantillas mínimo con PHP puro. Las vistas están en src/Views y
 * se pintan dentro de un layout. Todo el texto variable se escapa con e().
 */
final class View
{
    /** @var array<string, mixed> datos disponibles en todas las vistas */
    private array $shared = [];

    public function __construct(private readonly string $path)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $content = $this->renderFile($template, $data);
        if ($layout === null) {
            return $content;
        }
        return $this->renderFile($layout, ['content' => $content] + $data);
    }

    /** Pinta un fragmento (por ejemplo, una publicación) dentro de otra vista. */
    public function partial(string $template, array $data = []): string
    {
        return $this->renderFile('partials/' . $template, $data);
    }

    /** @param array<string, mixed> $data */
    private function renderFile(string $template, array $data): string
    {
        $file = $this->path . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Vista no encontrada: $template");
        }
        $data = $data + $this->shared + ['view' => $this];

        ob_start();
        try {
            (static function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })($file, $data);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
