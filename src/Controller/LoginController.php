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

final class LoginController
{
    public function show(): void
    {
        if (AuthGuard::user() !== null) {
            redirect('/profile');
        }

        View::render('login', self::formParams('', [], [], null), 'login.title');
    }

    public function login(): void
    {
        if (!Csrf::validate(Request::post('csrf_token'))) {
            Flash::addError(t('error.csrf'));
            redirect('/login');
        }

        $identifier = Request::postString('identifier');
        $password = Request::postString('password');
        $captchaToken = Request::postString('smart-token');

        $outcome = (new AuthService())->login(
            client_ip(),
            $identifier,
            $password,
            $captchaToken,
        );

        if ($outcome->userId !== null) {
            Flash::addSuccess(t('flash.logged_in'));
            redirect('/profile');
        }

        $fieldErrors = $outcome->errors instanceof Validator ? $outcome->errors->messageMap() : [];

        View::render(
            'login',
            self::formParams($identifier, $fieldErrors, $outcome->globalErrors, $outcome->retryAfter),
            'login.title',
        );
    }

    private static function formParams(
        string $identifier,
        array $errors,
        array $globalErrors,
        ?int $retryAfter,
    ): array {
        return [
            'identifier' => $identifier,
            'errors' => $errors,
            'globalErrors' => $globalErrors,
            'retryAfter' => $retryAfter,
        ];
    }
}
