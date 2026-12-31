<?php

class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    public function required(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;

        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->errors[$field] = "$label wajib diisi";
        }

        return $this;
    }

    public function integer(string $field, string $label, ?int $min = null, ?int $max = null): self
    {
        $value = $this->data[$field] ?? null;

        if ($value === null || $value === '') {
            return $this;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            $this->errors[$field] = "$label harus berupa bilangan bulat";
            return $this;
        }

        if ($min !== null && (int)$value < $min) {
            $this->errors[$field] = "$label minimal $min";
        }

        if ($max !== null && (int)$value > $max) {
            $this->errors[$field] = "$label maksimal $max";
        }

        return $this;
    }

    public function number(string $field, string $label, ?float $min = null, ?float $max = null): self
    {
        $value = $this->data[$field] ?? null;

        if ($value === null || $value === '') {
            return $this;
        }

        if (!is_numeric($value)) {
            $this->errors[$field] = "$label harus berupa angka";
            return $this;
        }

        $angka = (float)$value;

        if (!is_finite($angka)) {
            $this->errors[$field] = "$label harus berupa angka yang wajar";
            return $this;
        }

        if ($min !== null && $angka < $min) {
            $this->errors[$field] = "$label minimal $min";
        }

        if ($max !== null && $angka > $max) {
            $this->errors[$field] = "$label maksimal $max";
        }

        return $this;
    }

    public function date(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;

        if ($value === null || $value === '') {
            return $this;
        }

        $date = DateTime::createFromFormat('Y-m-d', (string)$value);

        if (!$date || $date->format('Y-m-d') !== $value) {
            $this->errors[$field] = "$label harus berformat YYYY-MM-DD";
        }

        return $this;
    }

    public function dateNotAfterToday(string $field, string $label, string $timezone = 'Asia/Jakarta'): self
    {
        $value = $this->data[$field] ?? null;

        if ($value === null || $value === '' || isset($this->errors[$field])) {
            return $this;
        }

        $hariIni = (new DateTime('now', new DateTimeZone($timezone)))->format('Y-m-d');

        if ((string)$value > $hariIni) {
            $this->errors[$field] = "$label tidak boleh melebihi hari ini";
        }

        return $this;
    }

    /**
     * Dua field angka harus konsisten: keduanya 0 atau keduanya lebih
     * dari 0. Dipakai jumlah dan berat telur, supaya tidak ada panen
     * berbobot tanpa butir telur, atau sebaliknya.
     */
    public function zeroTogether(string $fieldA, string $labelA, string $fieldB, string $labelB): self
    {
        $a = $this->data[$fieldA] ?? null;
        $b = $this->data[$fieldB] ?? null;

        if (!is_numeric($a) || !is_numeric($b)) {
            return $this;
        }

        if ((float)$a === 0.0 && (float)$b > 0.0) {
            $this->errors[$fieldB] = "$labelB harus 0 bila $labelA 0";
        } elseif ((float)$a > 0.0 && (float)$b === 0.0) {
            $this->errors[$fieldB] = "$labelB harus lebih dari 0 bila $labelA lebih dari 0";
        }

        return $this;
    }

    public function minLength(string $field, string $label, int $min): self
    {
        $value = $this->data[$field] ?? null;

        if (is_string($value) && $value !== '' && mb_strlen($value) < $min) {
            $this->errors[$field] = "$label minimal $min karakter";
        }

        return $this;
    }

    public function maxLength(string $field, string $label, int $max): self
    {
        $value = $this->data[$field] ?? null;

        if (is_string($value) && mb_strlen($value) > $max) {
            $this->errors[$field] = "$label maksimal $max karakter";
        }

        return $this;
    }

    public function regex(string $field, string $label, string $pattern, string $pesan): self
    {
        $value = $this->data[$field] ?? null;

        if (is_string($value) && $value !== '' && preg_match($pattern, $value) !== 1) {
            $this->errors[$field] = $pesan;
        }

        return $this;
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