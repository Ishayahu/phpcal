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
