# Beget: первая настройка
Работа в demo, релиз через PR в main. Только main после успешных проверок CI или ручного запуска CI на main. Пока нет ключа, публикация пропускается.

Нужен основной SSH-аккаунт с домашним каталогом, внутри которого находится support.rusbahyd.beget.tech/public_html. Отдельный FTP-логин не подходит. Выберите веб-PHP 8.5. Используйте отдельный сайт: index.html, index.php и .htaccess заменяются (первые копии в shared/original). Сделайте резервную копию БД до миграций.

По умолчанию CI проверяет только публичные /api/health и /sites через HTTP на техническом домене. Не вводите пароль по HTTP. Для входа подключите домен с HTTPS к этому же каталогу, задайте его адрес (например, https://support.example.org) в shared/.env как APP_URL и в GitHub Actions → Variables как BEGET_URL. Оставьте SESSION_SECURE_COOKIE=true.

1. В PowerShell из корня проекта создайте отдельный ключ без пароля и скопируйте только публичный ключ в SSH-ключи Beget:
```powershell
ssh-keygen -t ed25519 -f "$HOME/.ssh/support_deploy"
Get-Content "$HOME/.ssh/support_deploy.pub"
```
2. Подставьте имя сервера и SSH-логин из панели. При первом подключении сверьте отпечаток с данными Beget.
```powershell
$server = "HOST"
$login = "LOGIN"
scp -i "$HOME/.ssh/support_deploy" infra/beget.sh "${login}@${server}:support.rusbahyd.beget.tech/deploy.sh"
ssh -t -i "$HOME/.ssh/support_deploy" "$login@$server" "bash support.rusbahyd.beget.tech/deploy.sh init"
ssh-keygen -F $server | Select-String -NotMatch '^#'
```
Введите адрес MySQL и новый пароль по запросу. Скрипт использует php8.5 и БД rusbahyd_support, пользователь с тем же именем. Повторный init не меняет shared/.env. Проверьте права 600. Если CLI называется иначе, измените php_bin в infra/beget.sh перед релизом.
3. В Settings → Secrets and variables → Actions → Repository secrets добавьте BEGET_HOST (имя сервера), BEGET_USER (SSH-логин), BEGET_KEY (содержимое файла support_deploy без .pub, со строками BEGIN и END), BEGET_KNOWN_HOSTS (строка последней команды с ключом сервера).
4. Actions → CI → Run workflow → main. Проверьте шаг публикации и /api/health. Для создания сотрудника по SSH:
```sh
cd ~/support.rusbahyd.beget.tech/current
php8.5 artisan team:create admin@example.test
```
Код backend в releases, current — ссылка на активную версию. .env и storage остаются в shared. Артефакты и старые релизы на хостинге очищайте вручную после проверки. Откат — revert в Git и новый релиз; миграции автоматически не откатываются. Фоновые процессы не запускаются этим workflow.
