<?php
require __DIR__ . '/../includes/auth.php';
require_admin();

$projectId = (int) post_text('project_id');
$decision = post_text('decision');
$reason = post_text('reason');

$errors = [];
if ($decision !== 'approve' && $decision !== 'reject') {
    $errors[] = 'Pilih setuju atau tolak.';
}
if ($decision === 'reject' && mb_strlen($reason) < 3) {
    $errors[] = 'Alasan penolakan wajib diisi (minimal 3 karakter).';
}
if (mb_strlen($reason) > 1000) {
    $errors[] = 'Alasan maksimal 1.000 karakter.';
}

if (!empty($errors)) {
    $_SESSION['flash'] = ['errors' => $errors];
    redirect('/pages/review/');
}

if ($decision === 'reject') {
    $newStatus = 'rejected';
    $message = 'Proyek ditolak.';
} else {
    $newStatus = 'published';
    $message = 'Proyek dipublikasikan.';
}

// The status change and its history row are saved together.
mysqli_begin_transaction($dbc);

// Only one admin can process a project waiting for approval.
$update = mysqli_prepare(
    $dbc,
    "UPDATE projects
     SET status = ?, published_at = IF(? = 'published', NOW(), published_at)
     WHERE id = ? AND status = 'pending_admin'"
);
mysqli_stmt_execute($update, [$newStatus, $newStatus, $projectId]);

if (mysqli_stmt_affected_rows($update) !== 1) {
    mysqli_rollback($dbc);
    $_SESSION['flash'] = ['errors' => ['Proyek ini sudah diproses atau tidak bisa Anda tinjau.']];
    redirect('/pages/review/');
}

$storedReason = $reason;
if ($reason === '') {
    $storedReason = null;
}
$isApproved = 0;
if ($decision === 'approve') {
    $isApproved = 1;
}
mysqli_execute_query(
    $dbc,
    'INSERT INTO project_reviews (project_id, reviewer_id, stage, is_approved, reason) VALUES (?, ?, ?, ?, ?)',
    [$projectId, $user['id'], 'admin', $isApproved, $storedReason]
);

mysqli_commit($dbc);

$_SESSION['flash'] = ['message' => $message];
redirect('/pages/review/');
