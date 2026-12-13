<?php

declare(strict_types=1);

$withCaptcha = true;

$field = static function (string $name, string $labelKey, string $placeholderKey, string $type = 'text', ?string $autocomplete = null) use ($values, $errors): string {
    $fieldErrors = $errors[$name] ?? [];
    $autocompleteAttr = $autocomplete !== null ? ' autocomplete="' . e($autocomplete) . '"' : '';
    $extraAttrs = $type === 'tel' ? ' inputmode="tel"' : '';

    ob_start();
    ?>
    <div class="field">
        <label class="field__label" for="<?= e($name) ?>"><?= e(t($labelKey)) ?></label>
        <input class="field__input<?= $fieldErrors !== [] ? ' field__input--invalid' : '' ?>"
               id="<?= e($name) ?>"
               name="<?= e($name) ?>"
               type="<?= e($type) ?>"
               value="<?= e($values[$name]) ?>"
               placeholder="<?= e(t($placeholderKey)) ?>"<?= $extraAttrs ?><?= $autocompleteAttr ?>>
        <?php foreach ($fieldErrors as $message): ?>
            <p class="field__error"><?= e($message) ?></p>
        <?php endforeach; ?>
    </div>
    <?php
    return (string) ob_get_clean();
};
?>
<section class="form-page">
    <h1 class="form-page__title"><?= e(t('register.title')) ?></h1>
        <p class="form-page__subtitle"><?= e(t('register.subtitle')) ?></p>

        <?php if (isset($globalErrors['rate_limited'])): ?>
            <div class="alert alert--error" role="alert"
                 data-countdown="<?= (int) ($retryAfter ?? 0) ?>"
                 data-countdown-template="<?= e(t('error.rate_limited', ['seconds' => '%d'])) ?>">
                <?= e($globalErrors['rate_limited']) ?>
            </div>
        <?php endif; ?>
        <?php if (isset($globalErrors['captcha'])): ?>
            <div class="alert alert--error" role="alert"><?= e($globalErrors['captcha']) ?></div>
        <?php endif; ?>

        <form method="post" action="/registration" novalidate
              data-strength-weak="<?= e(t('strength.weak')) ?>"
              data-strength-medium="<?= e(t('strength.medium')) ?>"
              data-strength-strong="<?= e(t('strength.strong')) ?>">
            <?= csrf_field() ?>
            <?= $field('name', 'field.name', 'ph.name') ?>
            <?= $field('phone', 'field.phone', 'ph.phone', 'tel') ?>
            <?= $field('email', 'field.email', 'ph.email', 'email', 'email') ?>
            <?= $field('password', 'field.password', 'ph.password', 'password', 'new-password') ?>
            <?= $field('password_repeat', 'field.password_repeat', 'ph.password', 'password', 'new-password') ?>

            <?php if (\Only\Captcha\SmartCaptcha::enabled()): ?>
                <div class="field">
                    <span class="field__label"><?= e(t('captcha.hint')) ?></span>
                    <div id="captcha-container" class="captcha" data-sitekey="<?= e(\Only\Captcha\SmartCaptcha::siteKey()) ?>"></div>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn--primary btn--block"><?= e(t('register.submit')) ?></button>
        </form>

        <p class="form-page__alt">
            <?= e(t('register.have_account')) ?>
            <a href="/login"><?= e(t('register.login_link')) ?></a>
        </p>
</section>
