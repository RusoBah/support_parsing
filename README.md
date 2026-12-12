# Пульс · support_parsing

Внутренний мониторинг для команды поддержки. Цель пилота — 20 сайтов.
Сейчас доступна проверка связи интерфейса с API. Карточек, обходов, авторизации и уведомлений пока нет.
Обзор не показывает здоровье сайтов, MySQL или очереди.

## Локальный запуск

Нужны Git, Docker с Compose v2 и OpenSSL. В Windows запустите Docker Desktop с интеграцией WSL2, затем откройте Ubuntu. Работайте в домашней директории Linux, чтобы Vite видел изменения файлов.

```bash
git clone https://github.com/RusoBah/support_parsing.git
cd support_parsing
git config core.hooksPath .githooks
./dev init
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
