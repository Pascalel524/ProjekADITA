<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($page_title); ?> - ProjekAdita</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/global.css">
</head>
<body>
<?php include __DIR__ . '/navbar.php'; ?>
<main>
    <?php if (!empty($flash['message'])) { ?>
        <p class="message" role="status"><?php echo h($flash['message']); ?></p>
    <?php } ?>

    <?php if (!empty($flash['errors'])) { ?>
        <ul class="errors" role="alert">
            <?php foreach ($flash['errors'] as $error) { ?>
                <li><?php echo h($error); ?></li>
            <?php } ?>
        </ul>
    <?php } ?>
