<?php
require __DIR__ . '/../includes/auth.php';
require_login();

$title = post_text('title');
$description = post_text('description');
$requirements = post_text('requirements');
$selectionMethod = post_text('selection_method');

$tagIds = [];
if (isset($_POST['tags']) && is_array($_POST['tags'])) {
    $tagIds = array_unique($_POST['tags']);
}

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
if (count($tagIds) > 10) {
    $errors[] = 'Maksimal 10 tag.';
}

// Only tags from the official list are allowed.
$officialIds = [];
$result = mysqli_query($dbc, 'SELECT id FROM tags');
while ($row = mysqli_fetch_assoc($result)) {
    $officialIds[] = (string) $row['id'];
}
foreach ($tagIds as $tagId) {
    if (!in_array($tagId, $officialIds, true)) {
        $errors[] = 'Tag tidak dikenal.';
        break;
    }
}

// The thumbnail is optional. Its real type is read from the file, never from its name.
$imageExtension = null;
$hasImage = isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE;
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

// Save the picture first, with a random name.
$thumbnailUrl = null;
if (empty($errors) && $imageExtension !== null) {
    $thumbnailUrl = 'assets/images/uploads/' . bin2hex(random_bytes(16)) . '.' . $imageExtension;
    if (!move_uploaded_file($_FILES['thumbnail']['tmp_name'], __DIR__ . '/../' . $thumbnailUrl)) {
        $errors[] = 'Gambar gagal disimpan.';
    }
}

if (!empty($errors)) {
    $_SESSION['flash'] = [
        'errors' => $errors,
        'old' => [
            'title' => $title,
            'description' => $description,
            'requirements' => $requirements,
            'selection_method' => $selectionMethod,
            'tags' => $tagIds,
        ],
    ];
    redirect('/pages/add-project/');
}

// All three tables or none: if a query fails before the commit, nothing is saved.
mysqli_begin_transaction($dbc);

mysqli_execute_query(
    $dbc,
    'INSERT INTO projects (owner_id, project_name, thumbnail_url, description, requirements, selection_method)
     VALUES (?, ?, ?, ?, ?, ?)',
    [$user['id'], $title, $thumbnailUrl, $description, $requirements, $selectionMethod]
);
$projectId = mysqli_insert_id($dbc);

foreach ($tagIds as $tagId) {
    mysqli_execute_query(
        $dbc,
        'INSERT INTO project_tags (project_id, tag_id) VALUES (?, ?)',
        [$projectId, $tagId]
    );
}

mysqli_commit($dbc);

$_SESSION['flash'] = ['message' => 'Proyek berhasil diajukan dan menunggu persetujuan admin.'];
redirect('/pages/my-projects/');
