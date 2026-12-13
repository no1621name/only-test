<?php

declare(strict_types=1);

namespace Only\Controller;

use Only\Csrf;
use Only\Flash;
use Only\Request;
use Only\Service\AuthGuard;
use Only\Service\AuthService;
use Only\Service\ProfileService;
use Only\Validation\Validator;
use Only\View;

final class ProfileController
{
    public function show(): void
    {
        $user = AuthGuard::requireUser();

        View::render('profile', self::params(
            $user->name,
            $user->phone,
            $user->email,
            [],
            [],
            [],
            null,
        ), 'profile.title');
    }

    public function update(): void
    {
        $user = AuthGuard::requireUser();

        if (!Csrf::validate(Request::post('csrf_token'))) {
            Flash::addError(t('error.csrf'));
            redirect('/profile');
        }

        $name = Request::postString('name');
        $phoneRaw = Request::postString('phone');
        $email = Request::postString('email');

        $errors = (new ProfileService())->updateProfile($user, $name, $phoneRaw, $email);

        if ($errors !== null) {
            View::render('profile', self::params(
                $name,
                $phoneRaw,
                $email,
                $errors->messageMap(),
                [],
                [],
                null,
            ), 'profile.title');

            return;
        }

        Flash::addSuccess(t('flash.profile_saved'));
        redirect('/profile');
    }

    public function updatePassword(): void
    {
        $user = AuthGuard::requireUser();

        if (!Csrf::validate(Request::post('csrf_token'))) {
            Flash::addError(t('error.csrf'));
            redirect('/profile');
        }

        $outcome = (new AuthService())->changePassword(
            $user,
            client_ip(),
            Request::postString('old_password'),
            Request::postString('new_password'),
            Request::postString('new_password_repeat'),
        );

        if ($outcome->userId !== null) {
            Flash::addSuccess(t('flash.password_saved'));
            redirect('/profile');
        }

        $passwordErrors = $outcome->errors instanceof Validator ? $outcome->errors->messageMap() : [];

        View::render('profile', self::params(
            $user->name,
            $user->phone,
            $user->email,
            [],
            $passwordErrors,
            $outcome->globalErrors,
            $outcome->retryAfter,
        ), 'profile.title');
    }

    private static function params(
        string $name,
        string $phone,
        string $email,
        array $errors,
        array $passwordErrors,
        array $globalErrors,
        ?int $retryAfter,
    ): array {
        return [
            'values' => ['name' => $name, 'phone' => $phone, 'email' => $email],
            'errors' => $errors,
            'passwordErrors' => $passwordErrors,
            'globalErrors' => $globalErrors,
            'retryAfter' => $retryAfter,
        ];
    }
}
