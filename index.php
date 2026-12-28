<?php
require_once __DIR__ . '/app/request.php';

// Use Moscow's civil date regardless of the visitor's timezone.
date_default_timezone_set('Europe/Moscow');
try {
    $selectedDate = resolveSelectedDate($_GET);
} catch (ValueError | TypeError $e) {
    http_response_code(400);
    exit('Invalid date. Expected YYYY-MM-DD.');
}
?>
<html>
    <head>
        <title> MJCC </title>
<!--        <link rel="icon" href="old/logo-header.png" type="image/x-icon">-->
<!--        TODO Переверстать под интернет адаптивно-->
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Молитвы Марьина Роща">
        <meta name="keywords" content="молитвы, zmanim, зманим, время молитв, марьина роща, меоц">
        <meta http-equiv="refresh" content="3600">
        <meta http-equiv="Cache-Control" content="no-cache">
        <?php
	        error_reporting(E_ERROR | E_PARSE | E_NOTICE);
        ?>
<!--        <link rel="stylesheet" type="text/css" href="style.css">-->
<!--        <link rel="stylesheet" type="text/css" href="style2.css">-->
        <link rel="stylesheet" type="text/css" href="/css/zmanim.lasil.ru.v2.css">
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
        $timezone = date_default_timezone_get();
        $currh = date('H');
        $currm = date('i');
        print "<!-- $currh: $currm -->";
        print "<!-- $timezone -->";

        require_once __DIR__ . '/app/zmanim.php';
        include("torah.inc");
        require_once __DIR__ . '/app/calendar.php';
        $calendar = getCalendarData($selectedDate);
        $nextDate = $calendar['nextDate'];
        // Named components keep calendar calls readable without duplicate date sources.
        $selectedDay = (int) $selectedDate->format('j');
        $selectedMonth = (int) $selectedDate->format('n');
        $selectedYear = (int) $selectedDate->format('Y');
        $selectedWeekday = $calendar['weekday'];
        print "\n<!-- dayweek: $selectedWeekday -->\n";
        $nextDay = (int) $nextDate->format('j');
        $nextMonth = (int) $nextDate->format('n');
        $nextYear = (int) $nextDate->format('Y');


        $complexZmanimCalendar = getZmanimCalendar($selectedDate);
        echo "<!-- СМ тут: восход, конце Шма Танья/Гра-->\n";
        echo "<!-- ". $complexZmanimCalendar->sunrise . "-->\n";

        echo "<!-- ". $complexZmanimCalendar->sofZmanShmaBaalHatanya . "-->\n";
        echo "<!-- ". $complexZmanimCalendar->sofZmanShmaGra . "-->\n";


        error_reporting(E_ALL);
//        include("dst.inc");
//        include("custom.inc");
        include("locations.inc");
        include("times.inc");
//        include("zmanim3.inc");

        //include("dafyomi.inc");
        //include("mishnayomit.inc");
        include("holiday.inc");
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

        require_once __DIR__ . '/app/localization.php';
        $lang = resolveLanguage($_REQUEST, $_SERVER);
        $localNames = getLocalization($lang);

        // This calendar serves MJCC only; other cities use NewZmanim.
        $activelocation = 'Moskau';
        // Перевод названий еврейских месяцев с английского на русский.
        $heMonth = array ( 'Tishri' => 'Тишрея', 'Heshvan' => 'Хешвана', 'Kislev' => 'Кислева', 'Tevet' => 'Тевета', 'Shevat' => 'Швата', 'Adar' => 'Адара', 'AdarI' => 'Адара 1-го', 'AdarII' => 'Адара 2-го', 'Nisan' => 'Нисана', 'Iyyar' => 'Ияра', 'Sivan' => 'Сивана', 'Tammuz' => 'Тамуза', 'Av' => 'Ава', 'Elul' => 'Элула');
        $ruMonth = array ( 'January' => 'Январь','February' => 'Февраль', 'March' => 'Март', 'April' => 'Апрель', 'May' => 'Май', 'June' => 'Июнь', 'July' => 'Июль', 'August' => 'Август', 'September' => 'Сентябрь', 'October' => 'Октябрь', 'November' => 'Ноябрь', 'December' => 'Декабрь');


        // Названия грегорианских месяцев
        $gregorianMonthNames = array("Января", "Февраля", "Марта", "Апреля",
                                     "Мая", "Июня", "Июля", "Августа", "Сентября",
                                     "Октября", "Ноября", "Декабря");
        // Названия дней недели
        $dw = array( '0'=>'воскресенье', '1'=>'понедельник', '2'=>'вторник', '3'=>'среда', '4'=>'четверг', '5'=>'пятница', '6'=>'суббота');



        // Keep the legacy template variables until presentation is extracted.
        $jewishMonthCT = $calendar['jewishDate']['month'];
        $jewishDayCT = $calendar['jewishDate']['day'];
        $jewishYearCT = $calendar['jewishDate']['year'];
        $jewishDateCT = "$jewishMonthCT/$jewishDayCT/$jewishYearCT";
        $tomorrowJewishMonthCT = $calendar['nextJewishDate']['month'];
        $tomorrowJewishDayCT = $calendar['nextJewishDate']['day'];
        $tomorrowJewishYearCT = $calendar['nextJewishDate']['year'];
        // Torah section on this week and motzei shabbat
        $location = searchLocation($activelocation);
        $elevation = $location[3];
        $fridayDate = $calendar['fridayDate'];
        $shabbatDate = $calendar['shabbatDate'];
        $dateFrDay = (int) $fridayDate->format('j');
        $dateFrMonth = (int) $fridayDate->format('n');
        $dateFrYear = (int) $fridayDate->format('Y');
        $dateSbDay = (int) $shabbatDate->format('j');
        $dateSbMonth = (int) $shabbatDate->format('n');
        $dateSbYear = (int) $shabbatDate->format('Y');

        $torasections = $calendar['torahSections'];

        echo "<!-- FRIDAY: $dateFrDay / $dateFrMonth / $dateFrYear-->\n";
        echo "<!-- SHABAT: $dateSbDay / $dateSbMonth / $dateSbYear -->\n";
        echo "<!-- jewishDateCT: $jewishDateCT -->\n";

        $fridayComplexZmanimCalendar = getZmanimCalendar($calendar['fridayDate']);
        $shabatComplexZmanimCalendar = getZmanimCalendar($calendar['shabbatDate']);
        $jewishMonthCTName = $calendar['jewishDate']['monthName'];

        echo "<!-- jewishMonthCT: $jewishMonthCT -->\n";
        echo "<!-- jewishYearCT: $jewishYearCT -->\n";
        echo "<!-- jewishMonthCTName: $jewishMonthCTName -->\n";

        $tomorrowJewishMonthCTName = $calendar['nextJewishDate']['monthName'];

        // The shared legacy sidebar consumes these names. Keep its interface
        // while moving the calendar decisions out of the presentation.
        $holidays = $calendar['holidays'];
        $erevYomTov = $holidays['erevYomTov'];
        $firstDayOfYomTov = $holidays['firstDayOfYomTov'];
        $secondDayOfYomTov = $holidays['secondDayOfYomTov'];
        $lastDayOfYomTov = $holidays['lastDayOfYomTov'];
        $holAmoed = $holidays['holAmoed'];
        $mozeiYomTov = $holidays['mozeiYomTov'];
        $firstDayCandleLigtning = $erevYomTov ? $complexZmanimCalendar : false;
        $secondDayCandleLigtning = $firstDayOfYomTov ? $complexZmanimCalendar : false;
        $mozeiYomTovTime = $mozeiYomTov ? $complexZmanimCalendar : false;

        // Отладка времени конца шабата
        if (false) {
            echo "<!-- SHABAT-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais72 . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim3Point7Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim3Point8Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim5Point95Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim3Point65Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim3Point676Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim4Point61Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim4Point37Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim5Point88Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim4Point8Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim6Point45Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim7Point083Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim7Point67Degrees . "-->\n";
            // Это почему-то не работает
            // echo "<!-- ".$shabatComplexZmanimCalendar->tzaisGeonim8Point5Degrees. "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim9Point3Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisGeonim9Point75Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais60 . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisAteretTorah . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais72Zmanis . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais90Zmanis . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais96Zmanis . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais90 . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais120 . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais120Zmanis . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais16Point1Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais26Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais18Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais19Point8Degrees . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzais96 . "-->\n";
            echo "<!-- " . $shabatComplexZmanimCalendar->tzaisBaalHatanya . "-->\n";
        }
        require_once __DIR__ . '/app/schedule.php';
        $zmanim = [
            'selected' => getDailyZmanim($selectedDate),
            'friday' => getDailyZmanim($calendar['fridayDate']),
            'shabbat' => getDailyZmanim($calendar['shabbatDate']),
        ];
        $schedule = getPrayerSchedule($calendar, $zmanim);
        $firstMaarivTime = $schedule['maarivFirst'];

        $tishaBeAv = $holidays['tishaBeAv'];
        $tzom = $holidays['tzom'];

        // my debugs
        $roshChodeshDebug = false;
    ?>
        <div class="container" style="height: 100%">
            <div class="row">&nbsp;</div>
            <div class="row">
                <!-- Header -->
                <div class="col-1">&nbsp;</div>
                <div class="col-10 title-wrapper">
                    <span class="title">
                        Синагога
                        <span class="synagogue-name">«Бейт Менахем - ХАБАД Любавич»</span>
                        Марьина Роща
                    </span>
                </div>
                <div class="col-1">&nbsp;</div>
            </div>
            <div class="row">&nbsp;</div>
            <div class="row" id="subheader">
                <div class="col-3 date">
                    <div id="jewishDate">
                        <?php echo $jewishDayCT . " " . $heMonth[$jewishMonthCTName] . " " . $jewishYearCT; ?>
                    </div>
                </div>
                <div class="col-6">
                    <div class="parsha">

                        <span class="font-size: <?php if(strpos($torasections, ' ') !== false){echo "parsha-name40";}else{echo "parsha-name70";} ?>">
                                    <?php echo $torasections; ?>
                        </span>
                    </div>
                </div>
                <div class="col-3 date">
                    <div>
                        <?php echo $selectedDay . " " . $gregorianMonthNames[$selectedMonth - 1] . " " . $selectedYear; ?>
                    </div>
                </div>
            </div>
            <div class="row" id="mainBlock">
                <!-- Левый блок с молитвами-->
                <div class="col-6 col-xl-3" id='menu' style='text-align: center;'>
                        <?php
                    // Preserve classic card IDs and placeholders while both designs share the schedule.
                    $prayerCards = [
                        ['shakharit730', $localNames['Shacharit'], $schedule['shacharit1']],
                        ['shakharit830', $localNames['Shacharit'], $schedule['tehillim'] ?? $schedule['shacharit2']],
                        ['shakharit915', $localNames['Shacharit'], $schedule['shacharit3']],
                        ['shakharit1000', $localNames['Shacharit'], $schedule['shacharit4']],
                        ['shakharit1100', $localNames['Shacharit'], $schedule['shacharit5']],
                        ['minkhagdola', $localNames['Mincha Gdola'], $schedule['minchaGedola']],
                        ['minkhaktana', $localNames['Mincha before sunset'], $schedule['minchaKetana']],
                        ['maariv', $localNames['Maariv at nightfall'], $schedule['maarivFirst']],
                        ['maarivlast', $localNames['Maariv'], $schedule['maarivLast']],
                    ];
                    foreach ($prayerCards as [$id, $label, $time]) {
                        $timers[$id] = $time === null ? 0 : computeDiff2($time[0], $time[1]);
                        ?>
                        <div id='<?php echo $id; ?>' class="white">
                            <div class="leftside-title"><?php if ($id === 'shakharit830' && $schedule['tehillim'] !== null) { ?><span>Теилим</span><span>תהילים</span><?php } else { ?><span><?php echo $label; ?></span><?php } ?></div>
                            <div class="leftside-time"><?php echo $time === null ? '--:--' : FormatTime($time); ?></div>
                        </div>
                        <?php
                    }
                    ?>
                </div>

                <!-- Правый блок со временем -->
                <div class="col-6 col-xl-3" id='sidebar'>
                    <?php
                    if ($location != "") {
                        include __DIR__ . "/templates/classic-sidebar.php";
                    }
                    ?>
                </div>

            </div>
            <div class="row">
                <div class="ads">
                    <div class="col-12">
                        <div class="advs-block">
                                        <span class="leftside-title">
                                            <?php echo $localNames['Adv1'] ?>
                                        </span>
                            <span class="leftside-time">9:30</span>
                        </div>
                    </div>
                        <div class="col-12">
                            <div class="advs-block">
                                        <span class="leftside-title">
                                            <?php echo $localNames['Adv2'] ?>
                                        </span>
                                <span class="leftside-time">10:00</span>
                            </div>

                        </div>
                    <div class="col-12">
                        <div class="advs-block">
                                        <span class="leftside-title">
                                            <?php echo $localNames['Adv3'] ?>
                                        </span>
                            <span class="leftside-time">9:30</span>
                        </div>

                    </div>


                </div>
            </div>

            <div class="row" id='footer'>
                <div class="col-12 col-xl-3"></div>
                <div class="col-12 col-xl-6 dedication">
                    <?php echo $localNames['Dedic'] ?>
                </div>
                <div class="col-12 col-xl-1"></div>
                <div class="credits col-12 col-xl-2">
                    <div>
                        © Еврейский университет / <a href="https://lasil.ru">LaSil/IT</a>
                    </div>
                </div>

            </div>
<!--            <div class="row">-->
<!--                <div class="col-12">-->
<!--                    <button type="button" id="subscribe">Напомнить о миньянах</button>-->
<!--                </div>-->
<!--            </div>-->
        </div>

    <script type='text/javascript'>
        // let oldSeconds = 0;
        // let curDate = new Date();
        // function updateClock() {
        //     let t = new Date();
        //     // обновим страницу чтобы была новая дата
        //     if (t.getDate()!=curDate.getDate()){
        //         window.location.reload();
        //     }
        //     let clockArms = [t.getHours(), t.getMinutes(), t.getSeconds()];
        //     if (clockArms[2] == oldSeconds) return; //секунды не менялись? выйти
        //     oldSeconds = clockArms[2];
        //
        //     let c = document.getElementById('clock');
        //     let ctx = c.getContext('2d');
        //     //очистить канву:
        //     ctx.fillStyle = 'rgba(0, 0, 0, 0)';
        //     ctx.fillRect(0, 0, c.width, c.height);
        //     //нарисовать контур часов:
        //
        //     let x = Math.round(c.width/2);
        //     let y = Math.round(c.height/2);
        //     let r = Math.round(Math.min(x,y))-4;
        //     ctx.beginPath();
        //     ctx.arc(x,y,r,0,2*Math.PI,true);
        //     ctx.fillStyle = 'rgb(255,255,255)';
        //     ctx.fill();
        //
        //     ctx.lineWidth = 4;
        //     ctx.shadowColor = 'rgb(128,0,0)';
        //     ctx.shadowOffsetX = 0;
        //     ctx.shadowOffsetY = 0;
        //     ctx.shadowBlur = 0;
        //     //enableShadow(ctx, false);
        //     ctx.strokeStyle = 'rgb(235,215,180)';
        //     ctx.stroke();
        //     ctx.closePath();
        //
        //     //нарисовать метки циферблата и цифры:
        //     ctx.save();
        //     ctx.textBaseline = 'middle';
        //     ctx.textAlign = 'center';
        //
        //
        //     let delta = Math.max(8,Math.round(r/10)); //для размера шрифта и отсечек
        //     ctx.font = 'bold '+delta+'pt sans-serif';
        //     let u=Math.PI/2;
        //     let r1=r-delta;
        //     for (let i=1; i<=12; i++) {
        //         ctx.beginPath();
        //         let x1 = x+Math.round(r1*Math.cos(u)), //так можно узнать позиции делений циферблата
        //             y1 = y-Math.round(r1*Math.sin(u)),
        //             x2 = x+Math.round(r*Math.cos(u)),
        //             y2 = y-Math.round(r*Math.sin(u));
        //         ctx.strokeStyle = 'rgb(99,99,99)';
        //         ctx.moveTo(x1,y1);
        //         //ctx.lineTo(x2,y2);
        //         u+=Math.PI/6;
        //         ctx.stroke();
        //         ctx.closePath();
        //         ctx.beginPath();
        //         ctx.fillStyle = 'rgb(33,33,33)';
        //         ctx.fillText (''+(13-i),x1,y1); //а так вывести цифры по часовому кругу
        //         ctx.fill();
        //         ctx.closePath();
        //     }
        //     ctx.restore();
        //     //нарисовать стрелки:
        //     clockArms[1] += clockArms[2] / 60;
        //     clockArms[0] += clockArms[1] / 60;
        //     drawClockArm(ctx, x, y, clockArms[0] * 30, 2*r/2.5 - 20, 10, 'navy');
        //     drawClockArm(ctx, x, y, clockArms[1] * 6,  2*r/2.2 - 12, 6, 'darkgreen');
        //     drawClockArm(ctx, x, y, clockArms[2] * 6,  2*r/2.0 - 12,  3, 'darkred');
        // }
        // function drawClockArm(ctx, x,y, degrees, len, lineWidth, style) {
        //     ctx.save();
        //     ctx.lineWidth = lineWidth;
        //     ctx.lineCap = 'round';
        //     ctx.translate(x, y);
        //     ctx.rotate((degrees - 90) * Math.PI / 180);
        //     ctx.strokeStyle = style;
        //     ctx.beginPath();
        //     ctx.moveTo(-len / 10, 0);
        //     ctx.lineTo(len, 0);
        //     ctx.stroke();
        //     ctx.restore();
        // }
    </script>

    <script>
        function addYaaleVeYavo() {
            let date = new Date();
            let maarivHour = <?php echo $firstMaarivTime[0]?>;
            let maarivMinute = <?php echo $firstMaarivTime[1]?>;
            let curHour = date.getHours();
            let curMinute = date.getMinutes();
            // считаем разницу до маарива чтобы поставить таймер на обновление вставки
            let diff = ((maarivHour-curHour)*60+(maarivMinute-curMinute))*60*1000;
            if (diff>0) {
                let marquee = document.getElementById("marquee");
                window.setTimeout(() => {
                    if (!marquee.innerHTML.includes("ЯАЛЕ ВЕЯВО")) {
                        marquee.innerHTML += "<br />ЯАЛЕ ВЕЯВО";
                    }
                }, diff)
            }
        }
        function prepareTomorrow() {
            let date = new Date();
            let maarivHour = <?php echo $firstMaarivTime[0]?>;
            let maarivMinute = <?php echo $firstMaarivTime[1]?>;
            let curHour = date.getHours();
            // let omerDate = '';
            <?php
                if(isset($interval)) {
                    print "
                    // secondDayOfPesakh =" . $secondDayOfPesakh->format('Y-m-d') . "\n" .
                        "// today =" . $selectedDate->format('Y-m-d') . "\n" .
                        "// interval =" . $interval->format('%a') . "\n" .
                        "// days =" . $interval->d . "\n";
                }else{
                    print '// no omer' ."\n";
                }

            ?>
            let curMinute = date.getMinutes();
            // считаем разницу до маарива чтобы поставить таймер на обновление даты
            let diff = ((maarivHour-curHour)*60+(maarivMinute-curMinute))*60*1000;
            if (diff>0) {
                let marquee = document.getElementById("marquee");
                let omer = document.getElementById("omer");
                let jewishDate = document.getElementById("jewishDate");
                window.dateUpdate = window.setTimeout(() => {
                    jewishDate.innerText = '<?php echo $tomorrowJewishDayCT . " " . $heMonth[$tomorrowJewishMonthCTName] . " " . $tomorrowJewishYearCT; ?>';
                    <?php
//                    if($omer+1<50){
//                        $tomorrowOmer = $omer+1;
//                        print "omer.innerText = 'Сегодня $tomorrowOmer день омера';";
//                    }
                    ?>

                }, diff)
            }
        }
        function removeYaaleVeYavo() {
            let date = new Date();
            let maarivHour = <?php echo $firstMaarivTime[0]?>;
            let maarivMinute = <?php echo $firstMaarivTime[1]?>;
            let curHour = date.getHours();
            let curMinute = date.getMinutes();
            // считаем разницу до маарива чтобы поставить таймер на обновление вставки
            let diff = ((maarivHour-curHour)*60+(maarivMinute-curMinute))*60*1000;
            if (diff>0) {
                let marquee = document.getElementById("marquee");
                window.setTimeout(() => {
                    if (marquee.innerHTML.includes("ЯАЛЕ ВЕЯВО")) {
                        marquee.innerHTML = marquee.innerHTML.replace("<br>ЯАЛЕ ВЕЯВО","");
                    }
                }, diff)
            }
        }
    </script>
    <!-- разделили на две части, чтобы часы в любом случае работали -->
    <script>
        //function initClock() {
        //    window.setInterval(updateClock, 333); //интервал обновления - треть секунды
        //    prepareTomorrow();
        //    // ставим обработчик на рош ходеш
        //    <?php
        //    if($jewishDayCT==29 || $jewishDayCT==30){
        //        echo "addYaaleVeYavo();";
        //    }
        //    if($jewishDayCT==1 || $jewishDayCT==30){
        //        echo "removeYaaleVeYavo();";
        //    }
        //    ?>
        //}
        //onload = initClock;
    </script>
    <script>
        // Подгоняем размер шрифта айом йом
        // document.addEventListener("DOMContentLoaded", ()=>{
        //     let advleft = document.getElementById('adverbs_left');
        //     while(advleft.offsetHeight>550){
        //         let style = window.getComputedStyle(advleft, null).getPropertyValue('font-size');
        //         let fontSize = parseFloat(style);
        //         advleft.style.fontSize = (fontSize - 1) + 'px';
        //     }
        // });

    </script>
    <?php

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
//        print "-->";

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
    <noscript>Извините, для работы приложения нужен включённый Javascript</noscript>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>


    </body>
</html>