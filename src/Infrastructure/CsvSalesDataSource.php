<?php

declare(strict_types=1);

namespace App\Infrastructure;

use RuntimeException;
use SplFileObject;

final class CsvSalesDataSource
{
    public function __construct(private readonly string $csvPath)
    {
    }

    /**
     * @return \Generator<int, array{
     *     event_id: string,
     *     event_date: string,
     *     city: string,
     *     category: string,
     *     ticket_qty: int,
     *     status: string,
     *     utm_campaign: string
     * }>
     */
    public function rows(): \Generator
    {
        if (!is_file($this->csvPath)) {
            throw new RuntimeException('Nie znaleziono pliku CSV: ' . $this->csvPath);
        }

        $file = new SplFileObject($this->csvPath, 'r');
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl(',');

        $headers = null;

        foreach ($file as $row) {
            if (!is_array($row) || $row === [null]) {
                continue;
            }

            if ($headers === null) {
                $headers = array_map(
                    static fn (?string $column): string => trim((string) $column, " \t\n\r\0\x0B\""),
                    $row
                );
                continue;
            }

            $row = $this->normalizeRowSize($row, count($headers));
            $record = array_combine($headers, $row);

            if (!is_array($record)) {
                continue;
            }

            yield [
                'event_id' => trim((string) ($record['event_id'] ?? '')),
                'event_date' => trim((string) ($record['event_date'] ?? '')),
                'city' => trim((string) ($record['city'] ?? '')),
                'category' => trim((string) ($record['category'] ?? '')),
                'ticket_qty' => max(0, (int) ($record['ticket_qty'] ?? 0)),
                'status' => strtolower(trim((string) ($record['status'] ?? ''))),
                'utm_campaign' => $this->extractUtmCampaign((string) ($record['utm_data'] ?? '')),
            ];
        }
    }

    /**
     * @param array<int, mixed> $row
     * @return array<int, string>
     */
    private function normalizeRowSize(array $row, int $targetSize): array
    {
        $row = array_values($row);
        $currentSize = count($row);

        if ($currentSize < $targetSize) {
            $row = array_pad($row, $targetSize, '');
        } elseif ($currentSize > $targetSize) {
            $row = array_slice($row, 0, $targetSize);
        }

        return array_map(static fn (mixed $value): string => (string) $value, $row);
    }

    private function extractUtmCampaign(string $utmData): string
    {
        $utmData = trim($utmData);
        if ($utmData === '') {
            return '(brak kampanii)';
        }

        $decoded = $this->decodeUtmData($utmData);
        if ($decoded === null) {
            return '(brak kampanii)';
        }

        $campaign = trim((string) ($decoded['utm_campaign'] ?? ''));

        return $campaign !== '' ? $campaign : '(brak kampanii)';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeUtmData(string $utmData): ?array
    {
        $candidates = [$utmData];

        if (str_contains($utmData, '\\"')) {
            $candidates[] = stripcslashes($utmData);
        }

        foreach ($candidates as $candidate) {
            $decoded = json_decode($candidate, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
