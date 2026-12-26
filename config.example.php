<?php
/**
 * Local database configuration template for non-Docker (e.g., XAMPP / MAMP) setups.
 * Copy this file to config.php and fill in your local MariaDB/MySQL credentials.
 * When running via Docker Compose, environment variables take precedence.
 */
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'username' => 'root',
    'password' => '',
    'database' => 'BookwormLLC',
];
