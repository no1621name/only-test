<?php

declare(strict_types=1);

namespace Only\Controller;

use Only\View;

final class HomeController
{
    public function index(): void
    {
        View::render('home', [], 'home.title');
    }
}
