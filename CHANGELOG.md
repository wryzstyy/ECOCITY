# Журнал изменений (CHANGELOG)

Формат основан на [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/), проект использует семантическое версионирование.

## [Не выпущено]

## [0.1.0] - 2026-12-06

### Добавлено
- Структура репозитория (`ecocity/`, `db/`, `.githooks/`) и Git-хуки (`pre-commit`, `commit-msg`, `pre-push`).
- Конфигурация `config/ecocity.php` и русскоязычные языковые файлы `lang/ru/ecocity.php`, `lang/ru/validation.php`.
- PHP backed enums для ролей, статусов мероприятий, регистраций, заявок и причин выхода из команды.
- Полная схема БД MySQL в 3НФ с внешними ключами, индексами, CHECK-ограничениями и генерируемыми столбцами.
- Модели Eloquent со связями и защитой от массового присваивания.
- Демонстрационные сидеры (`DirectionSeeder`, `DemoDataSeeder`) по Приложению А и нагрузочный сидер `LoadTestSeeder`.
- Ручная аутентификация (`/register`, `/login`, `/logout`), ограничение попыток входа, профиль (`/profile`, `/profile/password`) и принудительный выход заблокированных пользователей.
- Middleware заголовков безопасности (CSP, X-Frame-Options, nosniff, Referrer-Policy).
- Общий адаптивный макет на собственном CSS3, мобильное меню без JavaScript и страницы ошибок 403, 404, 419, 429, 500.
- Базовый набор автоматических тестов (`AuthAndProfileTest`) на тестовой базе MySQL `ecocity_test`.
