<?php
// FILE: /app/helpers/Validator.php

/**
 * Validator Helper Class
 * Provides input validation functionality
 * Compatible with PHP 7.0+
 */
class Validator {

    /**
     * Validation errors
     * @var array
     */
    private $errors = array();

    /**
     * Data to validate
     * @var array
     */
    private $data = array();

    /**
     * Constructor
     * @param array $data
     */
    public function __construct($data = array()) {
        $this->data = $data;
    }

    /**
     * Validate required field
     * @param string $field
     * @param string $message
     * @return Validator
     */
    public function required($field, $message = null) {
        if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
            $this->errors[$field][] = $message ?: "{$field} is required";
        }
        return $this;
    }

    /**
     * Validate email
     * @param string $field
     * @param string $message
     * @return Validator
     */
    public function email($field, $message = null) {
        if (isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = $message ?: "{$field} must be a valid email address";
        }
        return $this;
    }

    /**
     * Validate minimum length
     * @param string $field
     * @param int $min
     * @param string $message
     * @return Validator
     */
    public function minLength($field, $min, $message = null) {
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->errors[$field][] = $message ?: "{$field} must be at least {$min} characters";
        }
        return $this;
    }

    /**
     * Validate maximum length
     * @param string $field
     * @param int $max
     * @param string $message
     * @return Validator
     */
    public function maxLength($field, $max, $message = null) {
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $max) {
            $this->errors[$field][] = $message ?: "{$field} must not exceed {$max} characters";
        }
        return $this;
    }

    /**
     * Validate numeric
     * @param string $field
     * @param string $message
     * @return Validator
     */
    public function numeric($field, $message = null) {
        if (isset($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field][] = $message ?: "{$field} must be a number";
        }
        return $this;
    }

    /**
     * Validate date format
     * @param string $field
     * @param string $format
     * @param string $message
     * @return Validator
     */
    public function date($field, $format = 'Y-m-d', $message = null) {
        if (isset($this->data[$field])) {
            $d = DateTime::createFromFormat($format, $this->data[$field]);
            if (!$d || $d->format($format) !== $this->data[$field]) {
                $this->errors[$field][] = $message ?: "{$field} must be a valid date";
            }
        }
        return $this;
    }

    /**
     * Validate field is in array of values
     * @param string $field
     * @param array $values
     * @param string $message
     * @return Validator
     */
    public function in($field, $values, $message = null) {
        if (isset($this->data[$field]) && !in_array($this->data[$field], $values)) {
            $this->errors[$field][] = $message ?: "{$field} has an invalid value";
        }
        return $this;
    }

    /**
     * Validate field matches another field
     * @param string $field
     * @param string $matchField
     * @param string $message
     * @return Validator
     */
    public function match($field, $matchField, $message = null) {
        if (isset($this->data[$field]) && isset($this->data[$matchField])
            && $this->data[$field] !== $this->data[$matchField]) {
            $this->errors[$field][] = $message ?: "{$field} must match {$matchField}";
        }
        return $this;
    }

    /**
     * Check if validation passed
     * @return bool
     */
    public function passes() {
        return empty($this->errors);
    }

    /**
     * Check if validation failed
     * @return bool
     */
    public function fails() {
        return !$this->passes();
    }

    /**
     * Get all errors
     * @return array
     */
    public function getErrors() {
        return $this->errors;
    }

    /**
     * Get errors for specific field
     * @param string $field
     * @return array
     */
    public function getError($field) {
        return isset($this->errors[$field]) ? $this->errors[$field] : array();
    }

    /**
     * Get first error message
     * @return string|null
     */
    public function getFirstError() {
        foreach ($this->errors as $fieldErrors) {
            if (!empty($fieldErrors)) {
                return $fieldErrors[0];
            }
        }
        return null;
    }

    /**
     * Sanitize string
     * @param string $string
     * @return string
     */
    public static function sanitize($string) {
        return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize array of data
     * @param array $data
     * @return array
     */
    public static function sanitizeArray($data) {
        $sanitized = array();
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeArray($value);
            } else {
                $sanitized[$key] = self::sanitize($value);
            }
        }
        return $sanitized;
    }
}
