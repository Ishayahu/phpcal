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
 * @return array Время [часы, минуты].
 */
function resolveMinyanTime(array $entry, DateTimeImmutable $date, array $zmanim): array
{
    if ($entry['csv'] !== null) {
        $override = readScheduleOverride(__DIR__ . '/../' . $entry['csv'], $date);
        if ($override !== null) return $override;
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
 * @param array $minyanim Миньяны с minute и calculated.
 * @param int $minInterval Минимальный интервал в минутах; 0 отключает фильтр.
 * @return array Хронологический список без конфликтов.
 */
function filterMinyanim(array $minyanim, int $minInterval): array
{
    usort($minyanim, static fn($a, $b) =>
        ($b['minute'] <=> $a['minute']) ?: ($b['calculated'] <=> $a['calculated']));
    $result = [];
    $lastMinute = null;
    foreach ($minyanim as $minyan) {
        if ($lastMinute !== null && $lastMinute - $minyan['minute'] < $minInterval) continue;
        $result[] = $minyan;
        $lastMinute = $minyan['minute'];
    }
    return array_reverse($result);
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
 * @return array Миньяны: id, section, time, minute, calculated.
 */
function calculateMinyanim(array $config, array $calendar, array $zmanim): array
{
    $entries = selectMinyanEntries($config['entries'], getScheduleSelectors($calendar));
    $minyanim = [];
    foreach ($entries as $entry) {
        $time = resolveMinyanTime($entry, $calendar['selectedDate'], $zmanim);
        if (!isMinyanTimeAllowed($entry, $time, $calendar, $zmanim)) continue;
        $minyanim[] = [
            'id' => $entry['id'], 'section' => $entry['section'], 'time' => $time,
            'minute' => $time[0] * 60 + $time[1],
            'calculated' => $entry['time']['type'] === 'zman',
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
    $shacharit1 = [7, 30];
    $shacharit2 = [8, 30];
    $shacharit3 = [9, 15];
    $shacharit4 = [10, 0];
    $shacharit5 = [11, 0];
    $tehillim = null;
    if ($weekday == 0) {
        $shacharit1 = [8, 0];
        $shacharit2 = [9, 0];
        $shacharit3 = null;
    }
    if ($weekday == 6) {
        $shacharit1 = null;
        $shacharit2 = null;
        $shacharit3 = null;
        $shacharit5 = null;
        if ($calendar['shabbatMevarchim']) {
            $tehillim = [8, 30];
            $shacharit4 = [10, 30];
        }
    }
    // Yom Tov has one morning minyan, even when it coincides with Shabbat.
    if ($calendar['holidays']['isYomTov']) {
        $shacharit1 = null;
        $shacharit2 = null;
        $shacharit3 = null;
        $shacharit4 = [10, 0];
        $shacharit5 = null;
        $tehillim = null;
    }
    // Round up so services never start before Baal Hatanya's calculated time.
    $minchaGedola = roundTimeUp($zmanim['selected']['minchaGedolaBaalHatanya']);
    $minchaKetana = readScheduleOverride(__DIR__ . '/../minha-dated.csv', $date);
    if ($minchaKetana === null) {
        $minchaKetana = roundTimeDown(DateTimeImmutable::createFromInterface($zmanim['selected']['sunset'])->modify('-20 minutes'));
    }
    $maarivFirst = readScheduleOverride(__DIR__ . '/../maariv-dated.csv', $date);
    if ($maarivFirst === null) {
        $maarivFirst = roundTimeUp($zmanim['selected']['tzaisBaalHatanya']);
        // Holy-day Maariv uses the same nightfall as the end of holiness,
        // even if another holy day follows. Explicit CSV times take priority.
        if ($weekday == 6 || $calendar['holidays']['isYomTov']) {
            $maarivFirst = roundTimeUp($zmanim['selected']['tzais']);
        }
    }
    // Preserve the ten-minute separation and omit late Maariv on Friday, Shabbat and Yom Tov.
    $maarivMiddle = [20, 0];
    $maarivLast = [22, 0];
    if ($weekday == 5 || $weekday == 6 || $calendar['holidays']['isYomTov']) {
        $maarivMiddle = null;
        $maarivLast = null;
    }
    if ($maarivFirst[0] * 60 + $maarivFirst[1] > 19 * 60 + 50) {
        $maarivMiddle = null;
    }
    if ($maarivFirst[0] >= 22 || ($maarivFirst[0] == 21 && $maarivFirst[1] >= 51)) {
        $maarivLast = null;
    }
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
    $shacharitShabbat = [10, 0];
    if ($calendar['upcomingShabbatMevarchim']) {
        $shacharitShabbat = [10, 30];
    }
    return [
        'shacharit1' => $shacharit1,
        'shacharit2' => $shacharit2,
        'shacharit3' => $shacharit3,
        'shacharit4' => $shacharit4,
        'shacharit5' => $shacharit5,
        'tehillim' => $tehillim,
        'minchaGedola' => $minchaGedola,
        'minchaKetana' => $minchaKetana,
        'maarivFirst' => $maarivFirst,
        'maarivMiddle' => $maarivMiddle,
        'maarivLast' => $maarivLast,
        'kabbalatShabbat' => $kabbalatShabbat,
        'shacharitShabbat' => $shacharitShabbat,
        'shacharitYomTov' => [10, 0],
    ];
}
