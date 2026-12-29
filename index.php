<?php

require_once __DIR__ . '/app/request.php';
require_once __DIR__ . '/app/page.php';

// One Moscow clock snapshot for the whole request.
date_default_timezone_set('Europe/Moscow');
$now = new DateTimeImmutable('now');
try {
    $date = isset($_GET['date']) ? resolveSelectedDate($_GET) : $now->setTime(0, 0);
} catch (ValueError | TypeError $e) {
    http_response_code(400);
    exit('Invalid date. Expected YYYY-MM-DD.');
}

$lang = resolveLanguage($_GET, $_SERVER);
$lang = in_array($lang, ['ru', 'en', 'he'], true) ? $lang : 'ru';
$theme = ($_GET['theme'] ?? '') === 'classic' ? 'classic' : 'modern';

// Both visual modes consume the same data and semantic markup.
$page = buildCalendarPage($date, $now, $lang);
require __DIR__ . '/templates/calendar.php';
