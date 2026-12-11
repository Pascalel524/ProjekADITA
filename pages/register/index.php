<?php
require __DIR__ . '/../../includes/auth.php';

$old = ['name' => '', 'email' => ''];
if (isset($flash['old'])) {
    $old = $flash['old'];
}

$page_title = 'Daftar';
include __DIR__ . '/../../includes/header.php';
?>
<h1>Daftar</h1>
<form action="<?php echo BASE_URL; ?>/actions/auth_register.php" method="post">
    <label for="name">Nama</label>
    <input type="text" id="name" name="name" required minlength="5" maxlength="80"
           value="<?php echo h($old['name']); ?>">

    <label for="email">Email</label>
    <input type="email" id="email" name="email" required maxlength="190" value="<?php echo h($old['email']); ?>">

    <label for="password">Kata sandi (minimal 8 karakter)</label>
    <input type="password" id="password" name="password" required minlength="8" maxlength="72">

    <label for="confirm_password">Ulangi kata sandi</label>
    <input type="password" id="confirm_password" name="confirm_password" required minlength="8" maxlength="72">

    <button type="submit">Daftar</button>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
