<?php
$hash = '$2y$10$0BkqZKvSduIZORzPsoGcJuXVryvmOQVphXoEG53f8vJGlU1xziGji';
$password = '12345678';

if (password_verify($password, $hash)) {
    echo "✓ La contraseña es correcta!\n";
} else {
    echo "✗ La contraseña es incorrecta.\n";
}