<?php
require __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'] = ['errors' => ['Gunakan formulir edit proyek untuk menyimpan perubahan.']];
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
    redirect('/pages/edit-project/?id=' . rawurlencode((string) $projectId));
}

$title = post_text('title');
$description = post_text('description');
$requirements = post_text('requirements');
$selectionMethod = post_text('selection_method');
$errors = [];

if ($title === '') {
    $errors[] = 'Nama proyek tidak boleh kosong.';
}
if (mb_strlen($title) > 120) {
    $errors[] = 'Nama proyek maksimal 120 karakter.';
}
if (mb_strlen($description) < 50) {
    $errors[] = 'Deskripsi proyek minimal harus 50 karakter.';
}
if (mb_strlen($description) > 10000) {
    $errors[] = 'Deskripsi maksimal 10.000 karakter.';
}
if (mb_strlen($requirements) > 5000) {
    $errors[] = 'Persyaratan maksimal 5.000 karakter.';
}
if (!in_array($selectionMethod, SELECTION_METHODS, true)) {
    $errors[] = 'Metode seleksi tidak dikenal.';
}

$tagIds = [];
$rawTagIds = $_POST['tags'] ?? [];
if (!is_array($rawTagIds)) {
    $errors[] = 'Daftar tag tidak valid.';
} else {
    foreach ($rawTagIds as $rawTagId) {
        if (!is_scalar($rawTagId)) {
            $errors[] = 'Daftar tag tidak valid.';
            continue;
        }

        $tagId = filter_var($rawTagId, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($tagId === false) {
            $errors[] = 'Tag tidak dikenal.';
        } else {
            $tagIds[] = $tagId;
        }
    }
}
$tagIds = array_values(array_unique($tagIds));
if (count($tagIds) > 10) {
    $errors[] = 'Maksimal 10 tag.';
}

$officialTagIds = [];
$tagResult = mysqli_query($dbc, 'SELECT id FROM tags');
while ($tag = mysqli_fetch_assoc($tagResult)) {
    $officialTagIds[] = (int) $tag['id'];
}
foreach ($tagIds as $tagId) {
    if (!in_array($tagId, $officialTagIds, true)) {
        $errors[] = 'Tag tidak dikenal.';
        break;
    }
}

$imageExtension = null;
$hasImage = isset($_FILES['thumbnail'])
    && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE;
if ($hasImage) {
    $upload = $_FILES['thumbnail'];
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Thumbnail maksimal 2 MB.';
    } else {
        $info = getimagesize($upload['tmp_name']);
        if ($info === false || !isset($extensions[$info['mime']])) {
            $errors[] = 'Thumbnail harus berupa gambar JPG, PNG, atau WEBP.';
        } else {
            $imageExtension = $extensions[$info['mime']];
        }
    }
}

if (!empty($errors)) {
    $_SESSION['flash'] = [
        'errors' => $errors,
        'old' => [
            'project_id' => $projectId,
            'title' => $title,
            'description' => $description,
            'requirements' => $requirements,
            'selection_method' => $selectionMethod,
            'tags' => array_map('strval', $tagIds),
        ],
    ];
    redirect('/pages/edit-project/?id=' . rawurlencode((string) $projectId));
}

$newThumbnailUrl = null;
if ($imageExtension !== null) {
    $newThumbnailUrl = 'assets/images/uploads/' . bin2hex(random_bytes(16)) . '.' . $imageExtension;
    if (!move_uploaded_file($_FILES['thumbnail']['tmp_name'], __DIR__ . '/../' . $newThumbnailUrl)) {
        $_SESSION['flash'] = [
            'errors' => ['Gambar gagal disimpan.'],
            'old' => [
                'project_id' => $projectId,
                'title' => $title,
                'description' => $description,
                'requirements' => $requirements,
                'selection_method' => $selectionMethod,
                'tags' => array_map('strval', $tagIds),
            ],
        ];
        redirect('/pages/edit-project/?id=' . rawurlencode((string) $projectId));
    }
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
    if ($newThumbnailUrl !== null) {
        unlink(__DIR__ . '/../' . $newThumbnailUrl);
    }
    $_SESSION['flash'] = ['errors' => ['Proyek tidak ditemukan atau bukan milik Anda.']];
    redirect('/pages/my-projects/');
}

$thumbnailUrl = $newThumbnailUrl ?? $project['thumbnail_url'];
mysqli_execute_query(
    $dbc,
    "UPDATE projects
     SET project_name = ?, description = ?, requirements = ?, selection_method = ?,
         thumbnail_url = ?, status = 'pending_admin', published_at = NULL
     WHERE id = ? AND owner_id = ?",
    [$title, $description, $requirements, $selectionMethod, $thumbnailUrl, $projectId, $user['id']]
);

mysqli_execute_query($dbc, 'DELETE FROM project_tags WHERE project_id = ?', [$projectId]);
foreach ($tagIds as $tagId) {
    mysqli_execute_query(
        $dbc,
        'INSERT INTO project_tags (project_id, tag_id) VALUES (?, ?)',
        [$projectId, $tagId]
    );
}

mysqli_commit($dbc);

$message = 'Perubahan proyek disimpan dan dikirim kembali untuk persetujuan admin.';
$oldThumbnailUrl = $project['thumbnail_url'];
if (
    $newThumbnailUrl !== null
    && $oldThumbnailUrl !== null
    && preg_match('~\Aassets/images/uploads/[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $oldThumbnailUrl)
) {
    $oldThumbnailPath = __DIR__ . '/../' . $oldThumbnailUrl;
    if (is_file($oldThumbnailPath) && !unlink($oldThumbnailPath)) {
        $message .= ' Namun thumbnail lama gagal dihapus.';
    }
}

$_SESSION['flash'] = ['message' => $message];
redirect('/pages/my-projects/');
