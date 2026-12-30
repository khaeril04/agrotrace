<?php
/**
 * SIPAGU — koneksi database & utilitas dasar.
 */

function sipagu_config()
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config.php';
    }
    return $config;
}

function sipagu_timezone()
{
    static $tz = null;
    if ($tz === null) {
        $config = sipagu_config();
        $tz = new DateTimeZone($config['timezone'] ?? 'Asia/Jakarta');
    }
    return $tz;
}

function sipagu_driver()
{
    $env = getenv('SIPAGU_DRIVER');
    if ($env !== false && $env !== '') {
        return strtolower($env);
    }
    $config = sipagu_config();
    return strtolower($config['driver'] ?? 'mysql');
}

function sipagu_pdo()
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = sipagu_config();
    date_default_timezone_set($config['timezone'] ?? 'Asia/Jakarta');

    if (sipagu_driver() === 'sqlite') {
        $path = getenv('SIPAGU_SQLITE_PATH');
        if ($path === false || $path === '') {
            $path = $config['sqlite']['path'] ?? (__DIR__ . '/../database/sipagu.sqlite');
        }
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $needsSeed = !file_exists($path) || filesize($path) === 0;
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        if ($needsSeed) {
            $seedFile = __DIR__ . '/../database/sipagu.sqlite.sql';
            $sql = @file_get_contents($seedFile);
            if ($sql === false) {
                throw new RuntimeException('Berkas skema SQLite tidak ditemukan: database/sipagu.sqlite.sql');
            }
            $pdo->exec($sql);
        }
        return $pdo;
    }

    $m = $config['mysql'];
    $host = getenv('SIPAGU_MYSQL_HOST') ?: $m['host'];
    $port = getenv('SIPAGU_MYSQL_PORT') ?: $m['port'];
    $database = getenv('SIPAGU_MYSQL_DATABASE') ?: $m['database'];
    $username = getenv('SIPAGU_MYSQL_USERNAME') ?: $m['username'];
    $password = getenv('SIPAGU_MYSQL_PASSWORD');
    if ($password === false) {
        $password = $m['password'];
    }
    $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';charset=' . $m['charset'];
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

function sipagu_now_db()
{
    return (new DateTimeImmutable('now', sipagu_timezone()))->format('Y-m-d H:i:s.u');
}

function sipagu_iso_from_db($value)
{
    if ($value === null || $value === '') {
        return null;
    }
    try {
        $dt = new DateTimeImmutable((string) $value, sipagu_timezone());
        return $dt->format('Y-m-d\TH:i:s.vP');
    } catch (Throwable $e) {
        return (string) $value;
    }
}

function sipagu_new_id($prefix)
{
    return $prefix . '-' . bin2hex(random_bytes(5));
}

function sipagu_rupiah($number)
{
    return 'Rp ' . number_format((float) $number, 0, ',', '.');
}

function sipagu_qty($number)
{
    $text = number_format((float) $number, 2, ',', '.');
    $text = rtrim(rtrim($text, '0'), ',');
    return $text === '' ? '0' : $text;
}

class SipaguValidationException extends Exception
{
    /** @var string[] */
    public $errors;

    public function __construct(array $errors, $message = '')
    {
        $this->errors = array_values($errors);
        parent::__construct($message !== '' ? $message : ($this->errors[0] ?? 'Data tidak valid.'));
    }
}

class SipaguForbiddenException extends Exception
{
    /** @var string[] */
    public $errors;

    public function __construct($message = 'Akses ditolak.')
    {
        $this->errors = [$message];
        parent::__construct($message);
    }
}
