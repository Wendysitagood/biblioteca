<?php
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
echo "El hash para la contraseña '$password' es: " . $hashed_password;
?>