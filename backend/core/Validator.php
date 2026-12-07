<?php
/**
 * INABA (إنابة) — Lightweight Server-Side Validator
 * Validates request input fields and maps violations to translatable localization keys.
 */

class Validator
{
    private array $data = [];
    private array $errors = [];

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    /**
     * Factory creation helper.
     *
     * @param array $data
     * @return self
     */
    public static function make(array $data): self
    {
        return new self($data);
    }

    /**
     * Execute a set of rules against data.
     *
     * @param array $rules Associative array where key is field name, value is string of pipe-separated rules.
     * @return self
     */
    public function validate(array $rules): self
    {
        foreach ($rules as $field => $fieldRules) {
            $ruleList = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);
            $value = isset($this->data[$field]) ? trim((string)$this->data[$field]) : null;

            foreach ($ruleList as $ruleItem) {
                $params = [];
                if (str_contains($ruleItem, ':')) {
                    [$ruleName, $paramStr] = explode(':', $ruleItem, 2);
                    $params = explode(',', $paramStr);
                } else {
                    $ruleName = $ruleItem;
                }

                $this->applyRule($field, $value, $ruleName, $params);

                // Stop validating this field if it failed a required rule and is empty
                if ($ruleName === 'required' && isset($this->errors[$field])) {
                    break;
                }
            }
        }

        return $this;
    }

    /**
     * Apply an individual rule to a field value.
     *
     * @param string $field
     * @param string|null $value
     * @param string $ruleName
     * @param array $params
     */
    private function applyRule(string $field, ?string $value, string $ruleName, array $params): void
    {
        switch ($ruleName) {
            case 'required':
                if ($value === null || $value === '') {
                    $this->addError($field, 'validation_required');
                }
                break;

            case 'email':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, 'validation_email');
                }
                break;

            case 'min':
                $min = (int)($params[0] ?? 0);
                if ($value !== null && $value !== '' && mb_strlen($value, 'UTF-8') < $min) {
                    $this->addError($field, 'validation_min', ['min' => $min]);
                }
                break;

            case 'max':
                $max = (int)($params[0] ?? 255);
                if ($value !== null && $value !== '' && mb_strlen($value, 'UTF-8') > $max) {
                    $this->addError($field, 'validation_max', ['max' => $max]);
                }
                break;

            case 'in':
                if ($value !== null && $value !== '' && !in_array($value, $params, true)) {
                    $this->addError($field, 'validation_in');
                }
                break;

            case 'matches':
                $otherField = $params[0] ?? '';
                $otherVal = isset($this->data[$otherField]) ? trim((string)$this->data[$otherField]) : null;
                if ($value !== $otherVal) {
                    $this->addError($field, 'validation_matches');
                }
                break;

            case 'phone':
                // Basic international/regional phone format (e.g. 05XXXXXXXX or +9665XXXXXXXX or 7-15 digits)
                if ($value !== null && $value !== '' && !preg_match('/^\+?[0-9]{7,15}$/', preg_replace('/[\s\-]/', '', $value))) {
                    $this->addError($field, 'validation_phone');
                }
                break;

            case 'country_code':
                // ISO 3166-1 alpha-3 uppercase code
                if ($value !== null && $value !== '' && !preg_match('/^[A-Z]{3}$/', strtoupper($value))) {
                    $this->addError($field, 'validation_country_code');
                }
                break;
        }
    }

    /**
     * Add an error with a translation key and optional interpolation values.
     *
     * @param string $field
     * @param string $messageKey
     * @param array $params
     */
    public function addError(string $field, string $messageKey, array $params = []): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }

        // Get localized translation string
        $text = __($messageKey);
        foreach ($params as $paramKey => $paramVal) {
            $text = str_replace(':' . $paramKey, (string)$paramVal, $text);
        }

        $this->errors[$field][] = $text;
    }

    /**
     * Check if validation passed.
     *
     * @return bool
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Check if validation failed.
     *
     * @return bool
     */
    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Get all validation errors.
     *
     * @return array
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Check if a specific field has errors.
     *
     * @param string $field
     * @return bool
     */
    public function has(string $field): bool
    {
        return !empty($this->errors[$field]);
    }

    /**
     * Get the first error for a field.
     *
     * @param string $field
     * @return string|null
     */
    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }
}
