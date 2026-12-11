<?php
require __DIR__ . '/../includes/auth.php';

$email = strtolower(post_text('email'));
$password = (string) filter_input(INPUT_POST, 'password');

$result = mysqli_execute_query($dbc, 'SELECT id, password_hash FROM users WHERE email = ?', [$email]);
$account = mysqli_fetch_assoc($result);

if ($account === null || !password_verify($password, $account['password_hash'])) {
    $_SESSION['flash'] = [
        'errors' => ['Email atau kata sandi salah.'],
        'old' => ['email' => $email],
    ];
    redirect('/pages/login/');
}

// A new session id after login, so an id known before login is useless.
session_regenerate_id(true);
$_SESSION['user_id'] = $account['id'];
redirect('/');