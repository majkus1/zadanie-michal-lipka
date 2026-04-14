<?php

declare(strict_types=1);

use App\Domain\EventFilter;

require_once __DIR__ . '/../src/Support/bootstrap.php';

$service = app();
$filter = EventFilter::fromQuery($_GET);
$sortDate = isset($_GET['sort_date']) && is_string($_GET['sort_date']) && strtolower($_GET['sort_date']) === 'asc'
    ? 'asc'
    : 'desc';
$dashboardData = $service->getDashboardData($filter, $sortDate, 10);
$options = $dashboardData['filter_options'];
$events = $dashboardData['events'];
$topCampaigns = $dashboardData['top_campaigns'];

/**
 * @param scalar|null $value
 */
function e(string|int|float|bool|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function selected(?string $value, string $candidate): string
{
    return $value !== null && strcasecmp($value, $candidate) === 0 ? 'selected' : '';
}
?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zadanie rekrutacyjne - raport CSV</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<main class="container">
    <header class="page-header">
        <div>
            <h1>Raport sprzedaży eventów</h1>
            <p>Dane są liczone na podstawie pliku CSV. Uwzględniane są tylko rekordy z potwierdzonym statusem.</p>
        </div>
        <a class="jump-link" href="#top-10-kampanii">Top 10 kampanii</a>
    </header>

    <section class="card">
        <h2>Filtrowanie eventów</h2>
        <form method="get" action="index.php" class="filters">
            <input type="hidden" name="sort_date" value="<?= e($sortDate) ?>">
            <label>
                Miasto
                <select name="city">
                    <option value="">Wszystkie</option>
                    <?php foreach ($options['cities'] as $city): ?>
                        <option value="<?= e($city) ?>" <?= selected($filter->city(), $city) ?>><?= e($city) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Kategoria
                <select name="category">
                    <option value="">Wszystkie</option>
                    <?php foreach ($options['categories'] as $category): ?>
                        <option value="<?= e($category) ?>" <?= selected($filter->category(), $category) ?>><?= e($category) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Data od
                <input
                    type="date"
                    name="date_from"
                    min="<?= e($options['min_date']) ?>"
                    max="<?= e($options['max_date']) ?>"
                    value="<?= e($filter->dateFrom()) ?>"
                >
            </label>

            <label>
                Data do
                <input
                    type="date"
                    name="date_to"
                    min="<?= e($options['min_date']) ?>"
                    max="<?= e($options['max_date']) ?>"
                    value="<?= e($filter->dateTo()) ?>"
                >
            </label>

            <div class="actions">
                <button type="submit">Filtruj</button>
                <a href="index.php" class="link-button">Wyczyść</a>
            </div>
        </form>

        <?php if ($filter->hasErrors()): ?>
            <div class="errors">
                <?php foreach ($filter->errors() as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="section-header">
            <h2>1. Lista eventów</h2>
            <form method="get" action="index.php" class="sort-form">
                <?php if ($filter->city() !== null): ?>
                    <input type="hidden" name="city" value="<?= e($filter->city()) ?>">
                <?php endif; ?>
                <?php if ($filter->category() !== null): ?>
                    <input type="hidden" name="category" value="<?= e($filter->category()) ?>">
                <?php endif; ?>
                <?php if ($filter->dateFrom() !== null): ?>
                    <input type="hidden" name="date_from" value="<?= e($filter->dateFrom()) ?>">
                <?php endif; ?>
                <?php if ($filter->dateTo() !== null): ?>
                    <input type="hidden" name="date_to" value="<?= e($filter->dateTo()) ?>">
                <?php endif; ?>

                <span class="sort-form-label">Sortowanie po dacie:</span>
                <select name="sort_date" onchange="this.form.submit()">
                    <option value="desc" <?= selected($sortDate, 'desc') ?>>od najnowszych</option>
                    <option value="asc" <?= selected($sortDate, 'asc') ?>>od najstarszych</option>
                </select>
                <noscript><button type="submit">Zastosuj</button></noscript>
            </form>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Event ID</th>
                    <th>Data wydarzenia</th>
                    <th>Miasto</th>
                    <th>Kategoria</th>
                    <th>Suma sprzedanych biletów (status: confirmed)</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($events === []): ?>
                    <tr><td colspan="5">Brak danych dla wybranych filtrów.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td><?= e($event['event_id']) ?></td>
                            <td><?= e($event['event_date']) ?></td>
                            <td><?= e($event['city']) ?></td>
                            <td><?= e($event['category']) ?></td>
                            <td><?= e($event['sold_tickets']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" id="top-10-kampanii">
        <h2>2. Ranking UTM - Top 10 kampanii</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>#</th>
                    <th>UTM Campaign</th>
                    <th>Łączna liczba sprzedanych biletów</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($topCampaigns as $index => $campaign): ?>
                    <tr>
                        <td><?= e($index + 1) ?></td>
                        <td><?= e($campaign['utm_campaign']) ?></td>
                        <td><?= e($campaign['sold_tickets']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
