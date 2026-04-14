<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\EventFilter;
use App\Infrastructure\CsvSalesDataSource;

final class SalesAnalyticsService
{
    public function __construct(private readonly CsvSalesDataSource $dataSource)
    {
    }

    /**
     * Jeden przebieg po CSV dla calej strony:
     * - opcje filtrow,
     * - lista eventow po filtrach,
     * - ranking UTM.
     *
     * @return array{
     *     filter_options: array{
     *         cities: list<string>,
     *         categories: list<string>,
     *         min_date: ?string,
     *         max_date: ?string
     *     },
     *     events: list<array{
     *         event_id: string,
     *         event_date: string,
     *         city: string,
     *         category: string,
     *         sold_tickets: int
     *     }>,
     *     top_campaigns: list<array{utm_campaign: string, sold_tickets: int}>
     * }
     */
    public function getDashboardData(EventFilter $filter, string $dateOrder = 'desc', int $campaignLimit = 10): array
    {
        $cities = [];
        $categories = [];
        $minDate = null;
        $maxDate = null;
        $events = [];
        $campaignStats = [];

        foreach ($this->dataSource->rows() as $row) {
            if ($row['city'] !== '') {
                $cities[$row['city']] = true;
            }

            if ($row['category'] !== '') {
                $categories[$row['category']] = true;
            }

            $eventDate = $row['event_date'];
            if ($eventDate !== '') {
                if ($minDate === null || $eventDate < $minDate) {
                    $minDate = $eventDate;
                }

                if ($maxDate === null || $eventDate > $maxDate) {
                    $maxDate = $eventDate;
                }
            }

            if ($row['status'] !== 'confirmed') {
                continue;
            }

            $campaign = $row['utm_campaign'];
            if (!isset($campaignStats[$campaign])) {
                $campaignStats[$campaign] = 0;
            }
            $campaignStats[$campaign] += $row['ticket_qty'];

            if (!$filter->matches($row['city'], $row['category'], $row['event_date'])) {
                continue;
            }

            $groupKey = implode('|', [$row['event_id'], $row['event_date'], $row['city'], $row['category']]);
            if (!isset($events[$groupKey])) {
                $events[$groupKey] = [
                    'event_id' => $row['event_id'],
                    'event_date' => $row['event_date'],
                    'city' => $row['city'],
                    'category' => $row['category'],
                    'sold_tickets' => 0,
                ];
            }

            $events[$groupKey]['sold_tickets'] += $row['ticket_qty'];
        }

        return [
            'filter_options' => $this->buildFilterOptions($cities, $categories, $minDate, $maxDate),
            'events' => $this->sortEventList(array_values($events), $dateOrder),
            'top_campaigns' => $this->buildTopCampaigns($campaignStats, $campaignLimit),
        ];
    }

    /**
     * @return array{
     *     cities: list<string>,
     *     categories: list<string>,
     *     min_date: ?string,
     *     max_date: ?string
     * }
     */
    public function getFilterOptions(): array
    {
        $cities = [];
        $categories = [];
        $minDate = null;
        $maxDate = null;

        foreach ($this->dataSource->rows() as $row) {
            if ($row['city'] !== '') {
                $cities[$row['city']] = true;
            }

            if ($row['category'] !== '') {
                $categories[$row['category']] = true;
            }

            $eventDate = $row['event_date'];
            if ($eventDate === '') {
                continue;
            }

            if ($minDate === null || $eventDate < $minDate) {
                $minDate = $eventDate;
            }

            if ($maxDate === null || $eventDate > $maxDate) {
                $maxDate = $eventDate;
            }
        }

        return $this->buildFilterOptions($cities, $categories, $minDate, $maxDate);
    }

    /**
     * @return list<array{
     *     event_id: string,
     *     event_date: string,
     *     city: string,
     *     category: string,
     *     sold_tickets: int
     * }>
     */
    public function getEventList(EventFilter $filter, string $dateOrder = 'desc'): array
    {
        $events = [];

        foreach ($this->dataSource->rows() as $row) {
            if ($row['status'] !== 'confirmed') {
                continue;
            }

            if (!$filter->matches($row['city'], $row['category'], $row['event_date'])) {
                continue;
            }

            $groupKey = implode('|', [$row['event_id'], $row['event_date'], $row['city'], $row['category']]);

            if (!isset($events[$groupKey])) {
                $events[$groupKey] = [
                    'event_id' => $row['event_id'],
                    'event_date' => $row['event_date'],
                    'city' => $row['city'],
                    'category' => $row['category'],
                    'sold_tickets' => 0,
                ];
            }

            $events[$groupKey]['sold_tickets'] += $row['ticket_qty'];
        }

        return $this->sortEventList(array_values($events), $dateOrder);
    }

    /**
     * @return list<array{utm_campaign: string, sold_tickets: int}>
     */
    public function getTopCampaigns(int $limit = 10): array
    {
        $campaignStats = [];

        foreach ($this->dataSource->rows() as $row) {
            if ($row['status'] !== 'confirmed') {
                continue;
            }

            $campaign = $row['utm_campaign'];
            if (!isset($campaignStats[$campaign])) {
                $campaignStats[$campaign] = 0;
            }

            $campaignStats[$campaign] += $row['ticket_qty'];
        }

        return $this->buildTopCampaigns($campaignStats, $limit);
    }

    /**
     * @param array<string, bool> $cities
     * @param array<string, bool> $categories
     * @return array{
     *     cities: list<string>,
     *     categories: list<string>,
     *     min_date: ?string,
     *     max_date: ?string
     * }
     */
    private function buildFilterOptions(array $cities, array $categories, ?string $minDate, ?string $maxDate): array
    {
        $cityList = array_keys($cities);
        $categoryList = array_keys($categories);
        sort($cityList);
        sort($categoryList);

        return [
            'cities' => $cityList,
            'categories' => $categoryList,
            'min_date' => $minDate,
            'max_date' => $maxDate,
        ];
    }

    /**
     * @param list<array{
     *     event_id: string,
     *     event_date: string,
     *     city: string,
     *     category: string,
     *     sold_tickets: int
     * }> $eventList
     * @return list<array{
     *     event_id: string,
     *     event_date: string,
     *     city: string,
     *     category: string,
     *     sold_tickets: int
     * }>
     */
    private function sortEventList(array $eventList, string $dateOrder): array
    {
        $normalizedDateOrder = strtolower($dateOrder) === 'asc' ? 'asc' : 'desc';

        usort(
            $eventList,
            static function (array $a, array $b) use ($normalizedDateOrder): int {
                $left = [$a['event_date'], $a['city'], $a['category'], $a['event_id']];
                $right = [$b['event_date'], $b['city'], $b['category'], $b['event_id']];

                if ($normalizedDateOrder === 'asc') {
                    return $left <=> $right;
                }

                return $right <=> $left;
            }
        );

        return $eventList;
    }

    /**
     * @param array<string, int> $campaignStats
     * @return list<array{utm_campaign: string, sold_tickets: int}>
     */
    private function buildTopCampaigns(array $campaignStats, int $limit): array
    {
        $campaignRows = [];
        foreach ($campaignStats as $campaign => $tickets) {
            $campaignRows[] = [
                'utm_campaign' => $campaign,
                'sold_tickets' => $tickets,
            ];
        }

        usort(
            $campaignRows,
            static function (array $a, array $b): int {
                $byTickets = $b['sold_tickets'] <=> $a['sold_tickets'];
                if ($byTickets !== 0) {
                    return $byTickets;
                }

                return strcasecmp($a['utm_campaign'], $b['utm_campaign']);
            }
        );

        return array_slice($campaignRows, 0, $limit);
    }
}
