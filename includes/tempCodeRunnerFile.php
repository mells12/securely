<?php
$envFilePath = __DIR__ . '/.env';
if (file_exists($envFilePath)) {
    $contents = file_get_contents($envFilePath);
    var_dump($contents); 
} else {
    die('.env file not found!');
}
?>