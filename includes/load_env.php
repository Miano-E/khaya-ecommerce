<?php
function loadEnv($path) {
    if (!file_exists($path)) {
        die("Error: The .env file was not found at: " . $path);
    }

    $config = parse_ini_file($path);
    $_ENV = array_merge($_ENV, $config);        
}

loadEnv(__DIR__ . '/.env');

?>