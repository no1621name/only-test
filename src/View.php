<?php

declare(strict_types=1);

namespace Only;

final class View
{
    public static function render(string $template, array $params = [], string $titleKey = ''): void
    {
        $root = dirname(__DIR__);

        extract($params, EXTR_SKIP);

        ob_start();
        require $root . '/templates/' . $template . '.php';
        $content = (string) ob_get_clean();

        $pageTitle = $titleKey !== '' ? t($titleKey) : t('app.title');

        require $root . '/templates/layout.php';
    }
}
