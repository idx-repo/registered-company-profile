<?php
$db = require __DIR__ . '/db.php';
// Use TEST_DB_NAME if provided, otherwise fall back to DB_NAME / rcp
$testDbHost = getenv('TEST_DB_HOST') ?: (getenv('DB_HOST') ?: '127.0.0.1');
$testDbPort = getenv('TEST_DB_PORT') ?: (getenv('DB_PORT') ?: '3306');
$testDbName = getenv('TEST_DB_NAME') ?: (getenv('DB_NAME') ?: 'rcp');
$db['dsn'] = "mysql:host={$testDbHost};port={$testDbPort};dbname={$testDbName}";

return $db;
