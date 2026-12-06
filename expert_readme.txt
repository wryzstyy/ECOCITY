================================================================================
EcoCity — Платформа волонтёрских экологических мероприятий
Инструкция для эксперта / проверяющего (expert_readme.txt)
================================================================================

1. СТРУКТУРА РЕПОЗИТОРИЯ
------------------------
- ecocity/           — веб-приложение на Laravel (PHP 8.2+, Blade SSR, чистый CSS3)
- db/ecocity.sql     — дамп БД MySQL 8.0+ (структура с FK/CHECK/GENERATED + демо-данные)
- db/er-diagram.png  — ER-диаграмма базы данных со всеми таблицами и связями
- .githooks/         — Git-хуки проекта (pre-commit, commit-msg, pre-push)
- expert_readme.txt  — данная инструкция
- decisions.md       — обоснование архитектурных и БД-решений
- CHANGELOG.md       — журнал изменений по версиям (Keep a Changelog)

2. ТРЕБОВАНИЯ К ОКРУЖЕНИЮ
-------------------------
- PHP 8.3+ (или PHP 8.2+, расширение GD с поддержкой WebP, pdo_mysql, mbstring, openssl)
- Composer 2.x
- MySQL 8.0+ (кодировка utf8mb4, сравнение utf8mb4_unicode_ci)
- Git 2.30+

3. ПОШАГОВАЯ УСТАНОВКА И ЗАПУСК
-------------------------------
Шаг 1. Подключить Git-хуки проекта (в корне репозитория):
    git config core.hooksPath .githooks

Шаг 2. Перейти в каталог приложения и установить зависимости:
    cd ecocity
    composer install

Шаг 3. Настроить файл окружения .env:
    cp .env.example .env
    php artisan key:generate

    В файле ecocity/.env указать параметры подключения к MySQL:
        DB_CONNECTION=mysql
        DB_HOST=127.0.0.1        (в Open Server Panel 6 с MySQL-8.4 — 127.0.1.31)
        DB_PORT=3306
        DB_DATABASE=ecocity
        DB_USERNAME=root
        DB_PASSWORD=

        MAIL_MAILER=log
        QUEUE_CONNECTION=database
        APP_LOCALE=ru
        APP_TIMEZONE=UTC
        APP_DISPLAY_TIMEZONE=Asia/Almaty

Шаг 4. Создать две базы данных MySQL (основную и тестовую):
    CREATE DATABASE ecocity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE DATABASE ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

Шаг 5. Выполнить миграции и заполнить демонстрационными данными:
    php artisan migrate:fresh --seed

    Проверка корректности отката миграций:
    php artisan migrate:rollback --step=999
    php artisan migrate --seed

    (Опционально) Заполнение нагрузочными данными (2000 пользователей, 300 команд, 200 мероприятий):
    php artisan db:seed --class=LoadTestSeeder

Шаг 6. Создать символическую ссылку хранилища для загружаемых изображений:
    php artisan storage:link

Шаг 7. Запустить веб-сервер (или настроить виртуальный хост на ecocity/public):
    php artisan serve

Шаг 8. Запуск планировщика (автоматическое закрытие регистрации каждую минуту):
    В разработке:
        php artisan schedule:work
    На сервере (cron):
        * * * * * cd /path/to/ecocity && php artisan schedule:run >> /dev/null 2>&1
    Ручной запуск команды:
        php artisan events:close-registrations

Шаг 9. Запуск обработчика очереди (письма об отмене мероприятий, драйвер database):
    php artisan queue:work database --tries=3

    Письма при MAIL_MAILER=log записываются в:
        ecocity/storage/logs/laravel.log

Шаг 10. Запуск автоматических тестов (выполняются на отдельной БД MySQL ecocity_test):
    php artisan test

4. ДЕМОНСТРАЦИОННЫЕ УЧЁТНЫЕ ЗАПИСИ (ПРИЛОЖЕНИЕ А)
-------------------------------------------------
Администраторы:
- admin@ecocity.wsk   / adminpass   (Администратор EcoCity)
- admin2@ecocity.wsk  / adminpass2  (Второй администратор)

Пользователи (пароль для всех user01..user30: userpass1):
- user01@ecocity.wsk  — капитан команды «Зелёный патруль» (user01..user05, 5 чел.; 2 непрочитанных + 1 прочитанное уведомление)
- user02..user05@ecocity.wsk — участники «Зелёный патруль» (user05 вступил в D-10, отсутствует в снимке мероприятия №5)
- user06@ecocity.wsk  — капитан команды «Чистый берег» (user06..user12, 7 чел.)
- user07..user12@ecocity.wsk — участники «Чистый берег»
- user13@ecocity.wsk  — капитан команды «Эко-десант» (user13..user20, 8 чел.; user19, user20 отсутствовали на мероприятии №5)
- user14..user20@ecocity.wsk — участники «Эко-десант»
- user21@ecocity.wsk  — капитан команды «Листопад» (user21..user23, 3 чел., зарегистрированы на закрытое мероприятие №4)
- user22..user23@ecocity.wsk — участники «Листопад»
- user24@ecocity.wsk  — капитан команды «Городские садовники» (user24..user25, 2 чел., зарегистрированы на №4)
- user25@ecocity.wsk  — участник «Городские садовники»
- user26@ecocity.wsk  — капитан и единственный участник команды «Одиночка» (1 чел.)
- user27@ecocity.wsk  — без команды (ранее состоял в расформированной «Старой гвардии», заявка в «Листопад»)
- user28@ecocity.wsk  — без команды (заявки в «Зелёный патруль» и «Эко-десант»)
- user29@ecocity.wsk  — без команды (создан из одобренной заявки волонтёра; отклонённая заявка в «Чистый берег» в D-2ч)
- user30@ecocity.wsk  — ЗАБЛОКИРОВАН (причина: «Нарушение правил сообщества»)

Тестовые токены приглашений команды «Чистый берег»:
- Активное:     /invite/TESTINVITE0000000000000000000000000000001
- Просроченное: /invite/TESTINVITE0000000000000000000000000000002

5. ПОЛНЫЙ СПИСОК МАРШРУТОВ (REST)
---------------------------------
Публичные маршруты:
- GET    /                                           — Главная страница
- GET    /about                                      — О компании и направления деятельности
- GET    /volunteer                                  — Инструкция и форма предварительной заявки волонтёра
- POST   /volunteer                                  — Отправка заявки волонтёра (только гость, honeypot, rate limit)
- GET    /volunteer/thanks                           — Подтверждение приёма заявки
- GET    /events                                     — Список мероприятий с фильтрами, сортировкой и пагинацией
- GET    /events/{event}                             — Страница мероприятия (черновик -> 404 для не-админа)
- GET    /invite/{token}                             — Страница приглашения в команду (403 для админа, 404 для невалидного)
- GET    /sitemap.xml                                — Динамическая карта сайта
- GET    /robots.txt                                 — Динамический robots.txt

Аутентификация и профиль:
- GET    /register                                   — Форма регистрации (только гость)
- POST   /register                                   — Создание учётной записи
- GET    /login                                      — Форма входа (только гость)
- POST   /login                                      — Вход с ограничением попыток
- POST   /logout                                     — Выход (GET возвращает 405)
- GET    /profile                                    — Профиль и блок «Мои мероприятия»
- PUT    /profile                                    — Обновление имени, телефона и email
- GET    /profile/password                           — Страница смены пароля
- PUT    /profile/password                           — Смена пароля и завершение прочих сессий

Команды, заявки, приглашения (авторизованные пользователи):
- GET    /teams                                      — Список команд
- GET    /teams/new                                  — Форма создания команды (403 для админа)
- POST   /teams                                      — Создание команды
- GET    /teams/{team}                               — Страница команды
- GET    /teams/{team}/edit                          — Редактирование команды (капитан)
- PUT    /teams/{team}                               — Сохранение изменений команды (капитан)
- POST   /teams/{team}/apply                         — Подача заявки на вступление
- POST   /teams/{team}/requests/{joinRequest}/withdraw — Отзыв своей заявки
- POST   /teams/{team}/requests/{joinRequest}/approve  — Одобрение заявки (капитан)
- POST   /teams/{team}/requests/{joinRequest}/reject   — Отклонение заявки (капитан)
- POST   /teams/{team}/members/{member}/kick         — Исключение участника (капитан/админ)
- POST   /teams/{team}/leave                         — Выход из команды / расформирование
- POST   /teams/{team}/transfer-captaincy            — Передача прав капитана с подтверждением пароля
- POST   /teams/{team}/invites                       — Создание ссылки-приглашения (капитан)
- POST   /teams/{team}/invites/{invitation}/revoke   — Досрочный отзыв приглашения (капитан)
- POST   /invite/{token}/accept                      — Подтверждение вступления по приглашению

Регистрация команд на мероприятия:
- POST   /events/{event}/registrations               — Регистрация команды или постановка в лист ожидания (капитан)
- POST   /events/{event}/registrations/cancel        — Отмена регистрации / выход из листа ожидания (капитан)

Уведомления:
- GET    /notifications                              — Список уведомлений пользователя
- POST   /notifications/read-all                     — Отметить все прочитанными
- POST   /notifications/{notificationId}/read        — Отметить одно прочитанным (чужое -> 404)

Функции администратора (403 для обычных пользователей):
- GET    /events/new                                 — Форма создания мероприятия
- POST   /events                                     — Сохранение мероприятия (черновик)
- GET    /events/{event}/edit                        — Форма редактирования (оптимистическая блокировка version)
- PUT    /events/{event}                             — Обновление мероприятия
- DELETE /events/{event}                             — Удаление черновика
- POST   /events/{event}/status                      — Смена статуса мероприятия
- POST   /events/{event}/registrations/{registration}/exclude — Исключение команды с причиной
- POST   /events/{event}/attendance                  — Сохранение отметок присутствия (до 7 дней после окончания)
- GET    /applications                               — Список заявок волонтёров
- POST   /applications/{application}/approve         — Одобрение заявки (транзакция + письмо с временным паролем)
- POST   /applications/{application}/reject          — Отклонение заявки (причина + письмо)
- GET    /users                                      — Список пользователей с фильтрами и сортировкой
- GET    /users/export.csv                           — Потоковый экспорт текущей выборки в CSV (UTF-8 BOM, ';')
- POST   /users/{user}/block                         — Блокировка пользователя с причиной
- POST   /users/{user}/unblock                       — Разблокировка пользователя
- GET    /reports                                    — Сводный отчёт по направлениям (SQL GROUP BY) и Топ-10 волонтёров
- GET    /reports/events/{event}                     — Подробный отчёт по мероприятию
- GET    /reports/events/{event}.csv                 — Потоковый экспорт отчёта по мероприятию в CSV
- GET    /audit                                      — Неизменяемый журнал аудита с фильтрами

6. НАСТРАИВАЕМЫЕ ОГРАНИЧЕНИЯ
----------------------------
Все параметры вынесены в ecocity/config/ecocity.php и читаются через config():
- min_team_size (2)
- max_team_size (10)
- invite_ttl_hours (72)
- invite_max_uses (5)
- reapply_cooldown_hours (24)
- volunteer_form_rate_limit (3)
- login_max_attempts (5)
- stats_cache_minutes (10)

7. ИЗВЕСТНЫЕ ОГРАНИЧЕНИЯ
------------------------
- Письма в тестовой конфигурации записываются в ecocity/storage/logs/laravel.log (MAIL_MAILER=log).
- Для фактической доставки писем об отмене мероприятий должен быть запущен обработчик очереди (php artisan queue:work database).
- Вся интерактивность (включая мобильное меню, фильтры, формы отказа/блокировки на <details>) работает без JavaScript.
