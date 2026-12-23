<?php

// Standalone only. Never run RefreshDatabase or accept an existing server.
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

require __DIR__.'/../../vendor/autoload.php';
chdir(dirname(__DIR__, 2));

$bin = $argv[1] ?? getenv('MYSQL_BIN');
$exe = fn ($name) => $bin.DIRECTORY_SEPARATOR.$name.(PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
foreach (['mysqld', 'mysql', 'mysqldump'] as $program) {
    if (! is_file($exe($program))) {
        throw new RuntimeException('Pass the path to the MySQL 8.4 bin directory.');
    }
}
if (is_file('bootstrap/cache/config.php') || ! extension_loaded('pdo_mysql')) {
    throw new RuntimeException('Requires uncached configuration and pdo_mysql.');
}

$files = new Filesystem;
$files->ensureDirectoryExists('storage/framework/testing');
$base = realpath('storage/framework/testing');
$id = bin2hex(random_bytes(10));
$root = $base.DIRECTORY_SEPARATOR.'mysql-'.$id;
$data = $root.DIRECTORY_SEPARATOR.'data';
$db = 'apex_'.$id;
$password = bin2hex(random_bytes(24));
$socket = stream_socket_server('tcp://127.0.0.1:0');
$port = explode(':', stream_socket_get_name($socket, false))[1];
fclose($socket);
if (! mkdir($root, 0700)) {
    throw new RuntimeException('Could not allocate temporary directory.');
}

$options = [$exe('mysqld'), '--no-defaults', '--datadir='.$data, '--console', '--skip-log-bin',
    '--secure-file-priv=NULL', '--mysqlx=OFF', '--bind-address=127.0.0.1', '--port='.$port,
    '--socket='.$root.DIRECTORY_SEPARATOR.'mysql.sock', '--innodb-buffer-pool-size=32M'];
$server = null;
$pdo = null;
try {
    (new Process([...$options, '--initialize-insecure']))->mustRun();
    $init = $root.DIRECTORY_SEPARATOR.'init.sql';
    file_put_contents($init, "ALTER USER 'root'@'localhost' IDENTIFIED BY '$password';\nCREATE DATABASE $db;\nCREATE DATABASE {$db}_restore;\n");
    $server = new Process([...$options, '--init-file='.$init]);
    $server->setTimeout(null)->start();
    $deadline = microtime(true) + 30;
    do {
        if (! $server->isRunning() || microtime(true) > $deadline) {
            throw new RuntimeException('Startup failed. '.$server->getErrorOutput());
        }
        usleep(150000);
        try {
            $connection = new PDO("mysql:host=127.0.0.1;port=$port;dbname=$db", 'root', $password);
        } catch (PDOException) {
            continue;
        }
        if (realpath($connection->query('SELECT @@datadir')->fetchColumn()) !== realpath($data)) {
            throw new RuntimeException('Unexpected server directory.');
        }
        $pdo = $connection;
    } while (! $pdo);
    unlink($init);
    echo 'Isolated MySQL '.$pdo->query('SELECT VERSION()')->fetchColumn().PHP_EOL;

    $env = [
        'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
        'APP_URL' => 'http://localhost', 'DB_CONNECTION' => 'mysql', 'DB_URL' => 'null', 'DB_SOCKET' => '',
        'DB_HOST' => '127.0.0.1', 'DB_PORT' => $port, 'DB_USERNAME' => 'root', 'DB_PASSWORD' => $password,
        'DB_DATABASE' => $db, 'APEX_MYSQL_DATA' => $data, 'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array',
        'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array', 'BCRYPT_ROUNDS' => '4', 'LOG_CHANNEL' => 'stderr',
        'APEX_DEMO_ACCOUNTS' => 'false', 'APEX_DATABASE_UPLOADS' => 'true',
    ];
    $run = new Process([PHP_BINARY, __DIR__.'/scenarios.php'], null, $env);
    $run->mustRun();
    echo $run->getOutput();
    if (! str_ends_with(trim($run->getOutput()), 'Scenarios passed.')) {
        throw new RuntimeException('Scenarios did not finish. '.substr($run->getErrorOutput(), 0, 1500));
    }

    $release = array_replace($env, [
        'APP_ENV' => 'production', 'APP_URL' => 'https://apex.example.test', 'SESSION_SECURE_COOKIE' => 'true',
        'SESSION_DRIVER' => 'database', 'CACHE_STORE' => 'database',
    ]);
    foreach (['apex:initialize', 'apex:preflight'] as $command) {
        (new Process([PHP_BINARY, 'artisan', $command, '--no-interaction'], null, $release))->mustRun();
    }
    echo "Production initialization and preflight passed.\n";

    $client = ['--no-defaults', '--no-login-paths', '--protocol=TCP', '--host=127.0.0.1', '--port='.$port,
        '--user=root', '--default-character-set=utf8mb4'];
    $credentials = ['MYSQL_PWD' => $password];
    $dump = (new Process([$exe('mysqldump'), ...$client, '--single-transaction', '--skip-dump-date', '--order-by-primary', $db], null, $credentials))
        ->mustRun()->getOutput();
    (new Process([$exe('mysql'), ...$client, $db.'_restore'], null, $credentials, $dump))->mustRun();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $read = fn ($schema) => $pdo->query("SELECT * FROM `$schema`.`$table`")->fetchAll(PDO::FETCH_ASSOC);
        $original = $read($db);
        $restored = $read($db.'_restore');
        sort($original);
        sort($restored);
        if ($original !== $restored) {
            throw new RuntimeException("Restore mismatch for $table");
        }
    }
    echo 'Restore matched '.count($tables)." tables.\n";
} finally {
    try {
        if ($pdo && $server->isRunning()) {
            $pdo->exec('SHUTDOWN');
            $deadline = microtime(true) + 30;
            while ($server->isRunning() && microtime(true) < $deadline) {
                usleep(100000);
            }
            if (! $server->isSuccessful()) {
                throw new RuntimeException('Temporary MySQL did not shut down cleanly.');
            }
        }
    } finally {
        $server?->stop();
        if (realpath($root) === $base.DIRECTORY_SEPARATOR.'mysql-'.$id && ! $files->deleteDirectory($root)) {
            throw new RuntimeException("Temporary directory cleanup failed at $root");
        }
    }
}
