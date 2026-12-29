<?php

require_once __DIR__ . '/../vendor-web/autoload.php';

use PhpZmanim\Zman;
use PhpZmanim\GeoLocation;

function getMjccLocation(): GeoLocation
{
    // Preserve the existing calculation parameters during extraction.
    return new GeoLocation(
        55.790853,
        37.608302,
        0,
        "Europe/Moscow",
        "MJCC"
    );
}

function getZmanimCalendar(
    DateTimeImmutable $date
): Zman {
    return new Zman(
        (int) $date->format('Y'),
        (int) $date->format('n'),
        (int) $date->format('j'),
        getMjccLocation()
    );
}

function getDailyZmanim(DateTimeImmutable $date): array
{
    $calendar = getZmanimCalendar($date);

    // Keep the library's names and full precision so schedule rules can
    // choose the appropriate halachic method and rounding direction.
    return [
        'alosHashachar' => $calendar->getAlos16Point1Degrees(),
        'sunrise' => $calendar->getSunrise(),
        'sofZmanShmaBaalHatanya' => $calendar->getSofZmanShmaBaalHatanya(),
        'chatzos' => $calendar->getChatzosHayom(),
        'minchaGedolaBaalHatanya' => $calendar->getMinchaGedolaBaalHatanya(),
        'sunset' => $calendar->getSunset(),
        'tzaisBaalHatanya' => $calendar->getTzaisBaalHatanya(),
        'candleLighting' => $calendar->getCandleLighting(),
        'tzais' => $calendar->getTzaisGeonim8Point5Degrees()
    ];
}

function roundTimeDown(DateTimeInterface $time): array
{
    // Deadlines must not be displayed later than the calculated time.
    return [(int) $time->format('H'), (int) $time->format('i')];
}

function roundTimeUp(DateTimeInterface $time): array
{
    // A prayer must not be scheduled before its earliest permitted time.
    $hour = (int) $time->format('H');
    $minute = (int) $time->format('i');

    if ((int) $time->format('s') > 0 || (int) $time->format('u') > 0) {
        $minute++;
    }
    if ($minute == 60) {
        $minute = 0;
        $hour++;
    }
    if ($hour == 24) {
        $hour = 0;
    }

    return [$hour, $minute];
}

/**
 * Calculate lighting time using the rule selected by calendar.php.
 *
 * ```mermaid
 * flowchart TD
 *     A["Calendar data"] --> B{"Data is null?"}
 *     B -->|Yes| C["Return null"]
 *     B -->|No| D["Get daily zmanim for lighting date"]
 *     D --> E{"afterTzais?"}
 *     E -->|Yes| F["Round tzais up"]
 *     E -->|No| G["Round candleLighting down"]
 *     F --> H["Return date and time"]
 *     G --> H
 * ```
 */
function getCandleLightingTime(?array $data): ?array
{
    if ($data === null) {
        return null;
    }

    $zmanim = getDailyZmanim($data['date']);
    $time = roundTimeDown($zmanim['candleLighting']);

    if ($data['afterTzais']) {
        $time = roundTimeUp($zmanim['tzais']);
    }

    return [
        'date' => $data['date'],
        'time' => $time
    ];
}

/**
 * Shabbat and Yom Tov use the same end-time calculation.
 *
 * ```mermaid
 * flowchart TD
 *     A["End date"] --> B{"Date is null?"}
 *     B -->|Yes| C["Return null"]
 *     B -->|No| D["Get daily zmanim"]
 *     D --> E["Return tzais rounded up"]
 * ```
 */
function getKodeshEndTime(?DateTimeImmutable $date): ?array
{
    if ($date === null) {
        return null;
    }

    $zmanim = getDailyZmanim($date);

    return roundTimeUp($zmanim['tzais']);
}
