# Kinotower — админ-панель онлайн-кинотеатра

Laravel 12 + AdminLTE 3 (подключён через CDN). MySQL 8.4.

## Установка

```bash
git clone <url репозитория> kinotower && cd kinotower
composer install
cp .env.example .env        # DB_HOST=mysql-8.4, при локальном запуске поменяйте на 127.0.0.1
php artisan key:generate
php artisan migrate --seed  # создаст таблицы, справочники и админа по умолчанию
php artisan serve
```

Админ-панель: http://127.0.0.1:8000/admin

Администратор по умолчанию (`AdminSeeder`):

| email | пароль |
|---|---|
| admin@kinotower.local | password |

## Что реализовано

1. Установка Laravel, подключение к БД (`DB_HOST=mysql-8.4`), миграции по умолчанию.
2. Миграции: `genders`, `countries`, `categories`, `users`, `films`, `category_films`, `reviews`, `ratings`, `admins`.
3. Фабрики и сиды для `genders`, `categories`, `countries` (+ `admins`).
4. Модели с отношениями, `SoftDeletes` (categories, users, films, reviews) и `$fillable`.
5. Шаблон AdminLTE: `resources/views/layouts/admin.blade.php`, страница входа и главная.
6. Аутентификация админов: гард `admin`, провайдер `admins`, модель `Admin`,
   `RouteServiceProvider` (префикс `/admin`, группа middleware `admin`), `routes/admin.php`,
   `Admin\AuthController` (`index`, `login`, `logout`).

## Маршруты админки

| Метод | URL | Действие |
|---|---|---|
| GET | /admin/login | форма входа (`AuthController@index`) |
| POST | /admin/login | обработка входа (`AuthController@login`) |
| POST | /admin/logout | выход (`AuthController@logout`) |
| GET | /admin | главная (только для авторизованных) |
