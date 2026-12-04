<?php

require_once __DIR__ . '/functions.php';

$host = 'localhost';
$dbname = 'acirestoque'; // Or your database name
$user = 'admin'; // Or your database user
$pass = 'admin'; // Or your database password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the database $dbname :" . $e->getMessage());
}

?>