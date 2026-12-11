<?php
require __DIR__ . '/../../includes/auth.php';

$oldEmail = '';
if (isset($flash['old']['email'])) {
    $oldEmail = $flash['old']['email'];
}

$page_title = 'Masuk';
include __DIR__ . '/../../includes/header.php';
?>
<h1>Masuk</h1>
<form action="<?php echo BASE_URL; ?>/actions/auth_login.php" method="post">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" required value="<?php echo h($oldEmail); ?>">

    <label for="password">Kata sandi</label>
    <input type="password" id="password" name="password" required>

    <button type="submit">Masuk</button>
</form>
<p>Belum punya akun? <a href="<?php echo BASE_URL; ?>/pages/register/">Daftar</a></p>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
