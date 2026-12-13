<?php

declare(strict_types=1);

$withCaptcha = true;
$fieldErrors = $errors['identifier'] ?? [];
$passwordFieldErrors = $errors['password'] ?? [];
?>
<section class="form-page">
    <h1 class="form-page__title"><?= e(t('login.title')) ?></h1>
        <p class="form-page__subtitle"><?= e(t('login.subtitle')) ?></p>

        <?php if (isset($globalErrors['rate_limited'])): ?>
            <div class="alert alert--error" role="alert"
                 data-countdown="<?= (int) ($retryAfter ?? 0) ?>"
                 data-countdown-template="<?= e(t('error.rate_limited', ['seconds' => '%d'])) ?>">
                <?= e($globalErrors['rate_limited']) ?>
            </div>
        <?php endif; ?>
        <?php if (isset($globalErrors['credentials'])): ?>
            <div class="alert alert--error" role="alert"><?= e($globalErrors['credentials']) ?></div>
        <?php endif; ?>
        <?php if (isset($globalErrors['captcha'])): ?>
            <div class="alert alert--error" role="alert"><?= e($globalErrors['captcha']) ?></div>
        <?php endif; ?>

        <form method="post" action="/login" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label class="field__label" for="identifier"><?= e(t('login.identifier_label')) ?></label>
                <input class="field__input<?= $fieldErrors !== [] ? ' field__input--invalid' : '' ?>"
                       id="identifier"
                       name="identifier"
                       type="text"
                       value="<?= e($identifier) ?>"
                       placeholder="<?= e(t('ph.identifier')) ?>">
                <p class="field__hint"><?= e(t('login.identifier_hint')) ?></p>
                <?php foreach ($fieldErrors as $message): ?>
                    <p class="field__error"><?= e($message) ?></p>
                <?php endforeach; ?>
            </div>
            <div class="field">
                <label class="field__label" for="password"><?= e(t('field.password')) ?></label>
                <input class="field__input<?= $passwordFieldErrors !== [] ? ' field__input--invalid' : '' ?>"
                       id="password"
                       name="password"
                       type="password"
                       autocomplete="current-password"
                       placeholder="<?= e(t('ph.password')) ?>">
                <?php foreach ($passwordFieldErrors as $message): ?>
                    <p class="field__error"><?= e($message) ?></p>
                <?php endforeach; ?>
            </div>

            <?php if (\Only\Captcha\SmartCaptcha::enabled()): ?>
                <div class="field">
                    <span class="field__label"><?= e(t('captcha.hint')) ?></span>
                    <div id="captcha-container" class="captcha" data-sitekey="<?= e(\Only\Captcha\SmartCaptcha::siteKey()) ?>"></div>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn--primary btn--block"><?= e(t('login.submit')) ?></button>
        </form>

        <p class="form-page__alt">
            <?= e(t('login.no_account')) ?>
            <a href="/registration"><?= e(t('login.register_link')) ?></a>
        </p>
</section>
