<?php

// Сквозной пример:
// default.minchaKetana = minha-dated.csv | sunset - 20, earlier
/**
 * Читает INI и формирует плоский список записей.
 * @param string $path Путь к INI.
 * @return array Настройки min_interval и entries (section, days, id, time, csv, round).
 */
function readMinyanConfig(string $path): array
{
    // Читаем INI по секциям, сохраняя значения строками.
    $config = parse_ini_file($path, true, INI_SCANNER_RAW);
    if ($config === false) {
        throw new RuntimeException('Cannot read minyan configuration');
    }

    $selectors = [
        'default', 'weekday', 'workdays', 'friday',
        'sunday', 'shabbat', 'shabbat_mevarchim', 'yom_tov'
    ];
    $sections = [
        'shacharit', 'tehillim', 'mincha', 'maariv'
    ];

    // Интервал — целое число минут от 0 до 1440; 0 отключает ограничение.
    $interval = $config['rules']['min_interval'] ?? '0';
    if (!is_string($interval) || !ctype_digit($interval) || (int)$interval > 1440) {
        throw new InvalidArgumentException('Invalid minimum interval');
    }

    $result = ['min_interval' => (int)$interval, 'entries' => []];

    foreach ($config as $section => $entries) {
        // Обрабатываем только известные секции молитв, например mincha.
        if (!in_array($section, $sections, true)) {
            continue;
        }

        foreach ($entries as $key => $value) {
            // key = default.minchaKetana
            // value = minha-dated.csv | sunset - 20, earlier
            // Проверяем, что значение является строкой, а не массивом.
            if (!is_string($value)) {
                throw new InvalidArgumentException('Invalid schedule value: ' . $key);
            }

            // Разделяем ключ по точке: ['default', 'minchaKetana'].
            // Проверяем наличие ровно двух частей и непустого ID.
            $parts = explode('.', $key);
            if (count($parts) !== 2 || trim($parts[1]) === '') {
                throw new InvalidArgumentException('Invalid schedule key: ' . $key);
            }
            [$selectorsPart, $id] = array_map('trim', $parts);

            // selectorsPart = default; id = minchaKetana.
            // Разделяем селекторы по запятым: ['default'].
            // Проверяем, что все селекторы известны.
            $days = array_map('trim', explode(',', $selectorsPart));
            if (array_diff($days, $selectors)) {
                throw new InvalidArgumentException('Unknown day selector: ' . $key);
            }

            // Разделяем значение на источник времени и округление:
            // ['minha-dated.csv | sunset - 20', 'earlier'].
            // Допустимо не более двух частей; по умолчанию округляем вверх.
            $parts = array_map('trim', explode(',', $value));
            $round = $parts[1] ?? 'later';
            if (count($parts) > 2 || !in_array($round, ['earlier', 'later'], true)) {
                throw new InvalidArgumentException('Invalid rounding: ' . $key);
            }

            // Разделяем источник времени по вертикальной черте:
            // ['minha-dated.csv', 'sunset - 20'].
            // Допускается одно выражение или CSV с резервным выражением.
            $sources = array_map('trim', explode('|', $parts[0]));
            if (count($sources) > 2) {
                throw new InvalidArgumentException('Invalid time source: ' . $key);
            }
            $expression = array_pop($sources);
            $csv = $sources[0] ?? null;

            // CSV = minha-dated.csv; expression = sunset - 20.
            // Разрешаем только имя CSV-файла без пути к каталогу.
            if ($csv !== null &&
                ($csv !== basename($csv) ||
                 str_contains($csv, '\\') ||
                 !str_ends_with($csv, '.csv'))) {
                throw new InvalidArgumentException('Invalid CSV source: ' . $key);
            }

            // Сохраняем разобранную запись; вычисление времени выполняется отдельно.
            $result['entries'][] = [
                'section' => $section,
                'days' => $days,
                'id' => $id,
                'time' => parseMinyanTime($expression),
                'csv' => $csv,
                'round' => $round
            ];
        }
    }

    return $result;
}

/**
 * Разбирает фиксированное время или имя змана со смещением.
 * @param string $expression Выражение времени из INI.
 * @return array Тип fixed с hour/minute или zman с name/offset.
 */
function parseMinyanTime(string $expression): array
{
    // Фиксированное время, например 09:15, разбиваем на ['09', '15'].
    // Проверяем формат и диапазоны часов (0–23) и минут (0–59).
    if (str_contains($expression, ':')) {
        $parts = explode(':', $expression);
        if (count($parts) !== 2 ||
            !ctype_digit($parts[0]) ||
            !ctype_digit($parts[1]) ||
            strlen($parts[0]) > 2 ||
            strlen($parts[1]) !== 2 ||
            (int)$parts[0] > 23 ||
            (int)$parts[1] > 59) {
            throw new InvalidArgumentException('Invalid fixed time: ' . $expression);
        }
        return [
            'type' => 'fixed',
            'hour' => (int)$parts[0],
            'minute' => (int)$parts[1]
        ];
    }

    // Зман без смещения, например sunset, получает offset = 0.
    $zman = $expression;
    $offset = 0;

    // Для sunset - 20 разделяем выражение по минусу:
    // ['sunset', '20']; проверяем целое смещение до 1440 минут.
    // Знак определяет направление смещения: offset = -20.
    foreach (['+' => 1, '-' => -1] as $sign => $direction) {
        if (!str_contains($expression, $sign)) {
            continue;
        }
        $parts = array_map('trim', explode($sign, $expression));
        if (count($parts) !== 2 ||
            !ctype_digit($parts[1]) ||
            (int)$parts[1] > 1440) {
            throw new InvalidArgumentException('Invalid time offset: ' . $expression);
        }
        $zman = $parts[0];
        $offset = $direction * (int)$parts[1];
        break;
    }

    // Имя змана должно начинаться с буквы и содержать только буквы и цифры.
    // Наличие такого змана в расчётных данных проверяет модуль расписания.
    if (!ctype_alnum($zman) || !ctype_alpha($zman[0])) {
        throw new InvalidArgumentException('Invalid zman: ' . $expression);
    }

    // Для сквозного примера: type = zman, name = sunset, offset = -20.
    return [
        'type' => 'zman',
        'name' => $zman,
        'offset' => $offset
    ];
}
