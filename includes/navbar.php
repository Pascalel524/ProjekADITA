<header>
    <a class="brand" href="<?php echo BASE_URL; ?>/">ProjekAdita</a>
    <nav aria-label="Navigasi utama">
        <?php if ($user === null) { ?>
            <a href="<?php echo BASE_URL; ?>/pages/login/">Masuk</a>
            <a href="<?php echo BASE_URL; ?>/pages/register/">Daftar</a>
        <?php } else { ?>
            <a href="<?php echo BASE_URL; ?>/pages/add-project/">Tambah Projek</a>
            <a href="<?php echo BASE_URL; ?>/pages/my-projects/">Projek Saya</a>
            <a href="<?php echo BASE_URL; ?>/pages/approved-projects/">Cari Projek</a>
            <?php if (is_admin($user)) { ?>
                <a href="<?php echo BASE_URL; ?>/pages/review/">Tinjau Projek</a>
            <?php } ?>
            <span><?php echo h($user['name']); ?> (<?php echo h($user['role']); ?>)</span>
            <form action="<?php echo BASE_URL; ?>/actions/auth_logout.php" method="post">
                <button type="submit">Keluar</button>
            </form>
        <?php } ?>
    </nav>
</header>
