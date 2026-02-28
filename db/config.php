<?php
// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'app_38873');
define('DB_USER', 'app_38873');
define('DB_PASS', 'd2654632-5c87-4757-a602-36b9781cab66');
define('PLATFORM_NAME', 'Gatsby');

function db() {
  static $pdo;
  if (!$pdo) {
    try {
      $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      ]);
    } catch (PDOException $e) {
      die("Connection failed: " . $e->getMessage());
    }
  }
  return $pdo;
}
