EcoCity • Руководство по запуску и проверке

Быстрый старт в Windows
1. Распакуйте весь архив в любую доступную для записи папку, например на рабочий стол. Откройте папку EcoCity и дважды щёлкните start.bat. Можно создать ярлык на рабочем столе. Если скопировать туда только start.bat, при запуске выберите распакованную папку EcoCity с подпапками tools и ecocity. Первый запуск на новом компьютере требует интернет, Windows x64, curl.exe, tar.exe, PowerShell, среды выполнения Visual C++ x64 и свободных портов 33316 и 8018. На компьютере разработки зависимости уже установлены.
2. Откройте http://127.0.0.1:8018, если браузер не открылся. Оставьте окно работающим. Запускаются локальный сервер, очередь и планировщик. Ctrl+C останавливает процессы в окне. Отдельный MySQL остаётся запущенным до его остановки или перезагрузки Windows.
3. start.bat serve запускает без браузера. start.bat check выполняет тесты. После подготовки окружения artisan.bat route:list и artisan.bat test доступны из корня. В PowerShell добавьте .\ перед именем bat-файла.
4. Данные MySQL остаются в %LOCALAPPDATA%\EcoCity\data. PHP 8.2.12, MySQL 8.0.44 и Composer устанавливаются внутри %LOCALAPPDATA%\EcoCity. Локальные учётные данные находятся в user.local и root.local в том же каталоге. Храните их и ecocity/.env приватно. Повторный запуск применяет миграции и пропускает заполнение непустой базы. Разные копии проекта под одним пользователем Windows разделяют эту базу.
5. Для ручной остановки только экземпляра EcoCity используйте mysqladmin --host=127.0.0.1 --port=33316 -uroot -p shutdown из каталога mysql-8.0.44-winx64/bin, введите пароль из root.local. Для изменения настроек используйте ручную установку.
6. Это учебный запуск на loopback. Для сетевого размещения требуются актуальные обновления компонентов, отдельные секреты, HTTPS и замена демонстрационных паролей.

Исправленный запуск Windows
Для путей с кириллицей start.bat и artisan.bat назначают папке проекта и %LOCALAPPDATA%\EcoCity две свободные буквы дисков через SUBST. Они действуют до выхода из учётной записи Windows. Не отключайте диск, пока работает MySQL. Если SUBST недоступен, запуск использует короткие имена папок Windows, когда они доступны. Файлы остаются в исходной папке. Конфигурация PHP берётся из tools\php.ini через копию в %LOCALAPPDATA%\EcoCity\config. Если MySQL не запустился, проверьте %LOCALAPPDATA%\EcoCity\data\ecocity.err и сообщения в окне. Не удаляйте папку data.

Ручная установка
• PHP 8.2+, расширения Laravel, в том числе pdo_mysql, mbstring, fileinfo, OpenSSL, XML, cURL, GD с WebP. Composer 2, MySQL 8.0 с CHECK (8.0.16 или новее), Git 2.30+. Зависимости зафиксированы в composer.lock. Node.js, сборка JS и CSS не нужны.
• Из корня выполните git config core.hooksPath .githooks. Для PHP в PATH хуки работают напрямую, в Windows предусмотрен запасной путь start.bat.
• Создайте пустые базы ecocity и ecocity_test с CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci. Выдайте локальному пользователю права только на эти базы. Тесты очищают ecocity_test, не храните в ней рабочие данные.
• Перейдите в ecocity. Скопируйте .env.example в .env, укажите DB_HOST, DB_PORT (обычно 3306 при ручной установке), DB_USERNAME, DB_PASSWORD и APP_URL. Оставьте DB_CONNECTION=mysql, DB_DATABASE=ecocity, APP_DEBUG=false, QUEUE_CONNECTION=database и MAIL_MAILER=log. Тестовая база закреплена в phpunit.xml. Проверьте права записи в storage и bootstrap/cache.
• Выполните по порядку
  composer install
  php artisan key:generate
  php artisan migrate --seed
  php artisan storage:link
  php artisan serve --host=127.0.0.1 --port=8018
• В двух дополнительных терминалах из ecocity
  php artisan queue:work --tries=3
  php artisan schedule:work
• Планировщик каждую минуту запускает php artisan events:close-registrations. Письма с временным паролем, отказом и отменой мероприятия видны в storage/logs/laravel.log. Внешняя почта выключена. Журнал может содержать текст временного пароля из тестового письма, его нельзя передавать вместе с проектом.
• Дамп db/ecocity.sql — снимок со статичными датами. Для защиты используйте свежие сидеры. Только на одноразовой базе можно выполнить php artisan migrate:fresh --seed. Команда удаляет все таблицы выбранной базы. Проверка обратимости — php artisan migrate:rollback --step=999.

Демонстрационные учётные записи
admin@ecocity.wsk     adminpass    администратор
admin2@ecocity.wsk    adminpass2   второй администратор
user01@ecocity.wsk … user30@ecocity.wsk    userpass1    единый пароль
Капитаны — 01, 06, 13, 21, 24, 26. Пользователи 27, 28, 29 без команды. Пользователь 30 заблокирован.
Активное приглашение после заполнения базы
/invite/TESTINVITE0000000000000000000000000000001
Просроченное приглашение оканчивается цифрой 2 вместо 1.
Даты мероприятий относительно дня запуска сидера по Asia/Almaty.

Проверки из ecocity
php artisan test
php vendor/bin/pint --test
php tools/race.php
Последняя команда использует только ecocity_test после миграций и сидеров. Запускает десять PHP-процессов с отдельными HTTP-запросами от капитанов и проверяет лимит в десять мест. Выполняйте её отдельно от PHPUnit.
Для замера списков задайте ECO_LOAD=1 и выполните php artisan test --filter LoadTest. Тест создаёт дополнительные данные внутри тестовой транзакции. В PowerShell можно выполнить $env:ECO_LOAD='1', затем тест, затем Remove-Item Env:ECO_LOAD.
Отдельное наполнение тестовой копии — php artisan db:seed --class=LoadTestSeeder. Добавляет 2000 пользователей, 300 команд и 200 мероприятий. Не запускайте на основной базе перед защитой.
Все пользовательские страницы работают без JavaScript. Время ввода и просмотра — Астана. Для смены лимитов изменяйте config/ecocity.php. Не кэшируйте конфигурацию во время демонстрации. После изменения кода перезапустите долгоживущий worker.

Карта маршрутов
GET /, /about, /events, /events/{id}, /volunteer, /volunteer/thanks, /sitemap.xml, /robots.txt.
GET и POST /register, /login, /profile, /profile/password, /invite/{token}.
POST /logout, /volunteer.
GET /teams, /teams/new, /teams/{id}, /teams/{id}/edit.
POST /teams, PUT /teams/{id}.
POST /teams/{id}/apply, /teams/{id}/leave.
POST /teams/{id}/{approved|rejected|withdrawn}/{requestId}.
POST /teams/{id}/{exclude|transfer}/{userId}.
POST /teams/{id}/invitations создаёт ссылку, POST /teams/{id}/invitations/{inviteId} отзывает её.
GET /events/new, /events/{id}/edit. POST /events. PUT и DELETE /events/{id}.
POST /events/{id}/{status|register|wait|withdraw|attendance}, /events/{id}/exclude/{registrationId}.
GET /notifications. POST /notifications/read, /notifications/read/{id}.
GET /users, /users/export.csv, /applications, /audit, /reports, /reports/events/{id}.csv.
POST /users/{id}/block, /applications/{id}.
Детализация отчёта — /reports?event=5. Фильтры периода from и to включают обе даты.

Проверка и передача
Из корня выполните git bundle verify ecocity.bundle. Для восстановления — git clone ecocity.bundle EcoCity-review, затем git switch main, git config core.hooksPath .githooks. Ветки доступны через git branch -a, версии — git tag -n. При необходимости создайте новую копию командой git bundle create ecocity.bundle --all. Не отправляйте .env, vendor, журналы и рабочие базы.
История создана в одном сеансе с помощью Codex. Требование семи календарных дней и пяти дат коммитов не выполнено. Корневой коммит инициализирует репозиторий до первого слияния. Сдача также требует личной устной защиты и самостоятельного изменения в отдельной ветке.
Проверка браузера выполнена в Chrome с отключённым JavaScript. В Firefox Developer Edition без JavaScript проверены главная страница и каталог мероприятий. Полная матрица сценариев в Firefox не проходилась. Полная сертификация WCAG не проводилась. Ссылки на социальные сети демонстрационные.
