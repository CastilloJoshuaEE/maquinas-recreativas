<?php
// backend/scripts/hash.php
// echo password_hash("12345678", PASSWORD_DEFAULT);

// Ejecuta esto en un script PHP local
$password = '12345678';
$hash = password_hash($password, PASSWORD_BCRYPT);
echo "Hash: " . $hash . "\n";
?>