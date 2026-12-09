<?php
/** Kết nối dùng chung cho các Model, theo quy ước Connect của projectCaNhan. */
class Connect {
    private static $con = null;

    public function connect() {
        if (self::$con === null) {
            try {
                $host = getenv('DB_HOST') ?: '127.0.0.1';
                $port = getenv('DB_PORT') ?: '3306';
                $name = getenv('DB_NAME') ?: 'tuyensinh10';
                self::$con = new PDO(
                    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                    getenv('DB_USER') ?: 'root',
                    getenv('DB_PASSWORD') ?: '',
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
                );
            } catch (PDOException $ex) {
                error_log('Không thể kết nối CSDL tuyển sinh: ' . $ex->getMessage());
                return null;
            }
        }
        return self::$con;
    }

    public function disconnect() {
        self::$con = null;
    }
}
