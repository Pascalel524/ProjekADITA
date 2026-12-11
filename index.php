<?php
require __DIR__ . '/includes/auth.php';

$page_title = 'Beranda';
include __DIR__ . '/includes/header.php';
?>
<h1>ProjekAdita</h1>
<p>Platform kolaborasi proyek kampus.</p>

<?php if ($user === null) { ?>
    <p>
        <a href="<?php echo BASE_URL; ?>/pages/login/">Masuk</a> atau
        <a href="<?php echo BASE_URL; ?>/pages/register/">daftar</a> untuk mengajukan proyek.
    </p>
<?php } else { ?>
    <p>Halo, <?php echo h($user['name']); ?>.</p>
    <ul>
        <li><a href="<?php echo BASE_URL; ?>/pages/add-project/">Tambah proyek</a></li>
        <li><a href="<?php echo BASE_URL; ?>/pages/my-projects/">Lihat projek saya</a></li>
        <li><a href="<?php echo BASE_URL; ?>/pages/approved-project/">Cari Projek</a></li>
        <?php if (is_admin($user)) { ?>
            <li><a href="<?php echo BASE_URL; ?>/pages/review/">Tinjau projek</a></li>
        <?php } ?>
    </ul>
<?php } ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
