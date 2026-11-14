<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306', 'root', '');
    $pdo->exec('CREATE DATABASE IF NOT EXISTS nongsanvietnam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Database 'nongsanvietnam' created or already exists\n";
} catch(Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
