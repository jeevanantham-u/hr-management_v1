<?php

namespace App\Core;

class Validator
{
    private array $rules = [];
    private array $data = [];
    private array $errors = [];

    public function __construct(array $rules = [])
    {
        $this->rules = $rules;
    }

    public function validate(array $data): array
    {
        $this->data = $data;
        $this->errors = [];

        foreach ($this->rules as $field => $rules) {
            $rules = is_string($rules) ? explode('|', $rules) : $rules;

            foreach ($rules as $rule) {
                $this->applyRule($field, $rule);
            }
        }

        return $this->errors;
    }

    private function applyRule(string $field, string $rule): void
    {
        $value = $this->data[$field] ?? null;

        if (str_contains($rule, ':')) {
            [$ruleName, $param] = explode(':', $rule, 2);
        } else {
            $ruleName = $rule;
            $param = null;
        }

        match($ruleName) {
            'required' => $this->validateRequired($field, $value),
            'email' => $this->validateEmail($field, $value),
            'min' => $this->validateMin($field, $value, $param),
            'max' => $this->validateMax($field, $value, $param),
            'unique' => $this->validateUnique($field, $value, $param),
            'numeric' => $this->validateNumeric($field, $value),
            'date' => $this->validateDate($field, $value),
            'in' => $this->validateIn($field, $value, $param),
            'confirmed' => $this->validateConfirmed($field, $value),
            'regex' => $this->validateRegex($field, $value, $param),
            default => null
        };
    }

    private function validateRequired(string $field, $value): void
    {
        if (empty($value)) {
            $this->errors[$field] = ucfirst($field) . ' is required';
        }
    }

    private function validateEmail(string $field, $value): void
    {
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = ucfirst($field) . ' must be a valid email';
        }
    }

    private function validateMin(string $field, $value, $param): void
    {
        if (!empty($value) && strlen((string)$value) < (int)$param) {
            $this->errors[$field] = ucfirst($field) . ' must be at least ' . $param . ' characters';
        }
    }

    private function validateMax(string $field, $value, $param): void
    {
        if (!empty($value) && strlen((string)$value) > (int)$param) {
            $this->errors[$field] = ucfirst($field) . ' must not exceed ' . $param . ' characters';
        }
    }

    private function validateUnique(string $field, $value, $param): void
    {
        if (empty($value)) {
            return;
        }

        [$table, $column] = explode('.', $param);
        $result = Database::selectOne(
            "SELECT COUNT(*) as count FROM $table WHERE $column = ?",
            [$value]
        );

        if ($result['count'] > 0) {
            $this->errors[$field] = ucfirst($field) . ' already exists';
        }
    }

    private function validateNumeric(string $field, $value): void
    {
        if (!empty($value) && !is_numeric($value)) {
            $this->errors[$field] = ucfirst($field) . ' must be numeric';
        }
    }

    private function validateDate(string $field, $value): void
    {
        if (!empty($value) && !strtotime($value)) {
            $this->errors[$field] = ucfirst($field) . ' must be a valid date';
        }
    }

    private function validateIn(string $field, $value, $param): void
    {
        $allowed = explode(',', $param);

        if (!empty($value) && !in_array($value, $allowed)) {
            $this->errors[$field] = ucfirst($field) . ' is invalid';
        }
    }

    private function validateConfirmed(string $field, $value): void
    {
        $confirmedField = $field . '_confirmation';

        if ($value !== ($this->data[$confirmedField] ?? null)) {
            $this->errors[$field] = ucfirst($field) . ' confirmation does not match';
        }
    }

    private function validateRegex(string $field, $value, $param): void
    {
        if (!empty($value) && !preg_match($param, $value)) {
            $this->errors[$field] = ucfirst($field) . ' format is invalid';
        }
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
