<?php

declare(strict_types=1);

namespace Only\Controller;

use Only\Csrf;
use Only\Flash;
use Only\Request;
use Only\Service\AuthService;

final class LogoutController
{
    public function logout(): void
    {
        if (Csrf::validate(Request::post('csrf_token'))) {
            (new AuthService())->logout();
            Flash::addSuccess(t('flash.logged_out'));
        } else {
            Flash::addError(t('error.csrf'));
        }

        redirect('/');
    }
}
