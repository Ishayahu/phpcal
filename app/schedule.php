<?php
/**
 * Алгоритм расписания (Mermaid):
 * ```mermaid
 * flowchart TD
 *     A[INI] --> B[Парсер и валидация]
 *     B --> C[Плоский список]
 *     D[Календарные факты] --> E[Селекторы дня]
 *     C --> F[Отбор по селекторам и приоритету section + id]
 *     E --> F
 *     F --> G{Есть следующая запись?}
 *     G -->|Да| H{Есть время в CSV?}
 *     H -->|Да| I[Точное время CSV]
 *     H -->|Нет| J{Фиксированное время?}
 *     J -->|Да| K[Часы и минуты]
 *     J -->|Нет| L[Зман + смещение + округление]
 *     I --> M[Добавить миньян]
 *     K --> Q{Допустимое время?}
 *     L --> Q
 *     Q -->|Да| M
 *     Q -->|Нет| G
 *     M --> G
 *     G -->|Нет| N[Сортировка от поздних к ранним]
 *     N --> O[Фильтр интервалов: поздний сохраняется; при равенстве расчётный]
 *     O --> P[Хронологическое расписание]
 * ```
 */
require_once __DIR__ . '/schedule_config.php';

/**
 * @param array $calendar Календарные факты выбранного дня.
 * @return array Селекторы в порядке возрастания приоритета.
 */
function getScheduleSelectors(array $calendar): array
{
    if ($calendar['holidays']['isYomTov']) return ['default', 'yom_tov'];
    $weekday = (int) $calendar['weekday'];
    if ($weekday === 6) {
        return $calendar['shabbatMevarchim']
            ? ['default', 'shabbat', 'shabbat_mevarchim']
            : ['default', 'shabbat'];
    }
    return ['default', 'weekday', match ($weekday) {
        0 => 'sunday', 5 => 'friday', default => 'workdays'
    }];
}

/**
 * @param array $entries Плоский список разобранных записей INI.
 * @param array $selectors Применимые селекторы от общего к частному.
 * @return array По одной записи на пару section/id.
 */
function selectMinyanEntries(array $entries, array $selectors): array
{
    $selected = [];
    foreach ($selectors as $selector) {
        foreach ($entries as $entry) {
            if (in_array($selector, $entry['days'], true)) {
                $selected[$entry['section'] . '.' . $entry['id']] = $entry;
            }
        }
    }
    return array_values($selected);
}

/**
 * @param array $entry Разобранная запись INI.
 * @param DateTimeImmutable $date Дата для поиска в CSV.
 * @param array $zmanim Именованные галахические времена выбранного дня.
 * @param bool|null $fromCsv Признак фактического переопределения из CSV.
 * @return array Время [часы, минуты].
 */
function resolveMinyanTime(array $entry, DateTimeImmutable $date, array $zmanim, ?bool &$fromCsv = null): array
{
    $fromCsv = false;
    if ($entry['csv'] !== null) {
        $override = readScheduleOverride(__DIR__ . '/../' . $entry['csv'], $date);
        if ($override !== null) { $fromCsv = true; return $override; }
    }
    $time = $entry['time'];
    if ($time['type'] === 'fixed') return [$time['hour'], $time['minute']];
    if (!isset($zmanim[$time['name']])) {
        throw new InvalidArgumentException('Unknown zman: ' . $time['name']);
    }
    $result = DateTimeImmutable::createFromInterface($zmanim[$time['name']])
        ->modify($time['offset'] . ' minutes');
    return $entry['round'] === 'earlier' ? roundTimeDown($result) : roundTimeUp($result);
}

/**
 * @param array $minyanim Миньяны с minute, calculated и fromCsv.
 * @param int $minInterval Минимальный интервал в минутах; 0 отключает фильтр.
 * @return array Хронологический список без конфликтов.
 */
function filterMinyanim(array $minyanim, int $minInterval): array
{
    usort($minyanim, static fn($a, $b) =>
        ($b['minute'] <=> $a['minute']) ?: ($b['calculated'] <=> $a['calculated']));
    $result = array_values(array_filter($minyanim, static fn($m) => $m['fromCsv'] ?? false));
    foreach ($minyanim as $minyan) {
        if ($minyan['fromCsv'] ?? false) continue;
        foreach ($result as $kept) {
            if (abs($kept['minute'] - $minyan['minute']) < $minInterval) continue 2;
        }
        $result[] = $minyan;
    }
    usort($result, static fn($a, $b) => $a['minute'] <=> $b['minute']);
    return $result;
}

/**
 * Проверяет галахические границы для минхи и маарива.
 * Явное переопределение из CSV сохраняет приоритет.
 * @param array $entry Запись конфигурации.
 * @param array $time Время [часы, минуты].
 * @param array $calendar Календарные факты.
 * @param array $zmanim Времена выбранного дня.
 * @return bool Допустимость времени.
 */
function isMinyanTimeAllowed(array $entry, array $time, array $calendar, array $zmanim): bool
{
    if (!in_array($entry['section'], ['mincha', 'maariv'], true)) return true;
    if ($entry['csv'] !== null &&
        readScheduleOverride(__DIR__ . '/../' . $entry['csv'], $calendar['selectedDate']) !== null) return true;
    $minute = $time[0] * 60 + $time[1];
    if ($entry['section'] === 'mincha') {
        $limit = roundTimeDown($zmanim['sunset']);
        return $minute <= $limit[0] * 60 + $limit[1];
    }
    $holy = (int)$calendar['weekday'] === 6 || $calendar['holidays']['isYomTov'];
    $limit = roundTimeUp($zmanim[$holy ? 'tzais' : 'tzaisBaalHatanya']);
    return $minute >= $limit[0] * 60 + $limit[1];
}

/**
 * @param array $config Результат readMinyanConfig.
 * @param array $calendar Календарные факты, включая selectedDate.
 * @param array $zmanim Именованные времена выбранного дня.
 * @return array Миньяны: id, section, time, minute, calculated, fromCsv.
 */
function calculateMinyanim(array $config, array $calendar, array $zmanim): array
{
    $entries = selectMinyanEntries($config['entries'], getScheduleSelectors($calendar));
    $minyanim = [];
    foreach ($entries as $entry) {
        $time = resolveMinyanTime($entry, $calendar['selectedDate'], $zmanim, $fromCsv);
        if (!isMinyanTimeAllowed($entry, $time, $calendar, $zmanim)) continue;
        $minyanim[] = [
            'id' => $entry['id'], 'section' => $entry['section'], 'time' => $time,
            'minute' => $time[0] * 60 + $time[1],
            'calculated' => $entry['time']['type'] === 'zman',
            'fromCsv' => $fromCsv,
        ];
    }
    return filterMinyanim($minyanim, $config['min_interval']);
}

function readScheduleOverride(
    string $filename,
    DateTimeImmutable $date
): ?array {
    $handle = @fopen($filename, 'r');
    if ($handle === false) {
        return null;
    }
    try {
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            if (count($row) !== 4) {
                continue;
            }
            [$day, $month, $year, $time] = $row;
            // Match the complete date to prevent annual recurrence.
            if ($day != $date->format('j') ||
                $month != $date->format('n') ||
                $year != $date->format('Y')) {
                continue;
            }
            if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($time), $matches)) {
                return [(int) $matches[1], (int) $matches[2]];
            }
        }
        return null;
    } finally {
        fclose($handle);
    }
}

function getPrayerSchedule(array $calendar, array $zmanim): array
{
    $weekday = $calendar['weekday'];
    $date = $calendar['selectedDate'];
    $config = readMinyanConfig(__DIR__ . '/../config/minyanim.ini');
    $minyanim = calculateMinyanim($config, $calendar, $zmanim['selected']);
    $kabbalatShabbat = null;
    $canShowKabbalatShabbat = $weekday !== 6;
    for ($day = $date; $canShowKabbalatShabbat && $day <= $calendar['fridayDate']; $day = $day->modify('+1 day')) {
        if (getHolidayFlags(getJewishDate($day), (int) $day->format('w'))['isYomTov']) {
            $canShowKabbalatShabbat = false;
        }
    }
    if ($canShowKabbalatShabbat) {
        $kabbalatShabbat = roundTimeDown(DateTimeImmutable::createFromInterface($zmanim['friday']['candleLighting'])->modify('+1 hour'));
    }
    $schedule = array_fill_keys(['shacharit1','shacharit2','shacharit3','shacharit4','shacharit5','tehillim','minchaGedola','minchaKetana','maarivFirst','maarivMiddle','maarivLast'], null);
    foreach ($minyanim as $entry) $schedule[$entry['id']] = $entry['time'];
    $schedule['minyanim'] = $minyanim;
    $schedule['firstMaarivTime'] = getFirstMinyanTime($minyanim, 'maariv');
    $schedule['kabbalatShabbat'] = $kabbalatShabbat;
    $schedule['shacharitShabbat'] = getFirstMinyanTime(calculateMinyanim($config, getCalendarData($calendar['shabbatDate']), $zmanim['shabbat']), 'shacharit');
    $schedule['shacharitYomTov'] = getFirstMinyanTime(calculateMinyanim($config, getCalendarData($calendar['nextDate']), getDailyZmanim($calendar['nextDate'])), 'shacharit');
    return $schedule;
}

/**
 * @param array $minyanim Хронологический список после фильтрации.
 * @param string $section Категория молитвы.
 * @return array|null Время первого миньяна либо null.
 */
function getFirstMinyanTime(array $minyanim, string $section): ?array
{
    foreach ($minyanim as $entry) {
        if ($entry['section'] === $section) return $entry['time'];
    }
    return null;
}
