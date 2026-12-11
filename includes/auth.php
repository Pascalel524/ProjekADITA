<?php
// Loaded first by every page and action: session, database, logged-in user and small helpers.

define('BASE_URL', '/ProjekAdita');

// Must be the same values as the selection_method column in database/schema.sql.
define('SELECTION_METHODS', [
    'Kurasi Portofolio & CV',
    'Wawancara Langsung',
    'Tes Teknis',
    'First Come First Served',
]);

// Lax: the browser does not send the login cookie with a form posted from another website.
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

require_once __DIR__ . '/../config/database.php';

// Messages and typed values that an action left for the next page. Shown once.
$flash = [];
if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

// Read from the database on every request, so a role change applies at once.
$user = null;
if (isset($_SESSION['user_id'])) {
    $result = mysqli_execute_query($dbc, 'SELECT id, name, role FROM users WHERE id = ?', [$_SESSION['user_id']]);
    $user = mysqli_fetch_assoc($result);
}

// Escape text before printing it into HTML.
function h($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// A trimmed form field. Missing (or not text) counts as empty.
function post_text($key)
{
    if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
        return '';
    }
    // Browsers send line breaks as two characters; count them as one, like the form's maxlength does.
    $text = str_replace("\r\n", "\n", $_POST[$key]);
    return trim($text);
}

function is_admin($user)
{
    if ($user === null) {
        return false;
    }
    return $user['role'] === 'admin';
}

function require_login()
{
    global $user;
    if ($user === null) {
        redirect('/pages/login/');
    }
}

function require_admin()
{
    global $user;
    require_login();
    if (!is_admin($user)) {
        http_response_code(403);
        exit('Halaman ini hanya untuk admin.');
    }
}
