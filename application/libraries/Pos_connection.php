<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Consume the active CI database group while retaining PDO's native parameter
// binding and transaction semantics for the POS model.
class Pos_connection {
    public static function open() {
        require APPPATH.'config/database.php';
        if (is_file(APPPATH.'config/'.ENVIRONMENT.'/database.php')) {
            require APPPATH.'config/'.ENVIRONMENT.'/database.php';
        }
        $group = $db[$active_group] ?? [];
        $host = $group['hostname'] ?? '';
        $port = filter_var($group['port'] ?? 3306, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>65535]]);
        $name = $group['database'] ?? '';
        $charset = $group['char_set'] ?? 'utf8mb4';
        if (!in_array($group['dbdriver'] ?? '', ['mysqli','pdo'], true)
            || !preg_match('/\A[A-Za-z0-9_.:-]+\z/D', $host) || !$port
            || !preg_match('/\A[A-Za-z0-9_-]+\z/D', $name)
            || !preg_match('/\A[A-Za-z0-9_]+\z/D', $charset)) {
            throw new RuntimeException('Konfigurasi MySQL di database.php tidak valid.');
        }
        $dsn = 'mysql:host='.$host.';port='.$port.';dbname='.$name.';charset='.$charset;
        return new PDO($dsn, $group['username'] ?? '', $group['password'] ?? '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
