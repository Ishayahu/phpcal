<html>
<head>
    <title> MJCC </title>
    <!--        <link rel="icon" href="old/logo-header.png" type="image/x-icon">-->
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="description" content="Free PHP Luach">
    <meta name="keywords" content="Free, Luach, PHP, code, Luach PHP, jewish calendar, hebrew calendar, jüdischer Kalender">
    <meta http-equiv="refresh" content="3600">
    <meta http-equiv="Cache-Control" content="no-cache">
    <link rel="stylesheet" type="text/css" href="/css/board3v3.css">
    <script language="JavaScript" src="prevnext.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">
</head>
<body>
    <?php

    // для заблюривания прошедшего времени
    $timers = array();
    function computeDiff($t){
        $h = $t->format("H");
        $m = $t->format("i");
        $currh = date('H');
        $currm = date('i');
        $diff = ($h-$currh)*60+($m-$currm);
        if ($diff>0)
            return $diff;
        else
            return 0;
    }
    function computeDiff2($h, $m){
        $currh = date('H');
        $currm = date('i');
        $diff = ($h-$currh)*60+($m-$currm);
        if ($diff>0)
            return $diff;
        else
            return 0;
    }
    function getTimeDifference($time1, $time2) {
        // Переводим оба времени в минуты от начала суток
        $minutes1 = $time1[0] * 60 + $time1[1];
        $minutes2 = $time2[0] * 60 + $time2[1];

        // Находим абсолютную разницу
        return abs($minutes1 - $minutes2);
    }
    date_default_timezone_set('Europe/Moscow');
    $timezone = date_default_timezone_get();
    $currh = date('H');
    $currm = date('i');
    print "<!-- $currh: $currm -->";
    print "<!-- $timezone -->";

    // https://github.com/zachweix/PhpZmanim
    require 'vendor/autoload.php';
    use PhpZmanim\Zmanim;
    use PhpZmanim\Calendar\ComplexZmanimCalendar;
    use PhpZmanim\Geo\GeoLocation;
    // $geoLocation = new GeoLocation("MJCC", 55.790853, 37.608302, 186, "Europe/Moscow");
    $geoLocation = new GeoLocation("MJCC", 55.790853, 37.608302, 0, "Europe/Moscow");
//    $today = new DateTime('NOW');
    //        $today = new DateTime('18-06-2022');
    $tomorrow = new DateTime('tomorrow');
    $gregorianMonthCT = date("n");
    $gregorianDayCT = date("j");
    $gregorianYearCT = date("Y");
    if(isset($_GET['day'])) $gregorianDayCT = $_GET['day'];
    if(isset($_GET['month'])) $gregorianMonthCT = $_GET['month'];
    if(isset($_GET['year'])) $gregorianYearCT = $_GET['year'];
    $day = $gregorianDayCT;
    $month = $gregorianMonthCT;
    $year = $gregorianYearCT;
    $today = new DateTime("$year-$month-$day");

    $d = DateTime::createFromFormat('d-m-Y', "$gregorianDayCT-$gregorianMonthCT-$gregorianYearCT");
    if ($d === false) {
        $gregorianDayWeekCT = date("w");
    } else {
        $custom_timestamp = $d->getTimestamp();
        $gregorianDayWeekCT = date("w", $custom_timestamp);
    }
    $today_is_shabbat = $gregorianDayWeekCT==6;
    $today_is_erev_shabbat = $gregorianDayWeekCT==5;


    $localNames = array(

        'Shacharit' => 'Шахарит',
        'Mincha Gdola' => 'Минха гдола',
        'Mincha' => 'Минха',
        'Mincha before sunset' => 'Минха перед шкией',
        'Maariv at nightfall' => 'Маарив самый ранний',
        'Maariv' => 'Маарив',
        'Dawn' => 'Рассвет',
        'Sunrise' => 'Восход солнца',
        'Latest shema' => 'Конец чтения Шма',
        'Midday' => 'Полдень',
        'Sunset' => 'Заход солнца',
        'Nightfall' => 'Выход звёзд',
        'Candle lighting' => 'Зажигание свечей',
        'Shabbat ends' => 'Выход шаббата',
        'Yom tov ends' => 'Выход йом това',
        'Kabbalat shabbat' => 'Кабалат шаббат',
        'Shacharit shabbat' => 'Шахарит в шаббат',
        'Shacharit yom tov' => 'Шахарит в йом тов',
        'Adv1' => 'Урок хасидута от главного раввина России р. Берл Лазара в шабат',
        'Adv2' => 'Урок по Таньи от главного раввина России р. Берл Лазара в воскресенье',
        'Adv3' => 'Урок Талмуда по будням с р.&nbsp;Марзелем',
        'Dedic' => 'В память р. Исроэль Рэфоэля сына р. Арье Зеева',
    );




    print "\n<!-- dayweek: $gregorianDayWeekCT -->\n";
    $tomorrowGregorianMonthCT = $tomorrow->format("n");
    $tomorrowGregorianDayCT = $tomorrow->format("j");
    $tomorrowGregorianYearCT = $tomorrow->format("Y");
//    $day = date("j");
//    $month = date("n");
//    $year = date("Y");
//    if(isset($_GET['day'])) $day = $_GET['day'];
//    if(isset($_GET['month'])) $month = $_GET['month'];
//    if(isset($_GET['year'])) $year = $_GET['year'];
//    if(isset($_GET['weekday'])) $gregorianDayWeekCT = $_GET['weekday'];
//    $gregorianMonthCT = $month;
//    $gregorianDayCT = $day;
//    $gregorianYearCT = $year;


    require "molad.php";
    $shabesMevorkhim = molad([$gregorianYearCT, $gregorianMonthCT, $gregorianDayCT]);
    //        $gregorianMonthCT = '7';
    //        $gregorianDayCT = '16';
    //        $gregorianYearCT = '2022';
    ////        $gregorianDayWeekCT = "2";
    //            $day = $gregorianDayCT;
    //            $month = $gregorianMonthCT;
    //            $year = $gregorianYearCT;

    $complexZmanimCalendar = new ComplexZmanimCalendar($geoLocation, $gregorianYearCT, $gregorianMonthCT, $gregorianDayCT);
    //        $complexZmanimCalendar = new ComplexZmanimCalendar($geoLocation, date("Y"), date("n"), date("j"));
    //        $complexZmanimCalendar = new ComplexZmanimCalendar($geoLocation, '2022', '04', '15');
    // $complexZmanimCalendar->setCalculatorType("Noaa");
    echo "<!-- СМ тут: восход, конце Шма Танья/Гра-->\n";
    echo "<!-- ". $complexZmanimCalendar->sunrise . "-->\n";

    echo "<!-- ". $complexZmanimCalendar->sofZmanShmaBaalHatanya . "-->\n";
    echo "<!-- ". $complexZmanimCalendar->sofZmanShmaGra . "-->\n";


    error_reporting(E_ALL);
    include("torah.inc");
    //        include("dst.inc");
    //        include("custom.inc");
    include("locations.inc");
    include("times.inc");
    //        include("zmanim3.inc");

    //include("dafyomi.inc");
    //include("mishnayomit.inc");
    include("holiday.inc");
    function isDiaspora() {
        return true;
    }
    function isLeap($year){
        return date("L", mktime(0,0,0, 7,7, $year));
    }
    function isJewishLeapYear($year) {
        if ($year % 19 == 0 || $year % 19 == 3 || $year % 19 == 6 ||
            $year % 19 == 8 || $year % 19 == 11 || $year % 19 == 14 ||
            $year % 19 == 17)
            return true;
        else
            return false;
    }
    function getJewishMonthName($jewishMonth, $jewishYear) {
        $jewishMonthNamesLeap = array("Tishri", "Heshvan", "Kislev", "Tevet",
            "Shevat", "AdarI", "AdarII", "Nisan",
            "Iyyar", "Sivan", "Tammuz", "Av", "Elul");
        $jewishMonthNamesNonLeap = array("Tishri", "Heshvan", "Kislev", "Tevet",
            "Shevat", "Adar", "Adar", "Nisan",
            "Iyyar", "Sivan", "Tammuz", "Av", "Elul");
        if (isJewishLeapYear($jewishYear))
            return $jewishMonthNamesLeap[$jewishMonth-1];
        else
            return $jewishMonthNamesNonLeap[$jewishMonth-1];
    }
    // Если в запросе указана дата - показываем. Если нет - актуальную.
    // TODO зачем?
    /*if (isSet($_REQUEST["jahr"]) && isSet($_REQUEST["Monate"])) {
        $jahr = $_REQUEST["jahr"];
        $monat = $_REQUEST["Monate"];
        $carentday = date("j");
    } else {
        $monat = date("n");
        $jahr = date("Y");
        $carentday = date("j");
    }*/
    // то же для локации
    if (isSet($_REQUEST["activelocation"])) {
        $activelocation = $_REQUEST["activelocation"];
    } else {
        $activelocation = "Moskau";
    }
    // Перевод названий еврейских месяцев с английского на русский.
    $heMonth = array ( 'Tishri' => 'Тишрея', 'Heshvan' => 'Хешвана', 'Kislev' => 'Кислева', 'Tevet' => 'Тевета', 'Shevat' => 'Швата', 'Adar' => 'Адара', 'AdarI' => 'Адара 1-го', 'AdarII' => 'Адара 2-го', 'Nisan' => 'Нисана', 'Iyyar' => 'Ияра', 'Sivan' => 'Сивана', 'Tammuz' => 'Тамуза', 'Av' => 'Ава', 'Elul' => 'Элула');
    $ruMonth = array ( 'January' => 'Январь','February' => 'Февраль', 'March' => 'Март', 'April' => 'Апрель', 'May' => 'Май', 'June' => 'Июнь', 'July' => 'Июль', 'August' => 'Август', 'September' => 'Сентябрь', 'October' => 'Октябрь', 'November' => 'Ноябрь', 'December' => 'Декабрь');


    // Названия грегорианских месяцев
    $gregorianMonthNames = array("Января", "Февраля", "Марта", "Апреля",
        "Мая", "Июня", "Июля", "Августа", "Сентября",
        "Октября", "Ноября", "Декабря");
    // Названия дней недели
    $dw = array( '0'=>'воскресенье', '1'=>'понедельник', '2'=>'вторник', '3'=>'среда', '4'=>'четверг', '5'=>'пятница', '6'=>'суббота');



    $jdNumberCT = gregoriantojd($gregorianMonthCT,$gregorianDayCT,$gregorianYearCT);
    $jewishDateCT = jdtojewish($jdNumberCT);
    list($jewishMonthCT, $jewishDayCT, $jewishYearCT) = explode('/', $jewishDateCT);
    // jewish tomorrow date
    $tomorrowJdNumberCT = gregoriantojd($tomorrowGregorianMonthCT,$tomorrowGregorianDayCT,$tomorrowGregorianYearCT);
    $tomorrowJewishDateCT = jdtojewish($tomorrowJdNumberCT);
    list($tomorrowJewishMonthCT, $tomorrowJewishDayCT, $tomorrowJewishYearCT) = explode('/', $tomorrowJewishDateCT);
    // Torah section on this week and motzei shabbat
    $location = searchLocation($activelocation);
    $elevation = $location[3];
    $timeStringSb;
    // дней до шабата
    $dif = 6 - $gregorianDayWeekCT;
    //        $daysInMonth = cal_days_in_month(CAL_JEWISH, $jewishMonthCT, $jewishYearCT);
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $gregorianMonthCT, $gregorianYearCT);
    $jewishDateSbDay = $jewishDayCT + $dif;

    // Получаем дату шабата и время его конца
    // ЕСЛИ СЕГОДНЯ ШАБАТ
    if($gregorianDayWeekCT == 6) {

        $torasections = getTorahSections($jewishMonthCT, $jewishDayCT, $jewishYearCT);
        echo "<!-- TORAH: 6: -->";
        echo "<!-- TORAH: 6: $torasections -->";
        $timeSb = GetSunsetDegreesBelowHorizon($gregorianMonthCT,$gregorianDayCT,$gregorianYearCT,
            8.55,
            $location[0], $location[1], $location[2], $elevation);
        //if($gregorianMonthCT>3 && $gregorianMonthCT<11)
        //  $timeSb = AddMinutes($timeSb, 60);
        $timeStringSb = FormatTime($timeSb);
        $dateSbMonth = $gregorianMonthCT;
        $dateSbDay = $gregorianDayCT;
        $dateSbYear = $gregorianYearCT;
    } else {
        // если ближайший шабат в этом месяце
        if(checkdate($gregorianMonthCT, $gregorianDayCT+$dif, $gregorianYearCT) != false){
            $jdNumberSB = gregoriantojd($gregorianMonthCT,$gregorianDayCT+$dif,$gregorianYearCT);
            $jewishDateSB = jdtojewish($jdNumberSB);
            list($jewishMonthSB, $jewishDaySB, $jewishYearSB) = explode('/', $jewishDateSB);
            $torasections = getTorahSections($jewishMonthSB, $jewishDaySB, $jewishYearSB);
            echo "<!-- TORAH: 6-1:  -->";
            echo "<!-- TORAH: 6-1: $torasections -->";
            $timeSb = GetSunsetDegreesBelowHorizon($gregorianMonthCT,$gregorianDayCT+$dif,$gregorianYearCT,
                8.55,
                $location[0], $location[1], $location[2], $elevation);
            //if($gregorianMonthCT>3 && $gregorianMonthCT<11)
            //  $timeSb = AddMinutes($timeSb, 60);
            $timeStringSb = FormatTime($timeSb);
            $dateSbMonth = $gregorianMonthCT;
            $dateSbDay = $gregorianDayCT+$dif;
            $dateSbYear = $gregorianYearCT;
            // если ближайший шабат в след. месяце
        } elseif(checkdate($gregorianMonthCT + 1, ($gregorianDayCT+$dif) - $daysInMonth, $gregorianYearCT) != false){
            $jdNumberSB = gregoriantojd($gregorianMonthCT + 1, ($gregorianDayCT+$dif) - $daysInMonth, $gregorianYearCT);
            $jewishDateSB = jdtojewish($jdNumberSB);
            list($jewishMonthSB, $jewishDaySB, $jewishYearSB) = explode('/', $jewishDateSB);
            $torasections = getTorahSections($jewishMonthSB, $jewishDaySB, $jewishYearSB);
    //                $torasections = getTorahSections($jewishMonthSB, 4, $jewishYearSB);
            echo "<!-- TORAH: 6-2: " . ($gregorianMonthCT + 1) .", $gregorianDayCT + $dif - $daysInMonth, ". $gregorianYearCT ." -->";
            echo "<!-- TORAH: 6-2: $torasections -->";
            $timeSb = GetSunsetDegreesBelowHorizon($gregorianMonthCT + 1, ($gregorianDayCT+$dif) - $daysInMonth, $gregorianYearCT,
                8.55,
                $location[0], $location[1], $location[2], $elevation);
            //if(($gregorianMonthCT + 1)>3 && ($gregorianMonthCT + 1)<11) //only summer time
            //  $timeSb = AddMinutes($timeSb, 60);
            $timeStringSb = FormatTime($timeSb);
            $dateSbMonth = $gregorianMonthCT + 1;
            $dateSbDay = ($gregorianDayCT+$dif) - $daysInMonth;
            $dateSbYear = $gregorianYearCT;
            // если ближайший шабат в след. году
        } elseif(checkdate(1, ($gregorianDayCT+$dif) - $daysInMonth, $gregorianYearCT + 1) != false) {
            $jdNumberSB = gregoriantojd(1, ($gregorianDayCT+$dif) - $daysInMonth, $gregorianYearCT + 1);
            $jewishDateSB = jdtojewish($jdNumberSB);
            list($jewishMonthSB, $jewishDaySB, $jewishYearSB) = explode('/', $jewishDateSB);

            $torasections = getTorahSections($jewishMonthSB, $jewishDaySB, $jewishYearSB);
            echo "<!-- TORAH: 6-3:  -->";
            echo "<!-- TORAH: 6-3: $torasections -->";
            $timeSb = GetSunsetDegreesBelowHorizon(1, ($gregorianDayCT+$dif) - $daysInMonth, $gregorianYearCT + 1,
                8.55,
                $location[0], $location[1], $location[2], $elevation);

            $timeStringSb = FormatTime($timeSb);
            $dateSbMonth = 1;
            $dateSbDay = ($gregorianDayCT+$dif) - $daysInMonth;
            $dateSbYear = $gregorianYearCT + 1;

        }
    }

    // Дата пятницы и время начала шабата
    $difF = 5 - $gregorianDayWeekCT;
    // ???? Почему не просто == 5? иначе на шабате это тоже будет срабатывать
    if($gregorianDayWeekCT == 5){
        $timeC = GetSunset($gregorianMonthCT,$gregorianDayCT,$gregorianYearCT,
            $location[0], $location[1], $location[2], $elevation);
        //if($gregorianMonthCT>3 && $gregorianMonthCT<11)
        //$timeC = AddMinutes($timeC, 60);
        $timeC = SubtractMinutes($timeC, 18); // 18 minutes before sunset
        $timeStringC = FormatTime($timeC);
        $dateFrMonth = $gregorianMonthCT;
        $dateFrDay = $gregorianDayCT;
        $dateFrYear = $gregorianYearCT;
    } else {
        if(checkdate($gregorianMonthCT, $gregorianDayCT+$difF, $gregorianYearCT) != false){
            $timeC = GetSunset($gregorianMonthCT,$gregorianDayCT+$difF,$gregorianYearCT,
                $location[0], $location[1], $location[2], $elevation);
            //if($gregorianMonthCT>3 && $gregorianMonthCT<11)
            //$timeC = AddMinutes($timeC, 60);
            $timeC = SubtractMinutes($timeC, 18); // 18 minutes before sunset
            $timeStringC = FormatTime($timeC);
            $dateFrMonth = $gregorianMonthCT;
            $dateFrDay = $gregorianDayCT+$difF;
            $dateFrYear = $gregorianYearCT;
        } elseif(checkdate($gregorianMonthCT + 1, ($gregorianDayCT+$difF) - $daysInMonth, $gregorianYearCT) != false) {
            $timeC = GetSunset($gregorianMonthCT + 1, ($gregorianDayCT+$difF) - $daysInMonth, $gregorianYearCT,
                $location[0], $location[1], $location[2], $elevation);
            //if(($gregorianMonthCT + 1)>3 && ($gregorianMonthCT + 1)<11)
            //$timeC = AddMinutes($timeC, 60);
            $timeC = SubtractMinutes($timeC, 18); // 18 minutes before sunset
            $timeStringC = FormatTime($timeC);
            $dateFrMonth = $gregorianMonthCT + 1;
            $dateFrDay = ($gregorianDayCT+$difF) - $daysInMonth;
            $dateFrYear = $gregorianYearCT;
        } elseif(checkdate(1, ($gregorianDayCT+$difF) - $daysInMonth, $gregorianYearCT + 1) != false) {
            $timeC = GetSunset(1, ($gregorianDayCT+$difF) - $daysInMonth, $gregorianYearCT + 1,
                $location[0], $location[1], $location[2], $elevation);
            $timeC = SubtractMinutes($timeC, 18); // 18 minutes before sunset
            $timeStringC = FormatTime($timeC);
            $dateFrMonth = 1;
            $dateFrDay = ($gregorianDayCT+$difF) - $daysInMonth;
            $dateFrYear = $gregorianYearCT + 1;
        }
    }
    echo "<!-- FRIDAY: $dateFrDay / $dateFrMonth / $dateFrYear-->\n";
    echo "<!-- SHABAT: $dateSbDay / $dateSbMonth / $dateSbYear -->\n";
    echo "<!-- jewishDateCT: $jewishDateCT -->\n";

    $fridayComplexZmanimCalendar = new ComplexZmanimCalendar($geoLocation, $dateFrYear, $dateFrMonth, $dateFrDay);
    $shabatComplexZmanimCalendar = new ComplexZmanimCalendar($geoLocation, $dateSbYear, $dateSbMonth, $dateSbDay);
    $jewishMonthCTName = getJewishMonthName($jewishMonthCT, $jewishYearCT);
    $tomorrowJewishMonthCTName = getJewishMonthName($tomorrowJewishMonthCT, $tomorrowJewishYearCT);

    //Если сегодня канун праздника, праздник или последний день праздника:
    $erevYomTov = false;
    $holAmoed = false;
    $firstDayOfYomTov = false;
    $secondDayOfYomTov = false;
    $lastDayOfYomTov = false;
    $firstDayCandleLigtning = false;
    $secondDayCandleLigtning = false;
    $mozeiYomTov = false;
    // TODO Шабат агодоль добавить
    if(
        ($jewishDayCT==14 && $jewishMonthCTName=='Nisan') ||
        ($jewishDayCT==20 && $jewishMonthCTName=='Nisan') ||
        ($jewishDayCT==14 && $jewishMonthCTName=='Tishri')
    //            ($jewishDayCT==3 && $jewishMonthCTName=='Tishri') ||
    //            ($jewishDayCT==10 && $jewishMonthCTName=='Tevet') ||
    //            ($jewishDayCT==17 && $jewishMonthCTName=='Tammuz') ||
    //            ($jewishDayCT==9 && $jewishMonthCTName=='Av')
    ){
        $erevYomTov=true;
        $firstDayCandleLigtning = new ComplexZmanimCalendar($geoLocation, $year, $month, $day);
    }
    // TODO тут надо учесть вариант шабата после йом-това. но это потом
    if(
        ($jewishDayCT==16 && $jewishMonthCTName=='Nisan') ||
        ($jewishDayCT==16 && $jewishMonthCTName=='Tishri')
    //            ($jewishDayCT==3 && $jewishMonthCTName=='Tishri') ||
    //            ($jewishDayCT==10 && $jewishMonthCTName=='Tevet') ||
    //            ($jewishDayCT==17 && $jewishMonthCTName=='Tammuz') ||
    //            ($jewishDayCT==9 && $jewishMonthCTName=='Av')
    ){
        $mozeiYomTov=true;
        $mozeiYomTovTime = new ComplexZmanimCalendar($geoLocation, $year, $month, $day);
    }
    if(($jewishDayCT==21 && $jewishMonthCTName=='Nisan')){
        $firstDayOfYomTov = true;
    }

    if(
        ($jewishDayCT==15 && $jewishMonthCTName=='Nisan') ||
        ($jewishDayCT==21 && $jewishMonthCTName=='Nisan') ||
        ($jewishDayCT==15 && $jewishMonthCTName=='Tishri')
    //            ($jewishDayCT==3 && $jewishMonthCTName=='Tishri') ||
    //            ($jewishDayCT==10 && $jewishMonthCTName=='Tevet') ||
    //            ($jewishDayCT==17 && $jewishMonthCTName=='Tammuz') ||
    //            ($jewishDayCT==9 && $jewishMonthCTName=='Av')
    ){
        $secondDayOfYomTov=true;
        $secondDayCandleLigtning = new ComplexZmanimCalendar($geoLocation, $year, $month, $day);
    }
    if(
        ($jewishDayCT==22 && $jewishMonthCTName=='Nisan') ||
        ($jewishDayCT==23 && $jewishMonthCTName=='Tishri')
    //            ($jewishDayCT==3 && $jewishMonthCTName=='Tishri') ||
    //            ($jewishDayCT==10 && $jewishMonthCTName=='Tevet') ||
    //            ($jewishDayCT==17 && $jewishMonthCTName=='Tammuz') ||
    //            ($jewishDayCT==9 && $jewishMonthCTName=='Av')
    ){
        $lastDayOfYomTov=true;
    }
    if(
        ($jewishMonthCTName=='Nisan' && ($jewishDayCT>15 && $jewishDayCT<21)) ||
        ($jewishMonthCTName=='Tishri' && ($jewishDayCT>15 && $jewishDayCT<21))
    //            ($jewishDayCT==14 && $jewishMonthCTName=='Tishri')
    //            ($jewishDayCT==3 && $jewishMonthCTName=='Tishri') ||
    //            ($jewishDayCT==10 && $jewishMonthCTName=='Tevet') ||
    //            ($jewishDayCT==17 && $jewishMonthCTName=='Tammuz') ||
    //            ($jewishDayCT==9 && $jewishMonthCTName=='Av')
    ){
        $holAmoed=true;
    }
    $today_is_yom_tov = $firstDayOfYomTov || $secondDayOfYomTov || $lastDayOfYomTov;

    // Функция принимает именно массив: час, минута
    $sunrise = [$complexZmanimCalendar->sunrise->format("H"), $complexZmanimCalendar->sunrise->format("i")];
    $sunset = [$complexZmanimCalendar->sunset->format("H"), $complexZmanimCalendar->sunset->format("i")];


    // Зимой три маарива, летом - три минхи
    // TODO надо будет автоматом переходить, пока не ясно когда
    $leto = true;

    // Если маарив начинается после 17:40 - то нет маарива в 18

    $maarivPossibleTime = GetSunsetDegreesBelowHorizon($month, $day, $year, 6, $location[0], $location[1], $location[2], $elevation);
    $h = $complexZmanimCalendar->tzaisBaalHatanya->format("H");
    $m = $complexZmanimCalendar->tzaisBaalHatanya->format("i");

    if($maarivPossibleTime[0] > $h || ($maarivPossibleTime[0] == $h && $maarivPossibleTime[1] > $m)){
        $firstMaarivTime = $maarivPossibleTime;
    }else{
        $firstMaarivTime = [intval($h), intval($m)];
    }
    if (($firstMaarivTime[0]==17 && $firstMaarivTime[1]>40)|| $firstMaarivTime[0]>17){
        $maariv18 = false;
    }else{
        $maariv18 = true;
    }
    // Шия сказал 2025-11-18
    $maariv18 = false;




    $tishaBeAv=false;
    $tzom=false;
    echo "<!-- HE DAY:MONTH $jewishDayCT / $jewishMonthCTName -->";
    if (($jewishDayCT==9 && $jewishMonthCTName=='Av' && $gregorianDayWeekCT!=6)||
        ($jewishDayCT==10 && $jewishMonthCTName=='Av' && $gregorianDayWeekCT==0)
    ){
        $tishaBeAv=true;
    }
    // "Tishri", "Heshvan", "Kislev", "Tevet", "Shevat", "AdarI", "AdarII", "Nisan", "Iyyar", "Sivan", "Tammuz", "Av", "Elul"
    if(
        ($jewishDayCT==13 && $jewishMonthCTName=='AdarII') ||
        ($jewishDayCT==13 && $jewishMonthCTName=='Adar') ||
        ($jewishDayCT==3 && $jewishMonthCTName=='Tishri') ||
        ($jewishDayCT==10 && $jewishMonthCTName=='Tevet') ||
        ($jewishDayCT==17 && $jewishMonthCTName=='Tammuz' && $gregorianDayWeekCT!=6) ||
        ($jewishDayCT==18 && $jewishMonthCTName=='Tammuz' && $gregorianDayWeekCT==0) ||
        ($jewishDayCT==9 && $jewishMonthCTName=='Av' && $gregorianDayWeekCT!=6) ||
        ($jewishDayCT==10 && $jewishMonthCTName=='Av' && $gregorianDayWeekCT==0)
    ){
        $tzom=true;
    }


    // my debugs
    $roshChodeshDebug = false;



    // ищем дату смены вставки на летнюю
    $firstDayOfNewYear = DateTime::createFromFormat('n/j/Y',jdtogregorian(jewishtojd(1,1,$jewishYearCT+1)))->setTime(0,0,0,0);
    $firstDayAfterPesakh = DateTime::createFromFormat('n/j/Y',jdtogregorian(jewishtojd(8,23,$jewishYearCT)))->setTime(0,0,0,0);
    $firstDayOfPesakh = jewishtojd(8,15,$jewishYearCT);
    $firstDayOfPesakh = jdtogregorian($firstDayOfPesakh);
    $firstDayOfPesakh = DateTime::createFromFormat('n/j/Y', $firstDayOfPesakh)->setTime(0,0,0,0);
    $secondDayOfPesakh = jewishtojd(8,16,$jewishYearCT);
    $secondDayOfPesakh = jdtogregorian($secondDayOfPesakh);
    $secondDayOfPesakh = DateTime::createFromFormat('n/j/Y', $secondDayOfPesakh)->setTime(0,0,0,0);
    $firstDayOfShavuot = jewishtojd(10,6,$jewishYearCT);
    $firstDayOfShavuot = jdtogregorian($firstDayOfShavuot);
    $firstDayOfShavuot = DateTime::createFromFormat('n/j/Y', $firstDayOfShavuot)->setTime(0,0,0,0);
    //                        print_r($firstDayOfPesakh);
    // TODO год надо прибалять только если ещё не рош ашана
    if ($today<$firstDayOfNewYear){
        $shminiAzeret = jewishtojd(1,22,$jewishYearCT+1);
    }else{
        $shminiAzeret = jewishtojd(1,22,$jewishYearCT);
    }

    $shminiAzeret = jdtogregorian($shminiAzeret);
    //        print_r($shminiAzeret);
    $shminiAzeret = DateTime::createFromFormat('n/j/Y', $shminiAzeret)->setTime(0,0,0,0);
    //                        print_r($shminiAzeret);

    $insertion = "";
    if(isLeap($year+1)==1){
        $sixtyDaysAfter = DateTime::createFromFormat('n/j/Y', "12/6/$year")->setTime(0,0,0,0);
    }else{
        $sixtyDaysAfter = DateTime::createFromFormat('n/j/Y', "12/5/$year")->setTime(0,0,0,0);
    }
    //                        print_r($sixtyDaysAfter);
    //                        print_r($today);
    //                        print_r($firstDayOfPesakh);

    if($firstDayOfPesakh < $today && $today < $shminiAzeret){
        $insertion .= "МОРИД АТАЛЬ и ";
    }else{
        $insertion .= "МАШИВ АРУАХ УМОРИД АГЕШЕМ и ";
    }

    if ($firstDayOfPesakh->format('Y')===$today->format('Y')){
        if ($firstDayOfPesakh < $today && $today < $sixtyDaysAfter) {
            $insertion .= "БРАХА";
        } else {
            $insertion .= "ТАЛЬ УМАТАР ЛЕВРАХА";
        }
    } else if ($today < $sixtyDaysAfter) {
        $insertion .= "БРАХА";
    } else {
        $insertion .= "ТАЛЬ УМАТАР ЛЕВРАХА";
    }
    // Рош Ходеш

    if($jewishDayCT==1 || $jewishDayCT==30 || $roshChodeshDebug || $holAmoed){
        $insertion .= ". ЯАЛЕ ВЕЯВО";
    }
    if($tishaBeAv){
        $insertion .= ". НАХЕМ";
    }
    if($tzom){
        $insertion .= ". АНЕЙНУ";
    }
    // по умолчанию омера нет
    $omer = 99;
    if($secondDayOfPesakh <= $today && $today < $firstDayOfShavuot){
        $interval = $firstDayOfPesakh->diff($today);
        $omer = $interval->format('%a');
        if($omer<50){
            $insertion .= ". <span id='omer'>СЕГОДНЯ $omer ДЕНЬ ОМЕРА</span>";
        }
    }
    // пиркей авот
    //                            if($firstDayAfterPesakh <= $today && $today < $firstDayOfNewYear && date("w", strtotime($today->format("Y-m-d")))=='6'){
    if($firstDayAfterPesakh <= $today && $today < $firstDayOfNewYear && $gregorianDayWeekCT=='6'){
        // исключаем 9 ава - не читают пиркей авот
        if(!($jewishDayCT==9 && $jewishMonthCTName=='Av')) {
            require "prikeyavot.php";
            $insertion .= ". " . getPirkeyAvotPerek() . " ГЛАВА ПИРКЕЙ АВОТ";
        }
    }
    if($shabesMevorkhim && $gregorianDayWeekCT=='6'){
        $insertion .= ". ".$shabesMevorkhim;
    }



    // Отладка времени конца шабата
    if (true) {
//        var_dump($firstMaarivTime);
        echo "<!-- SHABAT-->\n";
        echo "<!-- alosHashachar  " . $complexZmanimCalendar->alosHashachar . "-->\n";
        echo "<!-- 1  " . $shabatComplexZmanimCalendar->tzais . "-->\n";
        echo "<!-- 2  " . $shabatComplexZmanimCalendar->tzais72 . "-->\n";
        echo "<!-- 3  " . $shabatComplexZmanimCalendar->tzaisGeonim3Point7Degrees . "-->\n";
        echo "<!-- 4  " . $shabatComplexZmanimCalendar->tzaisGeonim3Point8Degrees . "-->\n";
        echo "<!-- 5  " . $shabatComplexZmanimCalendar->tzaisGeonim5Point95Degrees . "-->\n";
        echo "<!-- 6  " . $shabatComplexZmanimCalendar->tzaisGeonim3Point65Degrees . "-->\n";
        echo "<!-- 7  " . $shabatComplexZmanimCalendar->tzaisGeonim3Point676Degrees . "-->\n";
        echo "<!-- 8  " . $shabatComplexZmanimCalendar->tzaisGeonim4Point61Degrees . "-->\n";
        echo "<!-- 9  " . $shabatComplexZmanimCalendar->tzaisGeonim4Point37Degrees . "-->\n";
        echo "<!-- 10 " . $shabatComplexZmanimCalendar->tzaisGeonim5Point88Degrees . "-->\n";
        echo "<!-- 11 " . $shabatComplexZmanimCalendar->tzaisGeonim4Point8Degrees . "-->\n";
        echo "<!-- 12 " . $shabatComplexZmanimCalendar->tzaisGeonim6Point45Degrees . "-->\n";
        echo "<!-- 13 " . $shabatComplexZmanimCalendar->tzaisGeonim7Point083Degrees . "-->\n";
        echo "<!-- 14 " . $shabatComplexZmanimCalendar->tzaisGeonim7Point67Degrees . "-->\n";
        // Это почему-то не работает
        // echo "<!-- ".$shabatComplexZmanimCalendar->tzaisGeonim8Point5Degrees. "-->\n";
        echo "<!-- 15 " . $shabatComplexZmanimCalendar->tzaisGeonim9Point3Degrees . "-->\n";
        echo "<!-- 16 " . $shabatComplexZmanimCalendar->tzaisGeonim9Point75Degrees . "-->\n";
        echo "<!-- 17 " . $shabatComplexZmanimCalendar->tzais60 . "-->\n";
        echo "<!-- 18 " . $shabatComplexZmanimCalendar->tzaisAteretTorah . "-->\n";
        echo "<!-- 19 " . $shabatComplexZmanimCalendar->tzais72Zmanis . "-->\n";
        echo "<!-- 20 " . $shabatComplexZmanimCalendar->tzais90Zmanis . "-->\n";
        echo "<!-- 21 " . $shabatComplexZmanimCalendar->tzais96Zmanis . "-->\n";
        echo "<!-- 22 " . $shabatComplexZmanimCalendar->tzais90 . "-->\n";
        echo "<!-- 23 " . $shabatComplexZmanimCalendar->tzais120 . "-->\n";
        echo "<!-- 24 " . $shabatComplexZmanimCalendar->tzais120Zmanis . "-->\n";
        echo "<!-- 25 " . $shabatComplexZmanimCalendar->tzais16Point1Degrees . "-->\n";
        echo "<!-- 26 " . $shabatComplexZmanimCalendar->tzais26Degrees . "-->\n";
        echo "<!-- 27 " . $shabatComplexZmanimCalendar->tzais18Degrees . "-->\n";
        echo "<!-- 28 " . $shabatComplexZmanimCalendar->tzais19Point8Degrees . "-->\n";
        echo "<!-- 29 " . $shabatComplexZmanimCalendar->tzais96 . "-->\n";
        echo "<!-- 30 " . $shabatComplexZmanimCalendar->tzaisBaalHatanya . "-->\n";
        echo "<!-- jewishMonthCTName " . $jewishMonthCTName . "-->\n";
        echo "<!-- jewishDayCT " . $jewishDayCT . "-->\n";
        echo "<!-- firstDayOfYomTov " . $firstDayOfYomTov . "-->\n";
        echo "<!-- shabesMevorkhim " . $shabesMevorkhim . "-->\n";

    }

    ?>
    <div class="container-fluid topbar">
        <div class="synagogue_title">
            Синагога
            <span class="synagogue-name">«Бейт Менахем - ХАБАД Любавич»</span>
            Марьина Роща
        </div>
    </div>
    <div class="container-fluid topbar-bottom"></div>
    <div class="logo">
        <div class="logo-background">
            <img src="/img/logo-header.png" />
        </div>
    </div>
    <div class="container-fluid">
        <div class="row center">
            <div class="col-3 time_wrapper">
                <div class="time_items">
                    <div class="date_j">
                        <?php echo $jewishDayCT . " " . $heMonth[$jewishMonthCTName] . " " . $jewishYearCT; ?>
                    </div>
                    <div class="time_item" id='shakharit730'>
                        <div class="titles">
                            <span class="title">Шахарит</span>
                            <span class="title">שחרית</span>
                        </div>
                        <div class="time" >

                            <?php if($gregorianDayWeekCT==0 || $holAmoed){
                                echo "8:00";
//                            }elseif ($gregorianDayWeekCT==6){
                            }elseif ($today_is_shabbat || $today_is_yom_tov){
                              echo "--:--";

                            }else{
                                echo "7:30";
                            }?>
                        </div>

                    </div>
                    <div class="time_item" id='shakharit830'>
                        <div class="titles">
                        <?php
                        if ($shabesMevorkhim && $today_is_shabbat){
                            print "<span class=\"title\">Теилим</span><span class=\"title\">תהילים</span>";
                        }else{
                            print "<span class=\"title\">Шахарит</span><span class=\"title\">שחרית</span>";
                        }
                        ?>
                        </div>
                        <div class="time" >
                            <?php if($gregorianDayWeekCT==0 || $holAmoed){
                                echo "9:00";
//                            }elseif ($gregorianDayWeekCT==6){
                            }elseif ($today_is_shabbat || $today_is_yom_tov){
                                if($shabesMevorkhim){
                                    echo "8:30";
                                }else{
                                    echo "--:--";
                                }
                            }else{
                                echo "8:30";
                            }?>
                        </div>
                    </div>
                    <div class="time_item" id='shakharit915'>
                        <div class="titles">
                            <span class="title">Шахарит</span>
                            <span class="title">שחרית</span>
                        </div>
                        <div class="time" >
                            <?php if($gregorianDayWeekCT==0 || $holAmoed){
                                echo "--:--";
//                            }elseif ($gregorianDayWeekCT==6){
                            }elseif ($today_is_shabbat || $today_is_yom_tov){
                                echo "--:--";
                            }else{
                                echo "9:15";
                            }?>
                        </div>

                    </div>
                    <div class="time_item" id='shakharit1000'>
                        <div class="titles">
                            <span class="title">Шахарит</span>
                            <span class="title">שחרית</span>
                        </div>
                        <div class="time" >
                            <?php
                            if($shabesMevorkhim && $today_is_shabbat){
                                echo "10:30";
                            }else{
                                echo "10:00";
                            }

                            ?>
                        </div>

                    </div>
                    <div class="time_item" id='shakharit1100'>
                        <div class="titles">
                            <span class="title">Шахарит</span>
                            <span class="title">שחרית</span>
                        </div>
                        <div class="time" >
                            <?php
//                            if ($gregorianDayWeekCT==6){
                            if ($today_is_shabbat || $today_is_yom_tov){
                                echo "--:--";
                            }else{
                                echo "11:00";
                            }
                            ?>
                        </div>

                    </div>
                    <div class="time_item" id='minkhagdola'>
                        <div class="titles">
                            <span class="title">Минха Гдола</span>
                            <span class="title">מנחה גדולה</span>
                        </div>
                        <div class="time" >
                            <?php
                            if($today_is_shabbat || $today_is_yom_tov){
                                echo "--:--";
                                $timers['minkhagdola'] = 0;
                            }else {
                                if ($sunrise != "" && $sunset != "") {
                                    $minchaPossibleTime = GetProportionalHours(6.5, $sunrise, $sunset);
                                    $h = $complexZmanimCalendar->minchaGedolaBaalHatanya->format("H");
                                    $m = $complexZmanimCalendar->minchaGedolaBaalHatanya->format("i");
                                    if ($minchaPossibleTime[0] > $h || ($minchaPossibleTime[0] == $h && $minchaPossibleTime[1] > $m)) {
                                        $myTime = $minchaPossibleTime;
                                    } else {
                                        $myTime = [intval($h), intval($m)];
                                    }
                                    echo FormatTime($myTime);
                                    $timers['minkhagdola'] = computeDiff2($myTime[0], $myTime[1]);
                                } else {
                                    echo "---";
                                    $timers['minkhagdola'] = computeDiff2(0);
                                }
                            }
                            ?>
                        </div>

                    </div>
<!--                    <div class="time_item" id='minkha1800'>-->
<!--                        <div class="titles">-->
<!--                            <span class="title">Минха</span>-->
<!--                            <span class="title">מנחה</span>-->
<!--                        </div>-->
<!--                        <div class="time" >-->
<!--                            --><?php
////                            if ($gregorianDayWeekCT==6){
//                            if ($today_is_shabbat || $today_is_yom_tov || $erevYomTov){
//                                echo "--:--";
//                                $timers['minkha1800'] =  computeDiff2(0,00);
//                            }else{
//                                echo "18:00";
//                                $timers['minkha1800'] =  computeDiff2(18,00);
//                            }
//                            ?>
<!--                        </div>-->
<!---->
<!---->
<!--                    </div>-->
                    <div class="time_item" id='minkhaktana'>
                        <div class="titles">
                            <span class="title">Минха перед шкией</span>
                            <span class="title">מנחה בזמנה</span>
                        </div>
                        <div class="time" >
                            <?php
                            // проверяем есть ли файл с ручным временем. если есть - используем его
                            if (($handle = @fopen("minha.csv", "r")) !== FALSE) {
                                $found = false;
                                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                                    if($data[0]==  $gregorianDayCT && $data[1]== $gregorianMonthCT){
                                        echo $data[2];
                                        $found = true;
                                        $temp = explode(":", $data[2]);
                                        $timers['minkhaktana'] =  computeDiff2($temp[0],$temp[1]);
                                    }
                                }
                                if(!$found){
                                    echo "<!-- no record for $gregorianDayCT && $gregorianMonthCT -->";
                                    $t = SubtractMinutes($sunset, 20);
                                    echo FormatTime($t);
//                                                    echo FormatTime(SubtractMinutes($sunset, 20));
                                    $timers['minkhaktana'] =  computeDiff2($t[0],$t[1]);
                                }

                                fclose($handle);
                            }else{
                                echo "<!-- no file -->";
                                echo FormatTime(SubtractMinutes($sunset, 20));
                                $t = SubtractMinutes($sunset, 20);
                                $timers['minkhaktana'] =  computeDiff2($t[0],$t[1]);
                            }

                            ?>
                        </div>


                    </div>
                    <div class="time_item" id='maariv'>
                        <div class="titles">
                            <span class="title">Маарив самый ранний</span>
                            <span class="title">מעריב בזמנו</span>
                        </div>
                        <div class="time" >
                            <?php
                            $found = false;
                            if (($handle = @fopen("maariv.csv", "r")) !== FALSE) {

                                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                                    if($data[0]==  $gregorianDayCT && $data[1]== $gregorianMonthCT){
                                        echo $data[2];
                                        $found = true;
                                        $temp = explode(":", $data[2]);
                                        print("<!--".$temp[0]." -- ".$temp[1]."-->");
                                        $timers['maariv'] =  computeDiff2($temp[0],$temp[1]);
                                    }
                                }
                                fclose($handle);
                            }
                            if(!$found){
                                if($firstDayOfYomTov){

                                    $shabatHours = intval($shabatComplexZmanimCalendar->tzaisGeonim7Point67Degrees->format("H"));
                                    $shabatMinutes = intval($shabatComplexZmanimCalendar->tzaisGeonim7Point67Degrees->format("i"));
                                    $shabatSeconds = intval($shabatComplexZmanimCalendar->tzaisGeonim7Point67Degrees->format("s"));
                                    if($shabatSeconds>0){
                                        $shabatMinutes++;
                                    }
                                    echo FormatTime([$shabatHours, $shabatMinutes]);

                                    $timers['maariv'] =  computeDiff2($shabatHours,$shabatMinutes);
                                }
//                                if($gregorianDayWeekCT==6){
                                else if($today_is_shabbat || $today_is_yom_tov){
                                    $shabatHours = intval($shabatComplexZmanimCalendar->tzais->format("H"));
                                    $shabatMinutes = intval($shabatComplexZmanimCalendar->tzais->format("i"));
                                    $shabatSeconds = intval($shabatComplexZmanimCalendar->tzais->format("s"));
                                    if($shabatSeconds>0){
                                        $shabatMinutes++;
                                    }
                                    echo FormatTime([$shabatHours, $shabatMinutes]);

                                    $timers['maariv'] =  computeDiff2($shabatHours,$shabatMinutes);
                                } else {
                                    echo FormatTime($firstMaarivTime);
                                    $timers['maariv'] =  computeDiff2($firstMaarivTime[0],$firstMaarivTime[1]);
                                }

                            }

                            ?>
                        </div>

                    </div>
                    <div class="time_item" id='maariv2000'>
                        <div class="titles">
                            <span class="title">Маарив</span>
                            <span class="title">מעריב</span>
                        </div>
                        <div class="time">
                            <?php

//                            if ($gregorianDayWeekCT==6){
                            if($firstMaarivTime[0]>=20 || ($firstMaarivTime[0]==19 && $firstMaarivTime[1]>=51)){
                                print '<div class="leftside-time">--:--</div>';
                                $timers['maariv2000'] =  0;
                            }else {

                                if ($today_is_shabbat || $today_is_erev_shabbat || $today_is_yom_tov || $erevYomTov ||
                                    // этот маарив уже раньше возможного или разница между ними меньше 15 минут
                                    getTimeDifference([20, 0], $firstMaarivTime) < 15
                                ) {
                                    echo "--:--";
                                    $timers['maariv2000'] = computeDiff2(0, 0);
                                } else {
                                    echo "20:00";
                                    $timers['maariv2000'] = computeDiff2(20, 0);
                                }
                            }
                            ?>
                        </div>

                    </div>
                    <div class="time_item" id='maariv2200'>
                        <div class="titles">
                            <span class="title">Маарив</span>
                            <span class="title">מעריב</span>
                        </div>
                        <div class="time">
                            <?php
//                            print_r($firstMaarivTime);
                            if($firstMaarivTime[0]>=22 || ($firstMaarivTime[0]==21 && $firstMaarivTime[1]>=51)){
                                print '<div class="leftside-time">--:--</div>';
                                $timers['maariv2200'] =  0;
                            }else{
//                                if($gregorianDayWeekCT==6){
                                if($today_is_shabbat || $today_is_erev_shabbat || $today_is_yom_tov || $erevYomTov){
                                    print '<div class="leftside-time">--:--</div>';
                                    $timers['maariv2200'] =  computeDiff2(0,0);
                                }else{
                                    print '<div class="leftside-time">22:00</div>';
                                    $timers['maariv2200'] =  computeDiff2(22,0);
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 central-block">
                <div class="row torasection">
                    <div><?php echo $torasections; ?></div>
                </div>
                <div class="row clock">
                    <img src="/img/clock.png" />
                    <canvas id="clock_canvas" width="574" height="538"></canvas>
                </div>
                <div class="adv_block">
                    <div class="adv_wrapper">
                        <div class="adv">
                            <div class="adv_title adv_title_rus">Урок Талмуда по&nbsp;будням с&nbsp;р.&nbsp;Марзелем</div>
                            <div class="adv_title">                                        שיעור גמרא עם הרב מרזל כל בוקר
                                מיום שני עד שישי
                            </div>
                            <div class="adv_time">9:30</div>
                        </div>
                    </div>
                    <div class="adv_wrapper">
                        <div class="adv">
                            <div class="adv_title adv_title_rus">Урок по&nbsp;Таньи от&nbsp;главного раввина России р.&nbsp;Берл&nbsp;Лазара в&nbsp;воскресенье</div>
                            <div class="adv_title">שיעור תניא יום ראשון בבוקר עם&nbsp;הרב&nbsp;הראשי&nbsp;שליט''א</div>
                            <div class="adv_time">10:00</div>
                        </div>
                    </div>
                    <div class="adv_wrapper">
                        <div class="adv">
                            <div class="adv_title adv_title_rus">Урок хасидута от&nbsp;главного раввина России р.&nbsp;Берл&nbsp;Лазара в&nbsp;шабат</div>
                            <div class="adv_title">שיעור חסידות שבת בבוקר עם&nbsp;הרב&nbsp;הראשי&nbsp;שליט''א</div>
                            <div class="adv_time">9:30</div>
                        </div>
                    </div>
                </div>
                <div class="row dedication">
                    <span>В память р. Исроэль Рэфоэля сына р. Арье Зеева</span>
                </div>
            </div>
            <div class="col-3 time_wrapper">
                <div class="time_items">
                    <div class="date_g">
                        <?php echo $gregorianDayCT . " " . $gregorianMonthNames[$gregorianMonthCT - 1] . " " . $gregorianYearCT; ?>
                    </div>
                    <div class="time_item" id="alot">
                        <div class="titles">
                            <span class="title">Рассвет</span>
                            <span class="title">עלות השחר</span>
                        </div>
                        <div class="time">
                            <?php
                            if($complexZmanimCalendar->alosHashachar){
                                echo $complexZmanimCalendar->alosHashachar->format("H:i");
                            }else{
                                echo "--:--";
                            }
                            ?>
                        </div>
                    </div>
                    <div class="time_item" id="netz">
                        <div class="titles">
                            <span class="title">Восход солнца</span>
                            <span class="title">נץ החמה</span>
                        </div>
                        <div class="time">
                            <?php echo $complexZmanimCalendar->sunrise->format("H:i") ?>
                        </div>
                    </div>
                    <div class="time_item" id="shma">
                        <div class="titles">
                            <span class="title">Конец времени Шма</span>
                            <span class="title">סוף זמן קריאת שמע</span>
                        </div>
                        <div class="time">
                            <?php echo $complexZmanimCalendar->sofZmanShmaBaalHatanya->format("H:i") ?>
                        </div>
                    </div>
                    <div class="time_item" id="hatzot">
                        <div class="titles">
                            <span class="title">Полдень</span>
                            <span class="title">חצות היום</span>
                        </div>
                        <div class="time">
                            <?php echo $complexZmanimCalendar->chatzos->format("H:i") ?>
                        </div>
                    </div>
                    <div class="time_item"id="shkia">
                        <div class="titles">
                            <span class="title">Заход солнца</span>
                            <span class="title">שקיעת החמה</span>
                        </div>
                        <div class="time">
                            <?php echo $complexZmanimCalendar->sunset->format("H:i") ?>
                        </div>
                    </div>
                    <div class="time_item" id="zeit">
                        <div class="titles">
                            <span class="title">Выход звезд</span>
                            <span class="title">צאת הכוכבים</span>
                        </div>
                        <div class="time">
                            <?php echo $complexZmanimCalendar->tzaisBaalHatanya->format("H:i") ?>
                        </div>
                    </div>

                    <?php
                    if($erevYomTov){
                        ?>
                        <div class="time_item">
                            <div class="titles">
                                <span class="title">Зажигание свечей</span>
                                <span class="title">הדלקת נרות</span>
                            </div>
                            <div class="time">
                                <?php echo $firstDayCandleLigtning->candleLighting->format("H:i") ?>
                            </div>
                        </div>
                        <div class="right-between-row-spacer"></div>
                        <div class="time_item">
                            <div class="titles">
                                <span class="title">Шахарит в Йом Тов</span>
                                <span class="title">שחרית יום טוב</span>
                            </div>
                            <div class="time">10:00</div>
                        </div>
                        <div class="right-between-row-spacer"></div>

                        <?php
                    }elseif ($firstDayOfYomTov){
                        ?>
                        <div class="time_item">
                            <div class="titles">
                                <span class="title">Зажигание свечей</span>
                                <span class="title">הדלקת נרות</span>
                            </div>
                            <div class="time">
                                <?php
                                // Округляем время выхода шабата с учётом секунд
                                $shabatHours = intval($secondDayCandleLigtning->tzais->format("H"));
                                $shabatMinutes = intval($secondDayCandleLigtning->tzais->format("i"));
                                $shabatSeconds = intval($secondDayCandleLigtning->tzais->format("s"));
                                if($shabatSeconds>0){
                                    $shabatMinutes++;
                                }
                                echo FormatTime([$shabatHours, $shabatMinutes]);
                                //                        echo $shabatComplexZmanimCalendar->tzais->format("H:i")
                                ?>
                            </div>
                        </div>
                        <div class="time_item">
                            <div class="titles">
                                <span class="title">Шахарит в Йом Тов</span>
                                <span class="title">שחרית יום טוב</span>
                            </div>
                            <div class="time">10:00</div>
                        </div>
                        <div class="right-between-row-spacer"></div>
                        <?php
                    }elseif ($mozeiYomTov){
                        ?>
                        <div class="time_item">
                            <div class="titles">
                                <span class="title">Исход Йом Това</span>
                                <span class="title">מוצאי יום טוב</span>
                            </div>
                            <div class="time">
                                <?php
                                // Округляем время выхода шабата с учётом секунд
                                $shabatHours = intval($mozeiYomTovTime->tzais->format("H"));
                                $shabatMinutes = intval($mozeiYomTovTime->tzais->format("i"));
                                $shabatSeconds = intval($mozeiYomTovTime->tzais->format("s"));
                                if($shabatSeconds>0){
                                    $shabatMinutes++;
                                }
                                echo FormatTime([$shabatHours, $shabatMinutes]);
                                //                        echo $shabatComplexZmanimCalendar->tzais->format("H:i")
                                ?>
                            </div>
                        </div>

                        <?php
                    }else{
                        ?>
                        <div class="right-between-row-spacer"></div>
                        <div class="time_item">
                            <div class="titles">
                                <span class="title">Зажигание свечей</span>
                                <span class="title">הדלקת נרות</span>
                            </div>
                            <div class="time">
                                <?php echo $fridayComplexZmanimCalendar->candleLighting->format("H:i") ?>
                            </div>
                        </div>

                        <div class="time_item">
                            <div class="titles">
                                <span class="title">Выход Шаббата</span>
                                <span class="title">יציאת שבת</span>
                            </div>
                            <div class="time">
                                <?php
                                // Округляем время выхода шабата с учётом секунд
                                $shabatHours = intval($shabatComplexZmanimCalendar->tzais->format("H"));
                                $shabatMinutes = intval($shabatComplexZmanimCalendar->tzais->format("i"));
                                $shabatSeconds = intval($shabatComplexZmanimCalendar->tzais->format("s"));
                                if($shabatSeconds>0){
                                    $shabatMinutes++;
                                }
                                if($shabatMinutes==60){
                                    $shabatMinutes = 0;
                                    $shabatHours++;
                                }
                                if($shabatHours>24){
                                    $shabatHours = $shabatHours % 24;
                                }
                                echo FormatTime([$shabatHours, $shabatMinutes]);
                                //                        echo $shabatComplexZmanimCalendar->tzais->format("H:i")
                                ?>
                            </div>
                        </div>
                        <div class="time_item">
                            <div class="titles">
                                <span class="title">Кабалат Шаббат</span>
                                <span class="title">קבלת שבת</span>
                            </div>
                            <div class="time">
                                <?php
                                $h = $fridayComplexZmanimCalendar->candleLighting->format("H");
                                $h = intval($h)+1;
                                $i = $fridayComplexZmanimCalendar->candleLighting->format("i");
                                $i = intval($i);
                                echo FormatTime([$h, $i]);
                                ?>
                            </div>
                        </div>
                        <div class="time_item">
                            <div class="titles">
                                <span class="title">Шахарит в Шаббат</span>
                                <span class="title">שחרית בשבת</span>
                            </div>
                            <div class="time">10:00</div>
                        </div>
                        <?php
                    }
                    ?>
                </div>
            </div>
        </div>
        <div class="row bottom">
            <span><?php echo $insertion; ?></span>
        </div>
    </div>
    <script>
        function draw(ctx) {

            ctx.fillStyle = "#400100";
            const cx = 288;          // Центр по X (из ctx.arc)
            const cy = 269;          // Центр по Y (из ctx.arc)
            const secondLength = 200; // Длина секундной стрелки (рекомендуемое значение)
            const minuteLength = 180; // Длина секундной стрелки (рекомендуемое значение)
            const hourLength = 150; // Длина секундной стрелки (рекомендуемое значение)
            ctx.clearRect(287-secondLength, 269-secondLength, secondLength*2, secondLength*2);
            const now = new Date();
            const seconds = now.getSeconds(); // Текущие секунды (0-59)
            const minutes = now.getMinutes(); // Текущие секунды (0-59)
            const hours = now.getHours() % 12; // Приводим к 12-часовому формату
            // console.log(hours, minutes, seconds);
            // Преобразование секунд в угол в радианах
            const angleSeconds = (seconds * 6 - 90) * Math.PI / 180;
            // Расчёт углов с учётом плавности

            // Минутная стрелка (с учётом секунд)
            const smoothMinutes = minutes + seconds / 60;
            const angleMinutes = (smoothMinutes * 6 ) * Math.PI / 180;

            // Часовая стрелка (с учётом минут и секунд)
            const smoothHours = hours + minutes / 60 + seconds / 3600;
            const angleHours = (smoothHours * 30 ) * Math.PI / 180;
            // console.log(minutes)
            // console.log(mangle)
            // Расчет конечной точки для простой стрелки
            // const sxEnd = cx + secondLength * Math.cos(sangle);
            // const syEnd = cy + secondLength * Math.sin(sangle);
            // seconds
            const spoints = [
                { x: -2, y: 20 },      // Левая точка основания (относительно центра)
                { x: -2, y: -secondLength }, // Левая точка контура
                { x: 2, y: -secondLength },  // Правая точка контура
                { x: 2, y: 20 }        // Правая точка основания
            ];
            // минутная
            const mpoints = [
                { x: -6, y: 0 },      // Левая точка основания (относительно центра)
                { x: -6, y: -minuteLength * 0.7 }, // Левая точка контура
                { x: 0, y: -minuteLength },        // Острие стрелки
                { x: 6, y: -minuteLength * 0.7 },  // Правая точка контура
                { x: 6, y: 0 }        // Правая точка основания
            ];
            const hpoints = [
                { x: -8, y: 0 },      // Левая точка основания (относительно центра)
                { x: -8, y: -hourLength * 0.8 }, // Левая точка контура
                { x: 0, y: -hourLength },        // Острие стрелки
                { x: 8, y: -hourLength * 0.8 },  // Правая точка контура
                { x: 8, y: 0 }        // Правая точка основания
            ];


            ctx.beginPath();
            ctx.arc(cx, cy, 15, 0, Math.PI * 2);
            ctx.fill();
            // // seconds
            // ctx.beginPath();
            // ctx.moveTo(cx, cy);
            // ctx.lineTo(sxEnd, syEnd);
            // ctx.stroke();
            // ctx.fill();

            // ctx.lineWidth = 2;
            // seconds
            ctx.beginPath();
            for (let i = 0; i < spoints.length; i++) {
                // Поворот точки на угол angle
                const xRotated = cx + spoints[i].x * Math.cos(angleSeconds) - spoints[i].y * Math.sin(angleSeconds);
                const yRotated = cy + spoints[i].x * Math.sin(angleSeconds) + spoints[i].y * Math.cos(angleSeconds);

                if (i === 0) {
                    ctx.moveTo(xRotated, yRotated);
                } else {
                    ctx.lineTo(xRotated, yRotated);
                }
            }
            ctx.closePath();
            ctx.fill();
            // minutes
            ctx.beginPath();
            for (let i = 0; i < mpoints.length; i++) {
                // Поворот точки на угол angle
                const xRotated = cx + mpoints[i].x * Math.cos(angleMinutes) - mpoints[i].y * Math.sin(angleMinutes);
                const yRotated = cy + mpoints[i].x * Math.sin(angleMinutes) + mpoints[i].y * Math.cos(angleMinutes);

                if (i === 0) {
                    ctx.moveTo(xRotated, yRotated);
                } else {
                    ctx.lineTo(xRotated, yRotated);
                }
            }
            ctx.closePath();
            ctx.fill();
            // hours
            ctx.beginPath();
            for (let i = 0; i < hpoints.length; i++) {
                // Поворот точки на угол angle
                const xRotated = cx + hpoints[i].x * Math.cos(angleHours) - hpoints[i].y * Math.sin(angleHours);
                const yRotated = cy + hpoints[i].x * Math.sin(angleHours) + hpoints[i].y * Math.cos(angleHours);

                if (i === 0) {
                    ctx.moveTo(xRotated, yRotated);
                } else {
                    ctx.lineTo(xRotated, yRotated);
                }
            }
            ctx.closePath();

            ctx.fill();
        }
        document.addEventListener("DOMContentLoaded", ()=>{
            const canvas = document.getElementById("clock_canvas");
            const ctx = canvas.getContext("2d");
            setInterval(()=>{

                draw(ctx);
            }, 1000)
            // const img = new Image(); // Create new img element
            // img.addEventListener("load", () => {
            //     ctx.drawImage(img, 0, 0, 574, 538);
            //     console.log("img loaded");
            //     setInterval(()=>{
            //         ctx.clearRect(287-80, 269-80, 80*2, 80*2);
            //         draw(ctx);
            //     }, 1000)
            //
            // });
            // img.src = "/img/clock.png"; // Set source path
        })
    </script>
    <?php

    if($gregorianDayWeekCT==0){
        $timers['shakharit730'] =  computeDiff2(8,0);
        $timers['shakharit830'] =  computeDiff2(9,0);
        $timers['shakharit915'] = 0;
        $timers['shakharit1100'] =  computeDiff2(11,0);
//    }elseif ($gregorianDayWeekCT==6){
    }elseif ($today_is_shabbat || $today_is_yom_tov){
        $timers['shakharit730'] = 0;
        $timers['shakharit830'] = 0;
        $timers['shakharit915'] = 0;
        $timers['shakharit1100'] = 0;
    }else{
        $timers['shakharit730'] =  computeDiff2(7,30);
        $timers['shakharit830'] =  computeDiff2(8,30);
        $timers['shakharit915'] =  computeDiff2(9,15);
        $timers['shakharit1100'] =  computeDiff2(11,0);
    }
    $timers['shakharit1000'] =  computeDiff2(10,00);

//    $timers['maariv2000'] =  computeDiff2(20,00);

    $timers['maariv2300'] =  computeDiff2(23,00);
    if($complexZmanimCalendar->alosHashachar){
        $timers['alot'] =  computeDiff($complexZmanimCalendar->alosHashachar);
    }
    $timers['netz'] =  computeDiff($complexZmanimCalendar->sunrise);
    $timers['shma'] =  computeDiff($complexZmanimCalendar->sofZmanShmaBaalHatanya);
    $timers['hatzot'] =  computeDiff($complexZmanimCalendar->chatzos);
    $timers['shkia'] =  computeDiff($complexZmanimCalendar->sunset);
    $timers['zeit'] =  computeDiff($complexZmanimCalendar->tzaisBaalHatanya);
    print "<!--";
    print_r($timers);
    print "-->";

    foreach ($timers as $key => $value){
        if($value!==false){
            $value = $value*60*1000;
            print "
                    <script>
                        window.$key = setTimeout(()=>{
                            let e = document.getElementById('$key');
                            e.classList.add('gone');
                            
                        },$value)
                    </script>
                ";
        }
    }
    ?>

</body>
</html>