<?php
require __DIR__ . '/../includes/auth.php';

$name = post_text('name');
$email = strtolower(post_text('email'));
// Passwords are not trimmed.
$password = (string) filter_input(INPUT_POST, 'password');
$confirmPassword = (string) filter_input(INPUT_POST, 'confirm_password');

$errors = [];
if (mb_strlen($name) < 5 || mb_strlen($name) > 80) {
    $errors[] = 'Nama harus 5-80 karakter.';
}
if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Email tidak valid.';
}
// password_hash only uses the first 72 bytes.
if (strlen($password) < 8 || strlen($password) > 72) {
    $errors[] = 'Kata sandi harus 8-72 karakter.';
}
if ($password !== $confirmPassword) {
    $errors[] = 'Konfirmasi kata sandi tidak cocok.';
}

if (empty($errors)) {
    $result = mysqli_execute_query($dbc, 'SELECT id FROM users WHERE email = ?', [$email]);
    if (mysqli_num_rows($result) > 0) {
        $errors[] = 'Email sudah terdaftar.';
    }
}

if (!empty($errors)) {
    $_SESSION['flash'] = [
        'errors' => $errors,
        'old' => ['name' => $name, 'email' => $email],
    ];
    redirect('/pages/register/');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
mysqli_execute_query(
    $dbc,
    'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)',
    [$name, $email, $hash]
);

// $_SESSION['flash'] = ['message' => 'Pendaftaran berhasil. Silakan masuk.'];
// redirect('/pages/login/');

$_SESSION['user_id'] = mysqli_insert_id($dbc);
session_regenerate_id(true);
redirect('/');