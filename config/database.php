<?php

$db_host = getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost';
$db_user = getenv('DB_USER') !== false ? getenv('DB_USER') : 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'ecommerce_db';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {

    die('Database connection failed. Please make sure MySQL is running '
        . 'and database credentials in config/database.php are correct.');
}

