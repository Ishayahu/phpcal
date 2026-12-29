<?php

function formatTime(array | DateTimeInterface | null $time): ?string
{
    if ($time === null) {
        return null;
    }
    if ($time instanceof DateTimeInterface) {
        return $time->format('H:i');
    }
    return sprintf('%02d:%02d', $time[0], $time[1]);
}

function formatDate(array | DateTimeInterface $date, array $localNames): string
{
    if ($date instanceof DateTimeInterface) {
        $day = $date->format('j');
        $month = $localNames['gregorianMonths'][(int) $date->format('n')];
        $year = $date->format('Y');
    } else {
        $day = $date['day'];
        $month = $localNames['jewishMonths'][$date['monthName']];
        $year = $date['year'];
    }
    return "$day $month $year";
}

function formatMolad(array $molad, array $localNames): string
{
    $month = $localNames['jewishMonths'][$molad['monthName']];
    $weekday = $localNames['weekdays'][$molad['weekday'] % 7];
    $time = formatTime([$molad['hour'], $molad['minutes']]);
    $parts = $molad['parts'];
    $partsLabel = $localNames['Molad parts'];
    return "$month: $weekday, $time, $parts $partsLabel";
}

function formatTorahReading(array $ids, array $localNames): string
{
    $names = [];
    foreach ($ids as $id) {
        // Legacy tables also contain markers that are not displayed as readings.
        if (isset($localNames['torahReadings'][$id])) {
            $names[] = $localNames['torahReadings'][$id];
        }
    }
    return implode(', ', $names);
}
