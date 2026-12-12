<?php
// Run from the repository root after installing Composer dependencies.
chdir(__DIR__.'/backend');
if (file_exists('.env')) {
    exit("Existing backend/.env preserved. See README for manual configuration.\n");
}
$mysql = in_array('--mysql', $argv, true);
if (!extension_loaded($mysql ? 'pdo_mysql' : 'pdo_sqlite')) {
    fwrite(STDERR, "Enable the selected PDO driver in php.ini first.\n");
    exit(1);
}
$config = [
    'APP_URL' => 'http://127.0.0.1:5173',
    'DB_CONNECTION' => $mysql ? 'mysql' : 'sqlite',
    'DB_HOST' => '127.0.0.1',
    'DB_DATABASE' => $mysql ? 'monitor' : '"'.str_replace('\\', '/', getcwd()).'/database/database.sqlite"',
    'DB_USERNAME' => $mysql ? 'monitor' : '',
    'DB_PASSWORD' => '',
    'CACHE_STORE' => 'database',
    'QUEUE_CONNECTION' => 'database',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
];
$lines = file('.env.example', FILE_IGNORE_NEW_LINES);
foreach ($lines as &$line) {
    $key = explode('=', $line, 2)[0];
    if (isset($config[$key])) {
        $line = $key.'='.$config[$key];
    }
}
if (!$mysql && !touch('database/database.sqlite')) {
    exit(1);
}
$file = fopen('.env', 'x');
if (!$file || !fwrite($file, implode(PHP_EOL, $lines).PHP_EOL)) {
    exit(1);
}
fclose($file);
echo $mysql ? "Set MySQL credentials in backend/.env before migrating.\n" : "SQLite ready.\n";
