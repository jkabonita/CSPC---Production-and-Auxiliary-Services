<?php

// Initialize persistent storage and import a private SQL seed once.
if (getenv('DB_HOST') !== false) {
    $writable = dirname(__DIR__, 2) . '/writable';
    foreach (['cache', 'logs', 'session', 'uploads', 'debugbar'] as $directory) {
        $path = $writable . '/' . $directory;
        if (!is_dir($path) && !mkdir($path, 0770, true) && !is_dir($path)) {
            throw new RuntimeException('Unable to initialize application storage.');
        }
    }
    $seed = getenv('PAXS_DATABASE_SEED');
    $marker = $writable . '/.database-imported';
    if ($seed !== false && $seed !== '' && !is_file($marker)) {
        $lock = fopen($writable . '/.database-import.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('Unable to lock database initialization.');
        }
        try {
            if (!is_file($marker)) {
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                $db = new mysqli(getenv('DB_HOST'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'), getenv('DB_NAME'), (int) (getenv('DB_PORT') ?: 3306));
                $db->set_charset('utf8mb4');
                $tables = (int) $db->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetch_row()[0];
                if ($tables !== 0) {
                    throw new RuntimeException('Database initialization requires an empty database.');
                }
                $sql = base64_decode($seed, true);
                if ($sql === false) {
                    throw new RuntimeException('Invalid database export encoding.');
                }
                $sql = preg_replace('/^DELIMITER[^\r\n]*$/m', '', $sql);
                $sql = preg_replace('/^\$\$\s*$/m', ';', $sql);
                $db->multi_query($sql);
                do {
                    if ($result = $db->store_result()) {
                        $result->free();
                    }
                } while ($db->more_results() && $db->next_result());
                if ($db->query("SHOW COLUMNS FROM student_profiles LIKE 'student_id_office_pending_at'")->num_rows === 0) {
                    $db->query('ALTER TABLE student_profiles ADD student_id_office_pending_at DATETIME NULL');
                }
                $tables = (int) $db->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetch_row()[0];
                file_put_contents($marker, date(DATE_ATOM));
                error_log('ProdAxSys database import completed: ' . $tables . ' tables.');
                $db->close();
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}