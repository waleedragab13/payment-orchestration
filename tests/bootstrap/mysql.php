<?php

// Keep the MySQL test runner explicitly scoped to the dedicated database.
$database = (string) ($_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: '');
if ($database !== 'engaz_payment_test') {
    throw new RuntimeException('Refusing test bootstrap outside engaz_payment_test.');
}

require dirname(__DIR__, 2).'/vendor/autoload.php';
