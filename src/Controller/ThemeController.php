<?php

declare(strict_types=1);

namespace Only\Controller;

final class ThemeController
{
    public function switch(): void
    {
        CookieSwitch::run('theme', ['dark', 'light'], 31536000);
    }
}
