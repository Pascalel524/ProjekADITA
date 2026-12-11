<?php
require __DIR__ . '/../../includes/auth.php';
require_login();

$rawTagIds = $_GET['tags'] ?? [];
$selectedTagIds = [];
if (is_array($rawTagIds)) {
    foreach ($rawTagIds as $rawTagId) {
        if (!is_scalar($rawTagId)) {
            continue;
        }

        $tagId = filter_var($rawTagId, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($tagId !== false) {
            $selectedTagIds[] = $tagId;
        }
    }
}
$selectedTagIds = array_values(array_unique($selectedTagIds));
$selectedTagValues = array_map('strval', $selectedTagIds);

$tagGroups = [];
$result = mysqli_query($dbc, 'SELECT id, name, category FROM tags ORDER BY category, name');
while ($tag = mysqli_fetch_assoc($result)) {
    $tagGroups[$tag['category']][] = $tag;
}
$page_title = 'Projek Saya';
include __DIR__ . '/../../includes/header.php';
?>


<h1>Projek Saya</h1>
<form action="<?php echo BASE_URL; ?>/pages/my-projects/" method="get">
    <fieldset>
        <legend>Filter berdasarkan tag</legend>
        <?php foreach ($tagGroups as $category => $tags) { ?>
            <?php
            $hasTicked = false;
            foreach ($tags as $tag) {
                if (in_array((string) $tag['id'], $selectedTagValues, true)) {
                    $hasTicked = true;
                }
            }
            ?>
            <details <?php if ($hasTicked) { echo 'open'; } ?>>
                <summary><?php echo h($category); ?></summary>
                <?php foreach ($tags as $tag) { ?>
                    <label class="tag-choice">
                        <input type="checkbox" name="tags[]" value="<?php echo h($tag['id']); ?>"
                            <?php if (in_array((string) $tag['id'], $selectedTagValues, true)) { echo 'checked'; } ?>>
                        <?php echo h($tag['name']); ?>
                    </label>
                <?php } ?>
            </details>
        <?php } ?>
    </fieldset>

    <button type="submit">Sortir</button>
</form>
<?php
$statusLabels = [
    'pending_admin' => 'Menunggu persetujuan admin',
    'published' => 'Dipublikasikan',
    'rejected' => 'Ditolak',
];

// reject_reason and tags come from small sub-queries, so each project stays one row.
$filterSql = ' WHERE p.owner_id = ?';
$filterParams = [$user['id']];
if ($selectedTagIds) {
    $placeholders = implode(', ', array_fill(0, count($selectedTagIds), '?'));
    $filterSql .= " AND EXISTS (
                        SELECT 1
                        FROM project_tags pt_filter
                        WHERE pt_filter.project_id = p.id
                          AND pt_filter.tag_id IN ($placeholders)
                    )";
    $filterParams = array_merge($filterParams, $selectedTagIds);
}

$countResult = mysqli_execute_query(
    $dbc,
    'SELECT COUNT(*) AS total FROM projects p' . $filterSql,
    $filterParams
);
$totalProjects = (int) mysqli_fetch_assoc($countResult)['total'];

$pageSize = 10;
$pageInput = $_GET['page'] ?? 1;
$currentPage = 1;
if (is_scalar($pageInput)) {
    $validatedPage = filter_var($pageInput, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($validatedPage !== false) {
        $currentPage = $validatedPage;
    }
}

$totalPages = max(1, (int) ceil($totalProjects / $pageSize));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $pageSize;

$result = mysqli_execute_query(
    $dbc,
    "SELECT p.id, p.project_name, p.status, p.thumbnail_url, p.description, p.selection_method, p.created_at,
        (SELECT r.reason FROM project_reviews r
         WHERE r.project_id = p.id AND r.is_approved = 0
         ORDER BY r.id DESC LIMIT 1) AS reject_reason,
        (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ', ') FROM project_tags pt
         JOIN tags t ON t.id = pt.tag_id
         WHERE pt.project_id = p.id) AS tags
     FROM projects p
     $filterSql
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT ? OFFSET ?",
    array_merge($filterParams, [$pageSize, $offset])
);
$projects = mysqli_fetch_all($result, MYSQLI_ASSOC);

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<?php if (empty($projects)) { ?>
    <?php if ($selectedTagIds) { ?>
        <p>Tidak ada proyek Anda yang cocok dengan tag pilihan.</p>
    <?php } else { ?>
        <p>Belum ada proyek. <a href="<?php echo BASE_URL; ?>/pages/add-project/">Tambah proyek</a></p>
    <?php } ?>
<?php } ?>

<?php foreach ($projects as $project) { ?>
    <article>
        <h2><?php echo h($project['project_name']); ?></h2>
        <p>Status: <strong><?php echo h($statusLabels[$project['status']]); ?></strong></p>

        <?php if ($project['status'] === 'rejected') { ?>
            <p class="errors">Alasan: <?php echo h($project['reject_reason']); ?></p>
        <?php } ?>

        <?php if ($project['thumbnail_url'] !== null) { ?>
            <img src="<?php echo h(BASE_URL . '/' . $project['thumbnail_url']); ?>"
                 alt="Thumbnail <?php echo h($project['project_name']); ?>">
        <?php } ?>

        <p><?php echo nl2br(h($project['description'])); ?></p>
        <p>Metode seleksi: <?php echo h($project['selection_method']); ?></p>
        <p>Tag: <?php echo h($project['tags']); ?></p>
        <p>Diajukan: <?php echo h($project['created_at']); ?></p>
        <button><a href="<?php echo BASE_URL; ?>/pages/edit-project/?id=<?php echo h($project['id']); ?>">Edit</a></button>
        <form action="<?php echo BASE_URL; ?>/actions/project_delete.php" method="post"
              onsubmit="return confirm('Apakah Anda yakin ingin menghapus proyek ini?');">
            <input type="hidden" name="project_id" value="<?php echo h($project['id']); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo h($csrfToken); ?>">
            <button type="submit">Hapus</button>
        </form>
    </article>
<?php } ?>

<?php if ($totalPages > 1) { ?>
    <?php
    $pageLink = function ($page) use ($selectedTagIds) {
        $query = ['page' => $page];
        if ($selectedTagIds) {
            $query['tags'] = $selectedTagIds;
        }
        return BASE_URL . '/pages/my-projects/?' . http_build_query($query);
    };
    $firstPageLink = max(1, $currentPage - 2);
    $lastPageLink = min($totalPages, $currentPage + 2);
    ?>
    <nav aria-label="Navigasi halaman proyek">
        <?php if ($firstPageLink > 1) { ?>
            <a href="<?php echo h($pageLink(1)); ?>">Pertama</a>
        <?php } ?>
        <?php if ($currentPage > 1) { ?>
            <a href="<?php echo h($pageLink($currentPage - 1)); ?>">Sebelumnya</a>
        <?php } ?>

        <?php for ($page = $firstPageLink; $page <= $lastPageLink; $page++) { ?>
            <?php if ($page === $currentPage) { ?>
                <strong aria-current="page"><?php echo h($page); ?></strong>
            <?php } else { ?>
                <a href="<?php echo h($pageLink($page)); ?>"><?php echo h($page); ?></a>
            <?php } ?>
        <?php } ?>

        <?php if ($currentPage < $totalPages) { ?>
            <a href="<?php echo h($pageLink($currentPage + 1)); ?>">Berikutnya</a>
        <?php } ?>
    </nav>
<?php } ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>