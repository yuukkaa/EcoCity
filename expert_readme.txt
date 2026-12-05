ECOCITY — ИНСТРУКЦИЯ ПО УСТАНОВКЕ, ЗАПУСКУ И ПРОВЕРКЕ
========================================================

1. ТРЕБОВАНИЯ К ОКРУЖЕНИЮ
-------------------------
- PHP 8.2 или новее (расширения: pdo_mysql, mbstring, openssl, gd, fileinfo, ctype, json, tokenizer, xml)
- Composer 2.x
- MySQL 8.0 или новее (кодировка utf8mb4, сравнение utf8mb4_unicode_ci)
- Git 2.30 или новее
- Браузер с поддержкой HTML5/CSS3 (в т. ч. при отключённом JavaScript)

2. ПОШАГОВАЯ УСТАНОВКА И ЗАПУСК
-------------------------------
1) Подключите Git-хуки проекта (из корня репозитория):
   git config core.hooksPath .githooks

2) Установите зависимости Composer:
   composer install

3) Создайте файл окружения и сгенерируйте ключ приложения:
   cp .env.example .env
   php artisan key:generate

4) Настройте подключение к БД MySQL в .env:
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1        (в OSPanel 6 может использоваться 127.0.1.31)
   DB_PORT=3306
   DB_DATABASE=ecocity
   DB_USERNAME=root
   DB_PASSWORD=

   Для почты и очереди в .env задано:
   MAIL_MAILER=log
   QUEUE_CONNECTION=database

5) Создайте базы данных в MySQL:
   CREATE DATABASE ecocity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

6) Выполните миграции и заполните демонстрационными данными:
   php artisan migrate:fresh --seed

7) Создайте символическую ссылку для публичного диска изображений:
   php artisan storage:link

8) Запустите веб-сервер разработки:
   php artisan serve

9) Запустите обработчик очереди (для отправки писем об отмене мероприятий):
   php artisan queue:work database --tries=3

10) Запустите планировщик (автоматическое закрытие регистрации каждую минуту):
    php artisan schedule:work
    (или разовый ручной запуск: php artisan events:close-registrations)

3. ЗАПУСК ТЕСТОВ И НАГРУЗОЧНОГО СИДЕРА
--------------------------------------
- Автоматические тесты (выполняются на базе ecocity_test):
  php artisan test

- Нагрузочный сидер (2000 пользователей, 300 команд, 200 мероприятий):
  php artisan db:seed --class=LoadTestSeeder

- Проверка стиля кода:
  php vendor/bin/pint --test

- Проверка HTTP-маршрутов через Bruno:
  Откройте коллекцию из каталога bruno/ (окружение Local: http://127.0.0.1:8000).

4. УЧЁТНЫЕ ДАННЫЕ ДЕМОНСТРАЦИОННЫХ ПОЛЬЗОВАТЕЛЕЙ
------------------------------------------------
Администраторы:
- admin@ecocity.wsk / adminpass (Администратор EcoCity)
- admin2@ecocity.wsk / adminpass2 (Второй администратор)

Пользователи (пароль для всех: userpass1):
- user01@ecocity.wsk .. user05@ecocity.wsk — «Зелёный патруль» (капитан: user01)
- user06@ecocity.wsk .. user12@ecocity.wsk — «Чистый берег» (капитан: user06)
- user13@ecocity.wsk .. user20@ecocity.wsk — «Эко-десант» (капитан: user13)
- user21@ecocity.wsk .. user23@ecocity.wsk — «Листопад» (капитан: user21)
- user24@ecocity.wsk .. user25@ecocity.wsk — «Городские садовники» (капитан: user24)
- user26@ecocity.wsk — «Одиночка» (капитан и единственный участник)
- user27@ecocity.wsk — без команды (ранее в расформированной «Старая гвардия», заявка в «Листопад»)
- user28@ecocity.wsk — без команды (заявки в «Зелёный патруль» и «Эко-десант»)
- user29@ecocity.wsk — без команды (создан из одобренной заявки; отклонённая заявка в «Чистый берег»)
- user30@ecocity.wsk — заблокирован (причина: «Нарушение правил сообщества»)

Приглашения команды «Чистый берег»:
- Активное: /invite/TESTINVITE0000000000000000000000000000001
- Просроченное: /invite/TESTINVITE0000000000000000000000000000002

5. ПОЛНЫЙ СПИСОК МАРШРУТОВ ПРИЛОЖЕНИЯ
-------------------------------------
Публичные:
- GET  /                                — Главная страница
- GET  /about                           — О компании
- GET  /events                          — Список мероприятий
- GET  /events/{event}                  — Карточка мероприятия
- GET  /volunteer                       — Инструкция и форма предварительной заявки волонтёра
- POST /volunteer                       — Отправка заявки волонтёра
- GET  /volunteer/thanks                — Подтверждение отправки заявки
- GET  /invite/{token}                  — Страница приглашения в команду
- GET  /sitemap.xml                     — Динамическая карта сайта
- GET  /robots.txt                      — Правила индексации

Аутентификация:
- GET  /register                        — Форма регистрации
- POST /register                        — Создание учётной записи
- GET  /login                           — Форма входа
- POST /login                           — Вход в систему
- POST /logout                          — Выход из системы (GET возвращает 405)

Профиль и уведомления (auth):
- GET  /profile                         — Профиль и мои мероприятия
- PUT  /profile                         — Обновление имени, телефона, email
- GET  /profile/password                — Форма смены пароля
- PUT  /profile/password                — Смена пароля и завершение других сессий
- GET  /notifications                   — Список уведомлений
- POST /notifications/{id}/read         — Отметка уведомления прочитанным
- POST /notifications/read-all          — Отметка всех уведомлений прочитанными

Команды и приглашения (auth):
- GET  /teams                           — Список команд
- GET  /teams/new                       — Форма создания команды
- POST /teams                           — Создание команды
- GET  /teams/{team}                    — Страница команды
- GET  /teams/{team}/edit               — Редактирование команды (капитан)
- PUT  /teams/{team}                    — Сохранение изменений команды (капитан)
- POST /teams/{team}/requests           — Подача заявки на вступление
- POST /team-requests/{joinRequest}/withdraw — Отзыв своей заявки
- POST /team-requests/{joinRequest}/approve  — Одобрение заявки (капитан)
- POST /team-requests/{joinRequest}/reject   — Отклонение заявки (капитан)
- POST /teams/{team}/kick/{member}      — Исключение участника (капитан)
- POST /teams/{team}/leave              — Выход из команды
- POST /teams/{team}/transfer-captaincy — Передача прав капитана
- POST /teams/{team}/invites            — Создание ссылки-приглашения (капитан)
- POST /teams/{team}/invites/{invite}/revoke — Отзыв приглашения (капитан)
- POST /invite/{token}                  — Подтверждение вступления по приглашению

Регистрации на мероприятия (auth):
- POST /events/{event}/register             — Регистрация команды (капитан)
- POST /events/{event}/waitlist             — Постановка в лист ожидания (капитан)
- POST /events/{event}/cancel-registration  — Отмена регистрации / выход из листа ожидания

Административные маршруты (auth + admin):
- GET  /events/new                                      — Создание мероприятия
- POST /events                                          — Сохранение мероприятия
- GET  /events/{event}/edit                             — Редактирование мероприятия
- PUT  /events/{event}                                  — Обновление мероприятия (с version)
- DELETE /events/{event}                                — Удаление черновика
- POST /events/{event}/status                           — Смена статуса мероприятия
- POST /events/{event}/registrations/{registration}/exclude — Исключение команды
- POST /events/{event}/attendance                       — Сохранение отметок присутствия
- GET  /applications                                    — Заявки волонтёров
- POST /applications/{application}/approve              — Одобрение заявки волонтёра
- POST /applications/{application}/reject               — Отклонение заявки волонтёра
- GET  /users                                           — Список пользователей
- GET  /users/export.csv                                — Экспорт пользователей в CSV
- POST /users/{user}/block                              — Блокировка пользователя
- POST /users/{user}/unblock                            — Разблокировка пользователя
- GET  /audit                                           — Журнал аудита
- GET  /reports                                         — Сводные отчёты и топ-10 волонтёров
- GET  /reports/events/{event}                          — Отчёт по мероприятию
- GET  /reports/events/{event}.csv                      — Экспорт отчёта мероприятия в CSV

6. ИЗВЕСТНЫЕ ОГРАНИЧЕНИЯ
------------------------
- Письма отправляются через драйвер MAIL_MAILER=log (фиксируются в storage/logs/laravel.log).
- Для фактической доставки писем об отмене мероприятий должен быть запущен обработчик очереди queue:work.
- Все настраиваемые лимиты заданы в config/ecocity.php и могут изменяться без правки кода.
