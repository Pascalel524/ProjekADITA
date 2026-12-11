<?php
require __DIR__ . '/../../includes/auth.php';
require_login();

$rawProjectId = $_GET['id'] ?? null;
$projectId = false;
if (is_scalar($rawProjectId)) {
    $projectId = filter_var($rawProjectId, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
}

if ($projectId === false) {
    $_SESSION['flash'] = ['errors' => ['ID proyek tidak valid.']];
    redirect('/pages/my-projects/');
}

$result = mysqli_execute_query(
    $dbc,
    'SELECT id, project_name, thumbnail_url, description, requirements, selection_method
     FROM projects
     WHERE id = ? AND owner_id = ?',
    [$projectId, $user['id']]
);
$project = mysqli_fetch_assoc($result);
if ($project === null) {
    $_SESSION['flash'] = ['errors' => ['Proyek tidak ditemukan atau bukan milik Anda.']];
    redirect('/pages/my-projects/');
}

$old = [
    'title' => $project['project_name'],
    'description' => $project['description'],
    'requirements' => $project['requirements'] ?? '',
    'selection_method' => $project['selection_method'],
    'tags' => [],
];

$tagResult = mysqli_execute_query(
    $dbc,
    'SELECT tag_id FROM project_tags WHERE project_id = ?',
    [$projectId]
);
while ($tag = mysqli_fetch_assoc($tagResult)) {
    $old['tags'][] = (string) $tag['tag_id'];
}

if (
    isset($flash['old']['project_id'])
    && (string) $flash['old']['project_id'] === (string) $projectId
) {
    $old = $flash['old'];
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$tagGroups = [];
$result = mysqli_query($dbc, 'SELECT id, name, category FROM tags ORDER BY category, name');
while ($tag = mysqli_fetch_assoc($result)) {
    $tagGroups[$tag['category']][] = $tag;
}

$page_title = 'Edit Proyek';
include __DIR__ . '/../../includes/header.php';
?>
<h1>Edit Proyek</h1>

<form action="<?php echo BASE_URL; ?>/actions/project_update.php" method="post" enctype="multipart/form-data">
    <input type="hidden" name="project_id" value="<?php echo h($projectId); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo h($csrfToken); ?>">

    <label for="title">Nama proyek *</label>
    <input type="text" id="title" name="title" required maxlength="120" value="<?php echo h($old['title']); ?>">

    <?php if ($project['thumbnail_url'] !== null) { ?>
        <p>Thumbnail saat ini:</p>
        <img src="<?php echo h(BASE_URL . '/' . $project['thumbnail_url']); ?>"
             alt="Thumbnail <?php echo h($project['project_name']); ?>">
    <?php } ?>
    <label for="thumbnail">Ganti thumbnail (JPG, PNG, WEBP, maks. 2 MB; kosongkan untuk mempertahankan)</label>
    <input type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp">

    <label for="description">Deskripsi proyek * (minimal 50 karakter)</label>
    <textarea id="description" name="description" rows="6" required minlength="50"
              maxlength="10000"><?php echo h($old['description']); ?></textarea>

    <label for="requirements">Persyaratan anggota / kebutuhan</label>
    <textarea id="requirements" name="requirements" rows="4"
              maxlength="5000"><?php echo h($old['requirements']); ?></textarea>

    <label for="selection_method">Metode seleksi</label>
    <select id="selection_method" name="selection_method">
        <?php foreach (SELECTION_METHODS as $method) { ?>
            <option value="<?php echo h($method); ?>"
                <?php if ($method === $old['selection_method']) { echo 'selected'; } ?>>
                <?php echo h($method); ?>
            </option>
        <?php } ?>
    </select>

    <fieldset>
        <legend>Tag proyek (maksimal 10)</legend>
        <?php foreach ($tagGroups as $category => $tags) { ?>
            <?php
            $hasTicked = false;
            foreach ($tags as $tag) {
                if (in_array((string) $tag['id'], $old['tags'], true)) {
                    $hasTicked = true;
                }
            }
            ?>
            <details <?php if ($hasTicked) { echo 'open'; } ?>>
                <summary><?php echo h($category); ?></summary>
                <?php foreach ($tags as $tag) { ?>
                    <label class="tag-choice">
                        <input type="checkbox" name="tags[]" value="<?php echo h($tag['id']); ?>"
                            <?php if (in_array((string) $tag['id'], $old['tags'], true)) { echo 'checked'; } ?>>
                        <?php echo h($tag['name']); ?>
                    </label>
                <?php } ?>
            </details>
        <?php } ?>
    </fieldset>

    <button type="submit">Simpan Perubahan</button>
    <a href="<?php echo BASE_URL; ?>/pages/my-projects/">Batal</a>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>