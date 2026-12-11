<?php
require __DIR__ . '/../../includes/auth.php';
require_admin();

$result = mysqli_execute_query(
    $dbc,
    "SELECT p.id, p.project_name, p.status, p.thumbnail_url, p.description, p.requirements,
        p.selection_method, p.created_at, u.name AS owner_name,
        (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ', ') FROM project_tags pt
         JOIN tags t ON t.id = pt.tag_id
         WHERE pt.project_id = p.id) AS tags
     FROM projects p
     JOIN users u ON u.id = p.owner_id
     WHERE p.status = 'pending_admin'
     ORDER BY p.created_at, p.id",
    []
);
$projects = mysqli_fetch_all($result, MYSQLI_ASSOC);

$page_title = 'Tinjau Projek';
include __DIR__ . '/../../includes/header.php';
?>
<h1>Tinjau Projek</h1>

<?php if (empty($projects)) { ?>
    <p>Tidak ada proyek yang menunggu tinjauan Anda.</p>
<?php } ?>

<?php foreach ($projects as $project) { ?>
    <?php
    $stageLabel = 'Persetujuan admin';
    $approveLabel = 'Publikasikan';
    ?>
    <article>
        <h2><?php echo h($project['project_name']); ?></h2>
        <p><strong><?php echo h($stageLabel); ?></strong></p>
        <p>Pemilik: <?php echo h($project['owner_name']); ?>, diajukan <?php echo h($project['created_at']); ?></p>

        <?php if ($project['thumbnail_url'] !== null) { ?>
            <img src="<?php echo h(BASE_URL . '/' . $project['thumbnail_url']); ?>"
                 alt="Thumbnail <?php echo h($project['project_name']); ?>">
        <?php } ?>

        <h3>Deskripsi</h3>
        <p><?php echo nl2br(h($project['description'])); ?></p>
        <h3>Persyaratan</h3>
        <p><?php echo nl2br(h($project['requirements'])); ?></p>
        <p>Metode seleksi: <?php echo h($project['selection_method']); ?></p>
        <p>Tag: <?php echo h($project['tags']); ?></p>

        <form action="<?php echo BASE_URL; ?>/actions/project_review.php" method="post">
            <input type="hidden" name="project_id" value="<?php echo h($project['id']); ?>">

            <label for="reason-<?php echo h($project['id']); ?>">Alasan (wajib jika menolak)</label>
            <textarea id="reason-<?php echo h($project['id']); ?>" name="reason" rows="2"
                      maxlength="1000"></textarea>

            <button type="submit" name="decision" value="approve"><?php echo h($approveLabel); ?></button>
            <button type="submit" name="decision" value="reject" class="danger">Tolak</button>
        </form>
    </article>
<?php } ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
