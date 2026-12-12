# Подготовка Beget

Уточните тип тарифа, наличие Redis, ограничения фоновых процессов и Cron. Репозиторий не содержит настроек конкретного аккаунта. До запуска командной авторизации не размещайте данные клиентов в публичном доступе.

## Виртуальный хостинг

1. Выберите PHP 8.5 для сайта и проверьте отдельно CLI: php -v, php -m. Проверьте PDO MySQL, mbstring, XML и composer check-platform-reqs. Далее php означает именно бинарник 8.5.
2. Создайте отдельную БД MySQL 8.4 и пользователя. Код приложения и backend/.env размещайте вне публичной директории. Корень сайта — backend/public. Сборку frontend/dist перенесите в public, сохранив index.php. Настройте правила так, чтобы /api/* проходил через index.php, статические файлы отдавались напрямую, а маршруты SPA, включая /sites, открывали index.html. Стандартного Laravel .htaccess для этого недостаточно.
3. В backend/.env задайте APP_ENV=production, APP_DEBUG=false, APP_URL с HTTPS, LOG_CHANNEL=daily и реальные параметры БД и Redis. В backend выполните composer install --no-dev --optimize-autoloader, php artisan key:generate только при первом запуске, затем php artisan migrate --force и php artisan config:cache. Проверьте права на storage и bootstrap/cache.
4. Если Redis не предоставлен, возможен резервный режим QUEUE_CONNECTION=database и CACHE_STORE=database на стандартных миграциях. Пересоберите кэш конфигурации. Это альтернатива для ограниченного тарифа; штатная конфигурация проекта использует Redis.
5. Если разрешён Cron с минутным шагом, запускайте из backend команду php artisan schedule:run каждую минуту. Для отдельного короткого worker при наличии flock: flock -n storage/worker.lock php artisan queue:work --stop-when-empty --max-time=45 --timeout=30 --tries=3. Используйте абсолютные пути в панели. Проверьте поддержку pcntl и лимиты времени тарифа: max-time применяется между заданиями. При недоступности нужных функций используйте VPS.
6. Проверьте /api/health, прямое открытие /sites, monitor:probe и результат после Cron. Node и Vite на сервере не требуются: npm ci и npm run build выполняются в frontend перед загрузкой.

## VPS

Подготовьте production-конфигурацию Nginx с TLS и статической сборкой Vue, закрытыми MySQL/Redis и менеджером процессов для queue:work. Используйте один schedule:run через Cron или один schedule:work. После релиза перезапускайте worker. Локальный compose.yaml с Vite для production не предназначен.
