# Zadanie rekrutacyjne - Backend / Fullstack (mini)

## Uruchomienie
Wymagane: `PHP 8.1+`

```bash
php -S localhost:8000 -t public
```

Nastepnie otworz: `http://localhost:8000`

## Zakres zrealizowany
- Lista eventow z suma sprzedanych biletow (tylko rekordy z potwierdzonym statusem).
- Ranking Top 10 kampanii `utm_campaign` po lacznej liczbie sprzedanych biletow.
- Filtrowanie listy eventow po: `city`, `category`, `date_from`, `date_to`.
- Dane sa wczytywane wylacznie z pliku `Mockup_data.csv` (bez bazy danych).

## Krotko o rozwiazaniu
- PHP bez frameworka, prosta struktura projektu.
- Odczyt CSV przez `SplFileObject`, bezpieczne renderowanie (`htmlspecialchars`).
- Jedno przejscie po CSV na request dla listy, filtrow i rankingu.
