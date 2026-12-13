<?php

declare(strict_types=1);

namespace Only\Controller;

use Only\Csrf;
use Only\Flash;
use Only\Request;
use Only\Service\AuthGuard;
use Only\Service\AuthService;
use Only\Validation\Validator;
use Only\View;

final class RegisterController
{
    public function show(): void
    {
        if (AuthGuard::user() !== null) {
            redirect('/profile');
        }

        View::render('register', self::formParams('', '', '', [], [], null), 'register.title');
    }

    public function register(): void
    {
        if (!Csrf::validate(Request::post('csrf_token'))) {
            Flash::addError(t('error.csrf'));
            redirect('/registration');
        }

        $ip = client_ip();
        $name = Request::postString('name');
        $phoneRaw = Request::postString('phone');
        $email = Request::postString('email');
        $password = Request::postString('password');
        $passwordRepeat = Request::postString('password_repeat');
        $captchaToken = Request::postString('smart-token');

        $outcome = (new AuthService())->register(
            $ip,
            $name,
            $phoneRaw,
            $email,
            $password,
            $passwordRepeat,
            $captchaToken,
        );

        if ($outcome->userId !== null) {
            Flash::addSuccess(t('flash.registered'));
            redirect('/profile');
        }

        $fieldErrors = $outcome->errors instanceof Validator ? $outcome->errors->messageMap() : [];

        View::render(
            'register',
            self::formParams($name, $phoneRaw, $email, $fieldErrors, $outcome->globalErrors, $outcome->retryAfter),
            'register.title',
        );
    }

    private static function formParams(
        string $name,
        string $phone,
        string $email,
        array $errors,
        array $globalErrors,
        ?int $retryAfter,
    ): array {
        $values = ['name' => $name, 'phone' => $phone, 'email' => $email];
        $values += array_fill_keys(['password', 'password_repeat'], '');

        return [
            'values' => $values,
            'errors' => $errors,
            'globalErrors' => $globalErrors,
            'retryAfter' => $retryAfter,
        ];
    }
}
