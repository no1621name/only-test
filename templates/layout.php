<?php

declare(strict_types=1);

use Only\Service\AuthGuard;
use Only\Captcha\SmartCaptcha;
use Only\Flash;

$user = AuthGuard::user();
$withCaptcha = $withCaptcha ?? false;
$flashError = Flash::pullError();
$flashSuccess = Flash::pullSuccess();
$currentPath = $_SERVER['REQUEST_URI'] ?? '/';
$currentTheme = theme();
$nextTheme = $currentTheme === 'dark' ? 'light' : 'dark';
$themeLabel = $nextTheme === 'dark' ? t('theme.toggle_dark') : t('theme.toggle_light');
$themeIcon = $nextTheme === 'dark'
    ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>'
    : '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M17.66 6.34l1.41-1.41"/></svg>';
?>
<!DOCTYPE html>
<html lang="<?= e(\Only\I18n\I18n::locale()) ?>" data-theme="<?= e($currentTheme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/ui-kit.css<?= e(asset_version('assets/css/ui-kit.css')) ?>">
    <?php if ($withCaptcha && SmartCaptcha::enabled()): ?>
        <script src="https://smartcaptcha.yandexcloud.net/captcha.js" defer></script>
    <?php endif; ?>
    <script src="/assets/js/app.js<?= e(asset_version('assets/js/app.js')) ?>" defer></script>
</head>
<body>
<div class="page">
    <header class="header">
        <div class="container header__inner">
            <a class="logo" href="/"><?= e(t('app.title')) ?></a>
            <nav class="header__nav">
                <?php if ($user === null): ?>
                    <a class="nav-link" href="/registration"><?= e(t('nav.register')) ?></a>
                    <a class="nav-link" href="/login"><?= e(t('nav.login')) ?></a>
                <?php else: ?>
                    <a class="nav-link" href="/profile"><?= e(t('nav.profile')) ?></a>
                    <form method="post" action="/logout">
                        <?= csrf_field() ?>
                        <button type="submit" class="nav-link"><?= e(t('nav.logout')) ?></button>
                    </form>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="main container">
        <?php if ($flashError !== null): ?>
            <div class="alert alert--error" role="alert"><?= e($flashError) ?></div>
        <?php endif; ?>
        <?php if ($flashSuccess !== null): ?>
            <div class="alert alert--success" role="status"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>

    <footer class="footer">
        <div class="container footer__inner">
            <div class="footer__lang">
                <a href="/lang?to=ru&amp;back=<?= e(rawurlencode($currentPath)) ?>"<?= \Only\I18n\I18n::locale() === 'ru' ? ' aria-current="true"' : '' ?>>RU</a>
                <a href="/lang?to=en&amp;back=<?= e(rawurlencode($currentPath)) ?>"<?= \Only\I18n\I18n::locale() === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
                <a href="/theme?to=<?= e($nextTheme) ?>&amp;back=<?= e(rawurlencode($currentPath)) ?>"
                   class="theme-toggle"
                   aria-label="<?= e($themeLabel) ?>"
                   title="<?= e($themeLabel) ?>"><?= $themeIcon ?></a>
            </div>
            <div class="footer__contacts">
                <span class="footer__label"><?= e(t('footer.contacts')) ?>:</span>
                <?= e(t('footer.contact_value')) ?>
            </div>
        </div>
    </footer>
</div>
</body>
</html>
