<?php

declare(strict_types=1);

namespace Only;

use Only\Controller\HomeController;
use Only\Controller\LangController;
use Only\Controller\LoginController;
use Only\Controller\LogoutController;
use Only\Controller\ProfileController;
use Only\Controller\RegisterController;
use Only\Controller\ThemeController;
use Only\I18n\I18n;
use Only\Request;

final class Bootstrap
{
    public static function run(): void
    {
        self::startSession();
        self::sendSecurityHeaders();
        I18n::init();

        $router = new Router();

        $router->get('/', [HomeController::class, 'index']);
        $router->get('/registration', [RegisterController::class, 'show']);
        $router->post('/registration', [RegisterController::class, 'register']);
        $router->get('/login', [LoginController::class, 'show']);
        $router->post('/login', [LoginController::class, 'login']);
        $router->get('/profile', [ProfileController::class, 'show']);
        $router->post('/profile', [ProfileController::class, 'update']);
        $router->post('/profile/password', [ProfileController::class, 'updatePassword']);
        $router->post('/logout', [LogoutController::class, 'logout']);
        $router->get('/lang', [LangController::class, 'switch']);
        $router->get('/theme', [ThemeController::class, 'switch']);

        $router->dispatch(self::method(), self::path());
    }

    private static function startSession(): void
    {
        $secure = Config::secureCookies();

        session_set_cookie_params([
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    private static function sendSecurityHeaders(): void
    {
        header('Cache-Control: no-store, private');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
            . "style-src 'self' 'unsafe-inline'; script-src 'self' https://smartcaptcha.yandexcloud.net; "
            . "frame-src https://smartcaptcha.yandexcloud.net; "
            . "connect-src 'self' https://smartcaptcha.yandexcloud.net; "
            . "base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }

    private static function method(): string
    {
        return Request::server('REQUEST_METHOD') ?? 'GET';
    }

    private static function path(): string
    {
        $raw = Request::server('REQUEST_URI') ?? '/';
        $path = parse_url($raw, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }
}
