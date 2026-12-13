<?php

declare(strict_types=1);

namespace Only\Validation;

final class Validator
{
    private array $errors = [];

    public function add(string $field, string $key, array $params = []): void
    {
        $this->errors[$field][] = ['key' => $key, 'params' => $params];
    }

    public function addRule(string $field, ?array $rule): void
    {
        if ($rule !== null) {
            $this->add($field, $rule['key'], $rule['params']);
        }
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function messageMap(): array
    {
        $map = [];

        foreach ($this->errors as $field => $list) {
            $map[$field] = array_map(
                static fn (array $error): string => t($error['key'], $error['params']),
                $list,
            );
        }

        return $map;
    }
}
