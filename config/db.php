<?php
/**
 * Fichier : config/db.php
 * Rôle : Connexion PDO à votre base locale phpMyAdmin (LocaFiara)
 */
$host = 'localhost';
$dbname = 'LocaFiara'; // Respecte exactement la casse vue dans phpMyAdmin
$username = 'root';
$password = 'yowane1234'; // Sur XAMPP/LAMP par défaut vide ; mettez votre mot de passe MySQL local si défini

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}