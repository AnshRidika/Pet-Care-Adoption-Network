<?php
declare(strict_types=1);

class Validator
{
    private array $errors = [];
    private ?PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function passes(): bool
    {
        return count($this->errors) === 0;
    }

    public function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function required(string $field, mixed $value, string $label): self
    {
        if (trim((string)($value ?? '')) === '') {
            $this->addError($field, "{$label} is required.");
        }
        return $this;
    }

    public function email(string $field, mixed $value, string $label = 'Email'): self
    {
        $v = trim((string)($value ?? ''));
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "{$label} must be a valid email address.");
        }
        return $this;
    }

    public function minLen(string $field, mixed $value, int $min, string $label): self
    {
        $v = trim((string)($value ?? ''));
        if ($v !== '' && mb_strlen($v) < $min) {
            $this->addError($field, "{$label} must be at least {$min} characters.");
        }
        return $this;
    }

    public function maxLen(string $field, mixed $value, int $max, string $label): self
    {
        $v = trim((string)($value ?? ''));
        if ($v !== '' && mb_strlen($v) > $max) {
            $this->addError($field, "{$label} cannot exceed {$max} characters.");
        }
        return $this;
    }

    public function phoneBd(string $field, mixed $value, string $label = 'Phone number'): self
    {
        $v = trim((string)($value ?? ''));
        if ($v !== '' && !preg_match('/^01[3-9]\d{8}$/', $v)) {
            $this->addError($field, "{$label} must be a valid 11-digit BD mobile number (01XXXXXXXXX).");
        }
        return $this;
    }

    public function numeric(string $field, mixed $value, string $label): self
    {
        $v = trim((string)($value ?? ''));
        if ($v !== '' && !is_numeric($v)) {
            $this->addError($field, "{$label} must be a valid number.");
        }
        return $this;
    }

    public function minValue(string $field, mixed $value, float $min, string $label): self
    {
        $v = trim((string)($value ?? ''));
        if ($v !== '' && is_numeric($v) && (float)$v < $min) {
            $this->addError($field, "{$label} must be at least {$min}.");
        }
        return $this;
    }

    public function in(string $field, mixed $value, array $allowed, string $label): self
    {
        $v = (string)($value ?? '');
        if ($v !== '' && !in_array($v, $allowed, true)) {
            $this->addError($field, "Invalid value selected for {$label}.");
        }
        return $this;
    }

    public function date(string $field, mixed $value, string $label): self
    {
        $v = trim((string)($value ?? ''));
        if ($v === '') {
            return $this;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $v);
        if (!$dt || $dt->format('Y-m-d') !== $v) {
            $this->addError($field, "{$label} must be a valid date (YYYY-MM-DD).");
        }
        return $this;
    }

    public function dateNotFuture(string $field, mixed $value, string $label): self
    {
        $v = trim((string)($value ?? ''));
        if ($v !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && $v > date('Y-m-d')) {
            $this->addError($field, "{$label} cannot be in the future.");
        }
        return $this;
    }

    public function dateAfterOrEqual(string $field, mixed $value, string $minDate, string $label, string $msg = ''): self
    {
        $v = trim((string)($value ?? ''));
        if ($v !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && $v < $minDate) {
            $this->addError($field, $msg !== '' ? $msg : "{$label} must be on or after {$minDate}.");
        }
        return $this;
    }

    public function dateBeforeOrEqual(string $field, mixed $value, string $maxDate, string $label, string $msg = ''): self
    {
        $v = trim((string)($value ?? ''));
        if ($v !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && $v > $maxDate) {
            $this->addError($field, $msg !== '' ? $msg : "{$label} must be on or before {$maxDate}.");
        }
        return $this;
    }

    public function datetime(string $field, mixed $value, string $label): self
    {
        $v = trim((string)($value ?? ''));
        if ($v === '') {
            return $this;
        }
        $norm = str_replace('T', ' ', $v);
        $formats = ['Y-m-d H:i:s', 'Y-m-d H:i'];
        foreach ($formats as $fmt) {
            $dt = DateTime::createFromFormat($fmt, $norm);
            if ($dt && $dt->format($fmt) === $norm) {
                return $this;
            }
        }
        $this->addError($field, "{$label} must be a valid date and time.");
        return $this;
    }

    public function timeRange(string $field, mixed $value, string $min = '09:00', string $max = '17:00', string $label = 'Time'): self
    {
        $v = substr(trim((string)($value ?? '')), 0, 5);
        if ($v === '') {
            return $this;
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $v) || $v < $min || $v > $max) {
            $this->addError($field, "{$label} must be between {$min} and {$max}.");
        }
        return $this;
    }

    public function passwordStrong(string $field, mixed $value, string $label = 'Password'): self
    {
        $v = (string)($value ?? '');
        if ($v === '') {
            return $this;
        }
        if (mb_strlen($v) < 8) {
            $this->addError($field, "{$label} must be at least 8 characters long.");
        } elseif (!preg_match('/[A-Z]/', $v)) {
            $this->addError($field, "{$label} must contain at least 1 uppercase letter.");
        } elseif (!preg_match('/[a-z]/', $v)) {
            $this->addError($field, "{$label} must contain at least 1 lowercase letter.");
        } elseif (!preg_match('/[^A-Za-z0-9]/', $v)) {
            $this->addError($field, "{$label} must contain at least 1 special character.");
        }
        return $this;
    }

    public function unique(string $field, string $table, string $column, mixed $value, ?int $ignoreId = null, string $label = 'Value'): self
    {
        $v = trim((string)($value ?? ''));
        if ($v === '' || $this->db === null) {
            return $this;
        }
        $allowedTables = [
            'users' => ['email'],
            'services' => ['name'],
        ];
        if (!isset($allowedTables[$table]) || !in_array($column, $allowedTables[$table], true)) {
            return $this;
        }

        if ($ignoreId !== null && $ignoreId > 0) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = :val AND `id` <> :id");
            $stmt->execute(['val' => $v, 'id' => $ignoreId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = :val");
            $stmt->execute(['val' => $v]);
        }

        if ((int)$stmt->fetchColumn() > 0) {
            $this->addError($field, "{$label} is already registered.");
        }
        return $this;
    }

    public function file(string $field, array $files, bool $required = false, bool $allowPdf = false, int $maxBytes = MAX_IMAGE_BYTES): self
    {
        if (!Upload::hasFile($files, $field)) {
            if ($required) {
                $this->addError($field, 'Please upload the required file.');
            }
            return $this;
        }
        $err = Upload::validate($files[$field], $allowPdf, $maxBytes);
        if ($err !== null) {
            $this->addError($field, $err);
        }
        return $this;
    }
}
