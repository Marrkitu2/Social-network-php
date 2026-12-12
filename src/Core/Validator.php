<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Validador sencillo con reglas encadenadas:
 *
 *   $v = new Validator($data);
 *   $v->required('email')->email('email');
 *   if ($v->fails()) { ... $v->errors() ... }
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @param array<string, string> $data */
    public function __construct(private readonly array $data)
    {
    }

    private function value(string $field): string
    {
        return trim((string) ($this->data[$field] ?? ''));
    }

    private function fail(string $field, string $message): self
    {
        $this->errors[$field] ??= $message; // solo el primer error de cada campo
        return $this;
    }

    public function required(string $field, string $message = 'Este campo es obligatorio.'): self
    {
        return $this->value($field) === '' ? $this->fail($field, $message) : $this;
    }

    public function length(string $field, int $min, int $max): self
    {
        $length = mb_strlen($this->value($field));
        if ($length > 0 && $length < $min) {
            return $this->fail($field, "Debe tener al menos $min caracteres.");
        }
        if ($length > $max) {
            return $this->fail($field, "No puede superar los $max caracteres.");
        }
        return $this;
    }

    public function email(string $field): self
    {
        $value = $this->value($field);
        return $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false
            ? $this->fail($field, 'Introduce un email válido.')
            : $this;
    }

    public function pattern(string $field, string $regex, string $message): self
    {
        $value = $this->value($field);
        return $value !== '' && !preg_match($regex, $value) ? $this->fail($field, $message) : $this;
    }

    public function url(string $field): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        $valid = filter_var($value, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $value);
        return $valid ? $this : $this->fail($field, 'Introduce una URL que empiece por http:// o https://.');
    }

    public function same(string $field, string $other, string $message): self
    {
        return $this->value($field) !== $this->value($other) ? $this->fail($field, $message) : $this;
    }

    public function addError(string $field, string $message): self
    {
        return $this->fail($field, $message);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
