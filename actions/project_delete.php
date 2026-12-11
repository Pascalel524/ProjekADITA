<?php
require __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'] = [
        'errors' => ['Gunakan tombol Hapus di halaman Proyek Saya untuk menghapus proyek.'],
    ];
    redirect('/pages/my-projects/');
}

$projectId = filter_var(post_text('project_id'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$csrfToken = post_text('csrf_token');

if ($projectId === false) {
    $_SESSION['flash'] = ['errors' => ['ID proyek tidak valid.']];
    redirect('/pages/my-projects/');
}

if (
    !isset($_SESSION['csrf_token'])
    || !is_string($_SESSION['csrf_token'])
    || $csrfToken === ''
    || !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    $_SESSION['flash'] = ['errors' => ['Permintaan tidak valid. Muat ulang halaman lalu coba lagi.']];
    redirect('/pages/my-projects/');
}

mysqli_begin_transaction($dbc);
$projectResult = mysqli_execute_query(
    $dbc,
    'SELECT thumbnail_url FROM projects WHERE id = ? AND owner_id = ? FOR UPDATE',
    [$projectId, $user['id']]
);
$project = mysqli_fetch_assoc($projectResult);

if ($project === null) {
    mysqli_rollback($dbc);
    $_SESSION['flash'] = ['errors' => ['Proyek tidak ditemukan atau bukan milik Anda.']];
    redirect('/pages/my-projects/');
}

mysqli_execute_query(
    $dbc,
    'DELETE FROM projects WHERE id = ? AND owner_id = ?',
    [$projectId, $user['id']]
);
if (mysqli_affected_rows($dbc) !== 1) {
    mysqli_rollback($dbc);
    $_SESSION['flash'] = ['errors' => ['Proyek tidak dapat dihapus.']];
    redirect('/pages/my-projects/');
}

mysqli_commit($dbc);

$message = 'Proyek berhasil dihapus.';
$thumbnailUrl = $project['thumbnail_url'];
if ($thumbnailUrl !== null && preg_match('~\Aassets/images/uploads/[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $thumbnailUrl)) {
    $thumbnailPath = __DIR__ . '/../' . $thumbnailUrl;
    if (is_file($thumbnailPath) && !unlink($thumbnailPath)) {
        $message .= ' Namun file thumbnail gagal dihapus.';
    }
}

$_SESSION['flash'] = ['message' => $message];
redirect('/pages/my-projects/');