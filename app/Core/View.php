<?php
namespace App\Core;

/**
 * Renders a template from app/Views inside the layout.
 */
class View
{
    private string $layout = 'layout/main';

    public function render(string $template, array $data = []): void
    {
        $content = $this->capture($template, $data);
        if ($this->layout === '') {
            echo $content;
            return;
        }
        echo $this->capture($this->layout, array_merge($data, ['content' => $content, 'template' => $template]));
    }

    /** Render a template to a string (used for partials, PDFs and emails). */
    public function capture(string $template, array $data = []): string
    {
        $file = dirname(__DIR__) . '/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return ob_get_clean();
    }

    public function setLayout(string $layout): void
    {
        $this->layout = $layout;
    }

    public static function escape(?string $text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
