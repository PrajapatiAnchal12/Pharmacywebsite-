<?php
/**
 * Database Configuration File
 * MNC Standard Implementation using PDO
 */

$host = 'localhost';
$username = 'u801097608_boticamodern'; 
$password = 'B@t!c@!@#$%54321'; 
$database = 'u801097608_boticamodern';

try {
    // Secure PDO connection
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
    
    // Set PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    die("Database Connection failed: " . $e->getMessage());
}
?>
