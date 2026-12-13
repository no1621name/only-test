<?php

declare(strict_types=1);

?>
<section class="form-page">
    <p class="profile__greeting"><?= e(t('profile.greeting', ['name' => $values['name']])) ?></p>

    <?php if (isset($globalErrors['rate_limited'])): ?>
        <div class="alert alert--error" role="alert"
             data-countdown="<?= (int) ($retryAfter ?? 0) ?>"
             data-countdown-template="<?= e(t('error.rate_limited', ['seconds' => '%d'])) ?>">
            <?= e($globalErrors['rate_limited']) ?>
        </div>
    <?php endif; ?>
    <?php foreach ($globalErrors as $field => $message): ?>
        <?php if ($field === 'rate_limited') {
            continue;
        } ?>
        <div class="alert alert--error" role="alert"><?= e($message) ?></div>
    <?php endforeach; ?>

    <h1 class="form-page__title"><?= e(t('profile.title')) ?></h1>

        <h2 class="form-page__section"><?= e(t('profile.section_personal')) ?></h2>
        <form method="post" action="/profile" novalidate>
            <?= csrf_field() ?>
            <?php
            $field = static function (string $name, string $labelKey, string $placeholderKey, string $type, ?string $autocomplete) use ($values, $errors): string {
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

            echo $field('name', 'field.name', 'ph.name', 'text', 'name');
            echo $field('phone', 'field.phone', 'ph.phone', 'tel', null);
            echo $field('email', 'field.email', 'ph.email', 'email', 'email');
            ?>
            <button type="submit" class="btn btn--primary btn--block"><?= e(t('profile.save')) ?></button>
        </form>

        <h2 class="form-page__section"><?= e(t('profile.section_password')) ?></h2>
        <form method="post" action="/profile/password" novalidate
              data-strength-weak="<?= e(t('strength.weak')) ?>"
              data-strength-medium="<?= e(t('strength.medium')) ?>"
              data-strength-strong="<?= e(t('strength.strong')) ?>">
            <?= csrf_field() ?>
            <?php
            $passwordField = static function (string $name, string $labelKey, ?string $autocomplete) use ($passwordErrors): string {
                $fieldErrors = $passwordErrors[$name] ?? [];

                ob_start();
                ?>
                <div class="field">
                    <label class="field__label" for="<?= e($name) ?>"><?= e(t($labelKey)) ?></label>
                    <input class="field__input<?= $fieldErrors !== [] ? ' field__input--invalid' : '' ?>"
                           id="<?= e($name) ?>"
                           name="<?= e($name) ?>"
                           type="password"
                           autocomplete="<?= e($autocomplete) ?>">
                    <?php foreach ($fieldErrors as $message): ?>
                        <p class="field__error"><?= e($message) ?></p>
                    <?php endforeach; ?>
                </div>
                <?php
                return (string) ob_get_clean();
            };

            echo $passwordField('old_password', 'field.old_password', 'current-password');
            echo $passwordField('new_password', 'field.new_password', 'new-password');
            echo $passwordField('new_password_repeat', 'field.new_password_repeat', 'new-password');
            ?>
            <button type="submit" class="btn btn--primary btn--block"><?= e(t('profile.change')) ?></button>
        </form>

        <div class="profile__actions">
            <a class="btn btn--ghost" href="/"><?= e(t('profile.back')) ?></a>
            <form method="post" action="/logout">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger"><?= e(t('profile.logout')) ?></button>
            </form>
        </div>
</section>
