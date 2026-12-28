<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PhpZmanim\Calendar\ComplexZmanimCalendar;
use PhpZmanim\Geo\GeoLocation;

function getMjccLocation(): GeoLocation
{
    // Preserve the existing calculation parameters during extraction.
    return new GeoLocation(
        "MJCC",
        55.790853,
        37.608302,
        0,
        "Europe/Moscow"
    );
}

function getZmanimCalendar(
    DateTimeImmutable $date
): ComplexZmanimCalendar {
    return new ComplexZmanimCalendar(
        getMjccLocation(),
        (int) $date->format('Y'),
        (int) $date->format('n'),
        (int) $date->format('j')
    );
}

function getDailyZmanim(DateTimeImmutable $date): array
{
    $calendar = getZmanimCalendar($date);

    // Keep the library's names and full precision so schedule rules can
    // choose the appropriate halachic method and rounding direction.
    return [
        'alosHashachar' => $calendar->alosHashachar,
        'sunrise' => $calendar->sunrise,
        'sofZmanShmaBaalHatanya' => $calendar->sofZmanShmaBaalHatanya,
        'chatzos' => $calendar->chatzos,
        'minchaGedolaBaalHatanya' => $calendar->minchaGedolaBaalHatanya,
        'sunset' => $calendar->sunset,
        'tzaisBaalHatanya' => $calendar->tzaisBaalHatanya,
        'candleLighting' => $calendar->candleLighting,
        'tzais' => $calendar->tzais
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
