<?php

declare(strict_types=1);

namespace Only\Service;

use Only\Model\User;
use Only\Repository\UserRepository;
use Only\Validation\Phone;
use Only\Validation\Rules;
use Only\Validation\Validator;
use PDOException;

final class ProfileService
{
    private UserRepository $users;

    public function __construct(?UserRepository $users = null)
    {
        $this->users = $users ?? new UserRepository();
    }

    public function updateProfile(User $user, string $name, string $phoneRaw, string $email): ?Validator
    {
        $validator = new Validator();

        $validator->addRule('name', Rules::name($name));
        $validator->addRule('phone', Rules::phone($phoneRaw));
        $validator->addRule('email', Rules::email($email));

        $phone = (string) Phone::normalize($phoneRaw);

        if (!$validator->fails()) {
            if ($this->users->emailExists($email, $user->id)) {
                $validator->add('email', 'error.email_taken');
            }

            if ($this->users->phoneExists($phone, $user->id)) {
                $validator->add('phone', 'error.phone_taken');
            }
        }

        if ($validator->fails()) {
            return $validator;
        }

        try {
            $this->users->updateProfile($user->id, trim($name), $phone, $email);
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23505') {
                throw $exception;
            }

            $validator = new Validator();

            if ($this->users->emailExists($email, $user->id)) {
                $validator->add('email', 'error.email_taken');
            }

            if ($this->users->phoneExists($phone, $user->id)) {
                $validator->add('phone', 'error.phone_taken');
            }

            return $validator;
        }

        return null;
    }
}
