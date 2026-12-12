# Пульс · support_parsing

Внутренний реестр сайтов для одной команды. Сотрудники имеют одинаковый доступ ко всем карточкам. Есть вход, создание, поиск и редактирование. Сроки вводятся вручную. Проверки URL и обходы пока не выполняются.

## Windows без Docker и Redis

В терминале проекта нужны PHP 8.5 CLI с pdo_mysql (нужен Composer), pdo_sqlite, mbstring, openssl, fileinfo, XML, Composer 2 и Node.js 24 с npm. Используйте терминал OSPanel с выбранным PHP или PowerShell с настроенным PATH. Проверьте версии через php -v, php --ini, php -m, composer -V и node -v. Если расширение отсутствует, включите его в php.ini именно для CLI и перезапустите терминал.

В корне свежего клона:

```powershell
git config core.hooksPath .githooks
composer install --working-dir=backend
php setup-local.php
php backend/artisan migrate
php backend/artisan team:create admin@example.test
php backend/artisan db:seed
npm.cmd --prefix frontend ci
```

Команда team:create спрашивает имя и пароль от 12 символов. Регистрации в браузере нет. db:seed необязателен: добавит 20 вымышленных сайтов .test, пользователей не создаёт. Кэш и очередь работают через БД. Локальная SQLite хранится в backend/database/database.sqlite.

Запустите из корня в двух разных терминалах и оставьте открытыми:

```powershell
php backend/artisan serve --host=127.0.0.1 --port=8000
```

```powershell
npm.cmd --prefix frontend run dev
```

Откройте [Пульс](http://127.0.0.1:5173/sites). Vite проксирует /api на порт 8000. При следующих запусках нужны только два сервера. Для диагностики очереди отдельно запустите php backend/artisan queue:work и при необходимости php backend/artisan schedule:work. На Windows для очереди без pcntl не рассчитывайте на ограничение времени worker.

**MySQL вместо SQLite:** создайте пустую локальную БД monitor и отдельного пользователя. До миграций вместо php setup-local.php выполните php setup-local.php --mysql, укажите DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME и DB_PASSWORD в backend/.env. Скрипт не меняет существующий .env. Для уже настроенного клона сохраните APP_KEY, поменяйте APP_URL на http://127.0.0.1:5173, DB_CONNECTION на mysql, CACHE_STORE и QUEUE_CONNECTION на database, SESSION_DRIVER на file. Выполните php backend/artisan config:clear, migrate и создайте сотрудника в новой БД. Смена подключения не переносит данные.

При переходе на Docker используйте отдельный клон: ./dev init читает тот же backend/.env и предполагает контейнерные настройки. Не используйте рабочие реквизиты Beget для локальной разработки.

## Запуск с Docker


Нужны Git, Docker с Compose v2 и OpenSSL. В Windows запустите Docker Desktop с интеграцией WSL2, затем откройте Ubuntu. Работайте в домашней директории Linux, чтобы Vite видел изменения файлов.

```bash
git clone https://github.com/RusoBah/support_parsing.git
cd support_parsing
git config core.hooksPath .githooks
./dev init
./dev exec backend php artisan team:create admin@example.test
```

Команда создаёт backend/.env из шаблона, если файла нет, генерирует локальный пароль MySQL и недостающий APP_KEY, ставит зависимости, применяет миграции и запускает сервисы.
Существующий .env должен содержать настройки локальных контейнеров. Не подставляйте рабочую базу. При повторном запуске пароль должен соответствовать существующему тому MySQL.

Откройте [обзор](http://localhost:8080/), [сайты](http://localhost:8080/sites) или [JSON](http://localhost:8080/api/health).
Nginx принимает запросы на 127.0.0.1:8080. Vite и БД не публикуют свои порты.

```bash
./dev ps
./dev logs -f queue scheduler
./dev exec backend php artisan migrate:status
./dev exec backend php artisan monitor:probe
./dev exec backend php artisan monitor:probe --result
./dev exec -e MONITOR_PROBE=true backend php artisan schedule:run
./dev exec backend php artisan monitor:probe --result
```

После выполнения worker выводится источник cli или scheduler и время UTC. Запросите результат повторно через несколько секунд, если видите pending или старое время. Запись хранится 5 минут. Для постоянной диагностики установите MONITOR_PROBE=true в backend/.env и перезапустите scheduler; по умолчанию она выключена.

## Проверки и остановка

```bash
./dev exec backend composer validate --strict
./dev exec backend vendor/bin/pint --test
./dev exec backend php artisan test
./dev exec frontend npm run lint
./dev exec frontend npm run build
./dev down
./dev up -d
```

Обычный down сохраняет тома. При 502 проверьте ./dev logs backend nginx frontend. Если очередь зависла, проверьте ./dev exec backend php artisan queue:failed и логи worker. После изменения PHP-кода перезапустите queue и scheduler через ./dev restart queue scheduler.
При ошибке записи проверьте владельца storage и bootstrap/cache: dev передаёт UID/GID пользователя WSL. Не используйте chmod 777.

## Версии и документация

PHP 8.5, Laravel 13.46.0, MySQL 8.4, Redis 7.4, Predis 3.8, Node 24, Vue 3.5.47, Vue Router 4.6.5, TypeScript 5.9.3, Vite 7.3.8. Зависимости зафиксированы в lock-файлах, контейнеры — по веткам версий.

[Архитектура](docs/architecture.md) · [План](docs/roadmap.md) · [Beget](docs/beget.md) · [Git](docs/git-workflow.md)
