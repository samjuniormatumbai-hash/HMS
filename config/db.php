
<?php

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        // Detect hosting environment
        $server = strtolower($_SERVER['HTTP_HOST'] ?? '');

        $isLocal = (
            $server === 'localhost' ||
            str_starts_with($server, 'localhost:') ||
            str_starts_with($server, '127.0.0.1')
        );

        if ($isLocal) {
            // XAMPP DATABASE SETTINGS
            $host = '127.0.0.1';
            $dbname = 'ihms_db';
            $username = 'root';
            $password = '';
        } else {
            // INFINITYFREE DATABASE SETTINGS
            $host = 'sql101.infinityfree.com';
            $dbname = 'if0_43491034_ihms_db';
            $username = 'if0_43491034';
            $password = 'CTgTfltxprF5mGg';
        }

        try {
            $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";

            self::$instance = new PDO(
                $dsn,
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 10
                ]
            );

            return self::$instance;

        } catch (PDOException $e) {
            error_log(
                'AfyaSmart Database Error: ' . $e->getMessage()
            );

            throw new RuntimeException(
                'Unable to connect to the database. Please check the database configuration.'
            );
        }
    }
}

// Maintain compatibility with existing files using $pdo
try {
    $pdo = Database::getConnection();
} catch (Throwable $e) {
    $pdo = null;
}
