<?php

declare(strict_types=1);

use Only\Csrf;
use Only\I18n\I18n;

function t(string $key, array $params = []): string
{
    return I18n::translate($key, $params);
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Csrf::token()) . '">';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function theme(): string
{
    $theme = \Only\Request::cookie('theme');

    return $theme === 'dark' ? 'dark' : 'light';
}

function is_safe_back_path(string $path): bool
{
    return str_starts_with($path, '/')
        && !str_starts_with($path, '//')
        && preg_match('/[\x00-\x1f\x7f\\\\]/', $path) !== 1;
}

function asset_version(string $relativePath): string
{
    $fullPath = dirname(__DIR__) . '/public/' . $relativePath;
    $mtime = is_file($fullPath) ? (int) filemtime($fullPath) : 0;

    return $mtime > 0 ? '?v=' . $mtime : '';
}
