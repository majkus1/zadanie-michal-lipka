<?php

declare(strict_types=1);

use App\Infrastructure\CsvSalesDataSource;
use App\Service\SalesAnalyticsService;

spl_autoload_register(
    static function (string $class): void {
        $prefix = 'App\\';

        if (!str_starts_with($class, $prefix)) {
            return;
        }

        $relativeClass = substr($class, strlen($prefix));
        $filePath = __DIR__ . '/../' . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

        if (is_file($filePath)) {
            require_once $filePath;
        }
    }
);

function app(): SalesAnalyticsService
{
    static $service = null;

    if ($service instanceof SalesAnalyticsService) {
        return $service;
    }

    $csvPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Mockup_data.csv';
    $dataSource = new CsvSalesDataSource($csvPath);
    $service = new SalesAnalyticsService($dataSource);

    return $service;
}
