<?php
declare(strict_types=1);

/**
 * SQLite is the default for the local portfolio demo.
 * MySQL remains available with LIVRARIA_DB_DRIVER=mysql and LIVRARIA_DB_* settings.
 */
$driver = strtolower(trim((string) (getenv('LIVRARIA_DB_DRIVER') ?: 'sqlite')));

try {
    if ($driver === 'sqlite') {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException('A extensão PDO_SQLITE não está habilitada no PHP.');
        }

        $databasePath = trim((string) (getenv('LIVRARIA_DB_PATH') ?: ''));
        if ($databasePath === '') {
            $databasePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.local-data'
                . DIRECTORY_SEPARATOR . 'livraria-demo.sqlite';
        }

        $databaseDirectory = dirname($databasePath);
        if (!is_dir($databaseDirectory)
            && !mkdir($databaseDirectory, 0700, true)
            && !is_dir($databaseDirectory)) {
            throw new RuntimeException('Não foi possível criar a pasta privada do banco local.');
        }

        $con = new PDO('sqlite:' . $databasePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $con->exec('PRAGMA foreign_keys = ON');
        $con->exec('PRAGMA busy_timeout = 5000');
    } elseif ($driver === 'mysql') {
        $required = ['LIVRARIA_DB_HOST', 'LIVRARIA_DB_PORT', 'LIVRARIA_DB_NAME', 'LIVRARIA_DB_USER', 'LIVRARIA_DB_PASSWORD'];
        $settings = [];
        foreach ($required as $setting) {
            $value = getenv($setting);
            if ($value === false && $setting === 'LIVRARIA_DB_PASSWORD') {
                $value = '';
            }
            if ($value === false || ($setting !== 'LIVRARIA_DB_PASSWORD' && trim($value) === '')) {
                throw new RuntimeException('Configuração MySQL incompleta: ' . $setting);
            }
            $settings[$setting] = $value;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $settings['LIVRARIA_DB_HOST'],
            $settings['LIVRARIA_DB_PORT'],
            $settings['LIVRARIA_DB_NAME']
        );
        $con = new PDO($dsn, $settings['LIVRARIA_DB_USER'], $settings['LIVRARIA_DB_PASSWORD'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } else {
        throw new RuntimeException('Driver inválido. Use sqlite ou mysql.');
    }
} catch (Throwable $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco. Verifique o driver e as extensões PHP configuradas.');
}
