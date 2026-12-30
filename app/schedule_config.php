<?php

function readMinyanConfig(string $path): array
{
    $config = parse_ini_file($path, true, INI_SCANNER_RAW);
    if ($config === false) {
        throw new RuntimeException('Cannot read minyan configuration');
    }
    $selectors = ['default', 'weekday', 'workdays', 'friday', 'sunday', 'shabbat', 'shabbat_mevarchim', 'yom_tov'];
    $interval = $config['rules']['min_interval'] ?? '0';
    if (!ctype_digit($interval) || (int)$interval > 1440) {
        throw new InvalidArgumentException('Invalid minimum interval');
    }
    $result = ['min_interval' => (int)$interval, 'entries' => []];
    foreach ($config as $section => $entries) {
        if ($section === 'rules') continue;
        if (!in_array($section, ['shacharit', 'tehillim', 'mincha', 'maariv', 'kabbalat_shabbat'], true)) {
            throw new InvalidArgumentException('Unknown schedule section: ' . $section);
        }
        foreach ($entries as $key => $value) {
            if (!preg_match('/^([a-z_,]+)\.([A-Za-z][A-Za-z0-9_]*)$/D', $key, $m)) {
                throw new InvalidArgumentException('Invalid schedule key: ' . $key);
            }
            $days = explode(',', $m[1]);
            if (array_diff($days, $selectors)) throw new InvalidArgumentException('Unknown day selector');
            $parts = array_map('trim', explode(',', $value));
            $round = $parts[1] ?? 'later';
            if (count($parts) > 2 || !in_array($round, ['earlier', 'later'], true)) {
                throw new InvalidArgumentException('Invalid rounding: ' . $key);
            }
            $sources = array_map('trim', explode('|', $parts[0]));
            $expression = array_pop($sources);
            $csv = $sources[0] ?? null;
            if (count($sources) > 1 || ($csv !== null && !preg_match('/^[A-Za-z0-9_-]+\.csv$/D', $csv))) {
                throw new InvalidArgumentException('Invalid CSV source');
            }
            if ($expression !== 'off' && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $expression)
                && !preg_match('/^[A-Za-z][A-Za-z0-9]*(?:\s*[+-]\s*[0-9]{1,3})?$/D', $expression)) {
                throw new InvalidArgumentException('Invalid time expression: ' . $key);
            }
            $result['entries'][$section][] = ['days' => $days, 'id' => $m[2], 'expression' => $expression, 'csv' => $csv, 'round' => $round];
        }
    }
    return $result;
}
