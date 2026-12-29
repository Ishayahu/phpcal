# PHP Calendar

В репозитории два приложения с независимыми Composer-зависимостями.

## Локальное табло (Legacy)

Существующие board*.php используют composer.json, composer.lock и vendor/. Версия php-zmanim остаётся 3.0.1 по lock-файлу. Из корня репозитория:

```sh
composer install --no-dev --optimize-autoloader
```

Не выполнять composer update для локального табло при обновлении веб-календаря.

## Веб-календарь

index.php и app/ используют composer-web.json, composer-web.lock и vendor-web/. Целевая версия php-zmanim — 4.x. Требуются PHP и расширения calendar, bcmath, mbstring (и остальные расширения согласно Composer).

После клонирования или обновления проверенного master:

```sh
env COMPOSER=composer-web.json composer install --no-dev --optimize-autoloader
env COMPOSER=composer-web.json composer check-platform-reqs --no-dev
php -l index.php
```

Production: /usr/local/www/sites/zmanim.lasil.ru, FreeBSD, Apache, www:web. Сохранять локальные minha-dated.csv и maariv-dated.csv при обновлении. Не публиковать до успешного CI. Вывод ошибок посетителям выключен, журналирование включено. Автоматический деплой и оповещения: issues #9 и #8.

## Обновление веб-зависимостей (только в ветке разработки)

```sh
env COMPOSER=composer-web.json composer outdated
env COMPOSER=composer-web.json composer update --with-all-dependencies
```

Коммитить composer-web.lock после проверки API и регрессии. Не изменять эталоны вычислений без отдельного согласования. Не менять legacy composer.lock.
