<?php
namespace App\Core;

final class View
{
    public static function capture(string $view, array $data = []): string
    {
        $file = APP_PATH . '/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $view");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string)ob_get_clean();
    }

    public static function render(string $view, array $data = [], ?string $layout = 'layouts/shop'): string
    {
        $content = self::capture($view, $data);
        if ($layout === null) {
            return $content;
        }
        return self::capture($layout, $data + ['content' => $content]);
    }

    public static function partial(string $view, array $data = []): void
    {
        echo self::capture($view, $data);
    }

    public static function send(string $view, array $data = [], ?string $layout = 'layouts/shop'): void
    {
        header('Content-Type: text/html; charset=utf-8');
        echo self::render($view, $data, $layout);
    }
}
