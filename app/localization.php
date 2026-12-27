<?php

function getLocalization($lang): array
{
    $localisation_ru = array(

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
    $localisation_he = array(
            'Shacharit' => '‏שחרית‏‎',
            'Mincha Gdola' => 'מנחה גדולה',
            'Mincha' => 'מנחה',
            'Mincha before sunset' => 'מנחה בזמנה',
            'Maariv at nightfall' => 'מעריב בזמנו',
            'Maariv' => 'מעריב',
            'Dawn' => 'עלות השחר',
            'Sunrise' => 'נץ החמה',
            'Latest shema' => 'סוף זמן קריאת שמע',
            'Midday' => 'חצות היום',
            'Sunset' => 'שקיעת החמה',
            'Nightfall' => 'צאת הכוכבים',
            'Candle lighting' => 'הדלקת נרות',
            'Shabbat ends' => 'יציאת שבת',
            'Yom tov ends' => 'מוצאי יום טוב',
            'Kabbalat shabbat' => 'קבלת שבת',
            'Shacharit shabbat' => 'שחרית בשבת',
            'Shacharit yom tov' => 'שחרית יום טוב',
        'Adv1' => 'שיעור חסידות שבת בבוקר עם&nbsp;הרב&nbsp;הראשי&nbsp;שליט\'\'א',
        'Adv2' => 'שיעור תניא יום ראשון בבוקר עם&nbsp;הרב&nbsp;הראשי&nbsp;שליט\'\'א',
        'Adv3' => 'שיעור גמרא עם הרב מרזל כל בוקר
                                         מיום שני עד שישי',
        'Dedic' => 'לע\'\'נ ר\' ישראל רפאל ב\'\'ר אריה זאב',

    );
    $localisation_en = array(
            'Shacharit' => 'Shacharit',
            'Mincha Gdola' => 'Mincha gedola',
            'Mincha' => 'Mincha',
            'Mincha before sunset' => 'Mincha before sunset',
            'Maariv at nightfall' => 'Maariv at nightfall',
            'Maariv' => 'Maariv',
            'Dawn' => 'Dawn',
            'Sunrise' => 'Sunrise',
            'Latest shema' => 'Latest shema',
            'Midday' => 'Midday',
            'Sunset' => 'Sunset',
            'Nightfall' => 'Nightfall',
            'Candle lighting' => 'Candle lighting',
            'Shabbat ends' => 'Shabbat ends',
            'Yom tov ends' => 'Yom tov ends',
            'Kabbalat shabbat' => 'Kabbalat shabbat',
            'Shacharit shabbat' => 'Shacharit shabbat',
            'Shacharit yom tov' => 'Shacharit yom tov',
            'Adv1' => 'Hasidut lesson from Chief Rabbi of Russia r. Berl Lazar on Shabbat',
            'Adv2' => 'Lesson on Tanya from Chief Rabbi of Russia r. Berl Lazar on Sunday',
            'Adv3' => 'Talmud lesson on weekdays with r.&nbsp;Marzel',
            'Dedic' => 'In memory of r. Yisroel Refoel son of r. Arie Zeev',
    );

    $localisations = [
        'ru' => $localisation_ru,
        'en' => $localisation_en,
        'he' => $localisation_he,
    ];
    // The localisation layer owns supported languages and the default.
    return is_string($lang)
        ? ($localisations[$lang] ?? $localisations['ru'])
        : $localisations['ru'];
}
