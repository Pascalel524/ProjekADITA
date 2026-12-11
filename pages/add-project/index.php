<?php
require __DIR__ . '/../../includes/auth.php';
require_login();

// What was typed before a failed submit; empty on a fresh form.
$old = [
    'title' => '',
    'description' => '',
    'requirements' => '',
    'selection_method' => '',
    'tags' => [],
];
if (isset($flash['old'])) {
    $old = $flash['old'];
}

// The official tags, grouped by study programme.
$tagGroups = [];
$result = mysqli_query($dbc, 'SELECT id, name, category FROM tags ORDER BY category, name');
while ($tag = mysqli_fetch_assoc($result)) {
    $tagGroups[$tag['category']][] = $tag;
}

$page_title = 'Tambah Proyek';
include __DIR__ . '/../../includes/header.php';
?>
<h1>Tambah Proyek</h1>
<form action="<?php echo BASE_URL; ?>/actions/project_create.php" method="post" enctype="multipart/form-data">
    <label for="title">Nama proyek *</label>
    <input type="text" id="title" name="title" required maxlength="120" value="<?php echo h($old['title']); ?>">

    <label for="thumbnail">Thumbnail (JPG, PNG, WEBP, maks. 2 MB)</label>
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
            // Open the groups that already have a ticked tag.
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

    <button type="submit">Ajukan Proyek</button>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
