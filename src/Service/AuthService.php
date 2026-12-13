<?php

declare(strict_types=1);

namespace Only\Service;

use Only\Captcha\SmartCaptcha;
use Only\Csrf;
use Only\Model\User;
use Only\Repository\TokenRepository;
use Only\Repository\UserRepository;
use Only\Validation\Phone;
use Only\Validation\Rules;
use Only\Validation\Validator;
use DateTimeImmutable;
use PDOException;

final class AuthService
{
    private UserRepository $users;
    private TokenService $tokens;

    public function __construct(?UserRepository $users = null, ?TokenService $tokens = null)
    {
        $this->users = $users ?? new UserRepository();
        $this->tokens = $tokens ?? new TokenService();
    }

    public function register(
        string $ip,
        string $name,
        string $phoneRaw,
        string $email,
        string $password,
        string $passwordRepeat,
        ?string $captchaToken,
    ): AuthOutcome {
        $limit = RateLimiter::attempt('register', $ip, null);

        if (!$limit['allowed']) {
            return AuthOutcome::blocked($limit['retryAfter']);
        }

        if (!SmartCaptcha::verify($captchaToken, $ip)) {
            RateLimiter::hit('register', $ip, null);

            return AuthOutcome::globalError('captcha', t('error.captcha'));
        }

        $validator = new Validator();

        $validator->addRule('name', Rules::name($name));
        $validator->addRule('phone', Rules::phone($phoneRaw));
        $validator->addRule('email', Rules::email($email));
        $validator->addRule('password', Rules::password($password));
        $validator->addRule('password_repeat', Rules::passwordRepeat($password, $passwordRepeat));

        if (!$validator->fails()) {
            $this->addUniquenessErrors($validator, $email, (string) Phone::normalize($phoneRaw), null);
        }

        if ($validator->fails()) {
            RateLimiter::hit('register', $ip, null);

            return AuthOutcome::fields($validator);
        }

        try {
            $userId = $this->users->create(
                trim($name),
                (string) Phone::normalize($phoneRaw),
                $email,
                password_hash($password, PASSWORD_ARGON2ID),
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23505') {
                throw $exception;
            }

            $validator = new Validator();
            $this->addUniquenessErrors($validator, $email, (string) Phone::normalize($phoneRaw), null);
            RateLimiter::hit('register', $ip, null);

            return AuthOutcome::fields($validator);
        }

        RateLimiter::clear('register', $ip, null);

        session_regenerate_id(true);
        Csrf::rotate();
        $this->tokens->issue($userId);

        return AuthOutcome::success($userId);
    }

    public function login(string $ip, string $identifier, string $password, ?string $captchaToken): AuthOutcome
    {
        $limit = RateLimiter::attempt('login', $ip, $identifier);

        if (!$limit['allowed']) {
            return AuthOutcome::blocked($limit['retryAfter']);
        }

        if (!SmartCaptcha::verify($captchaToken, $ip)) {
            return AuthOutcome::globalError('captcha', t('error.captcha'));
        }

        RateLimiter::hit('login', $ip, $identifier);

        $validator = new Validator();
        $validator->addRule('identifier', Rules::required($identifier));
        $validator->addRule('password', Rules::required($password));

        if ($validator->fails()) {
            return AuthOutcome::fields($validator);
        }

        $user = $this->findUser($identifier);
        $hash = $user !== null ? $user->passwordHash : self::dummyHash();

        if ($user === null || !password_verify($password, $hash)) {
            return AuthOutcome::globalError('credentials', t('error.credentials'));
        }

        RateLimiter::clear('login', $ip, $identifier);

        (new TokenRepository())->deleteExpired(new DateTimeImmutable());
        RateLimiter::gc();

        session_regenerate_id(true);
        Csrf::rotate();
        $this->tokens->issue($user->id);

        return AuthOutcome::success($user->id);
    }

    public function changePassword(User $user, string $ip, string $old, string $new, string $repeat): AuthOutcome
    {
        $identifier = 'user-' . $user->id;

        $limit = RateLimiter::attempt('password', $ip, $identifier);

        if (!$limit['allowed']) {
            return AuthOutcome::blocked($limit['retryAfter']);
        }

        $validator = new Validator();
        $validator->addRule('old_password', Rules::required($old));
        $validator->addRule('new_password', Rules::password($new));
        $validator->addRule('new_password_repeat', Rules::passwordRepeat($new, $repeat));

        if (!$validator->fails() && !password_verify($old, $user->passwordHash)) {
            $validator->add('old_password', 'error.credentials');
        }

        if ($validator->fails()) {
            RateLimiter::hit('password', $ip, $identifier);

            return AuthOutcome::fields($validator);
        }

        RateLimiter::clear('password', $ip, $identifier);

        $this->users->updatePassword($user->id, password_hash($new, PASSWORD_ARGON2ID));
        $this->tokens->revokeAll($user->id);
        $this->tokens->issue($user->id);

        return AuthOutcome::success($user->id);
    }

    public function logout(): void
    {
        $this->tokens->logout();
        $_SESSION = [];
        session_regenerate_id(true);
    }

    private function addUniquenessErrors(Validator $validator, string $email, string $phone, ?int $exceptUserId): void
    {
        if ($this->users->emailExists($email, $exceptUserId)) {
            $validator->add('email', 'error.email_taken');
        }

        if ($this->users->phoneExists($phone, $exceptUserId)) {
            $validator->add('phone', 'error.phone_taken');
        }
    }

    private function findUser(string $identifier): ?User
    {
        if (Phone::isPhoneLike($identifier)) {
            return $this->users->findByPhone((string) Phone::normalize($identifier));
        }

        return $this->users->findByEmail($identifier);
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= password_hash('dummy-password-for-timing-equality', PASSWORD_ARGON2ID);
    }
}
