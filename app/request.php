<?php

function resolveSelectedDate(array $query): DateTimeImmutable
{
    if (!isset($query['date'])) {
        return new DateTimeImmutable('today');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $query['date']);
    // Reject invalid dates that PHP would otherwise normalize.
    if (DateTimeImmutable::getLastErrors()) {
        throw new ValueError('Invalid date');
    }
    return $date;
}

function resolveLanguage(array $request, array $server)
{
    // Explicit preference takes precedence; localisation owns the fallback.
    return $request['lang']
        ?? substr($server['HTTP_ACCEPT_LANGUAGE'] ?? '', 0, 2);
}
