<?php

declare(strict_types=1);

namespace Only\Controller;

final class LangController
{
    public function switch(): void
    {
        CookieSwitch::run('lang', ['ru', 'en'], 2592000);
    }
}
