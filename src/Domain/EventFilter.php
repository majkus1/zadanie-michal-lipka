<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

final class EventFilter
{
    /**
     * @param list<string> $errors
     */
    private function __construct(
        private readonly ?string $city,
        private readonly ?string $category,
        private readonly ?string $dateFrom,
        private readonly ?string $dateTo,
        private readonly array $errors
    ) {
    }

    public static function fromQuery(array $query): self
    {
        $errors = [];

        $city = self::normalizeText($query['city'] ?? null);
        $category = self::normalizeText($query['category'] ?? null);
        $dateFrom = self::normalizeDate($query['date_from'] ?? null, 'Data od', $errors);
        $dateTo = self::normalizeDate($query['date_to'] ?? null, 'Data do', $errors);

        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            $errors[] = 'Zakres dat jest nieprawidłowy: data początkowa nie może być późniejsza niż data końcowa.';
        }

        return new self($city, $category, $dateFrom, $dateTo, $errors);
    }

    public function city(): ?string
    {
        return $this->city;
    }

    public function category(): ?string
    {
        return $this->category;
    }

    public function dateFrom(): ?string
    {
        return $this->dateFrom;
    }

    public function dateTo(): ?string
    {
        return $this->dateTo;
    }

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function matches(string $city, string $category, string $eventDate): bool
    {
        if ($this->city !== null && strcasecmp($city, $this->city) !== 0) {
            return false;
        }

        if ($this->category !== null && strcasecmp($category, $this->category) !== 0) {
            return false;
        }

        if ($this->dateFrom !== null && $eventDate < $this->dateFrom) {
            return false;
        }

        if ($this->dateTo !== null && $eventDate > $this->dateTo) {
            return false;
        }

        return true;
    }

    private static function normalizeText(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @param list<string> $errors
     */
    private static function normalizeDate(mixed $value, string $field, array &$errors): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            $errors[] = sprintf('Pole "%s" musi mieć format RRRR-MM-DD.', $field);

            return null;
        }

        return $value;
    }
}
