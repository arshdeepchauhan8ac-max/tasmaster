<?php
// php/tasks.php  — Task CRUD API
// Tasks table columns: id, user_id, title, description, status, priority, due_date, category, created_at, updated_at

ini_set('display_errors', '0');
error_reporting(0);

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (!headers_sent()) header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $err['message']]);
    }
});

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$uid    = current_user_id();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db     = get_db();

function ok(array $d = []): void { echo json_encode(['success' => true] + $d); exit; }
function err(string $m, int $c = 400): void {
    http_response_code($c);
    echo json_encode(['success' => false, 'message' => $m]);
    exit;
}
function clean(string $v): string { return trim(htmlspecialchars($v, ENT_QUOTES, 'UTF-8')); }

switch ($action) {

    /* ── LIST ── */
    case 'list':
        $where  = ['user_id = :uid'];
        $params = [':uid' => $uid];

        if (!empty($_GET['status']))   { $where[] = 'status = :status';     $params[':status']   = $_GET['status']; }
        if (!empty($_GET['priority'])) { $where[] = 'priority = :priority'; $params[':priority'] = $_GET['priority']; }
        if (!empty($_GET['category'])) { $where[] = 'category = :cat';      $params[':cat']      = $_GET['category']; }
        if (!empty($_GET['search']))   {
            $where[] = '(title LIKE :s OR description LIKE :s)';
            $params[':s'] = '%' . $_GET['search'] . '%';
        }

        $priOrder = "FIELD(priority,'urgent','high','medium','low')";
        $sql  = 'SELECT * FROM tasks WHERE ' . implode(' AND ', $where)
              . " ORDER BY $priOrder, due_date ASC, created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        ok(['tasks' => $stmt->fetchAll()]);

    /* ── GET single ── */
    case 'get':
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $db->prepare('SELECT * FROM tasks WHERE id=:id AND user_id=:uid');
        $stmt->execute([':id' => $id, ':uid' => $uid]);
        $task = $stmt->fetch();
        if (!$task) err('Task not found.', 404);
        ok(['task' => $task]);

    /* ── CREATE ── */
    case 'create':
        if ($method !== 'POST') err('Method not allowed.', 405);
        $b = json_decode(file_get_contents('php://input'), true) ?? [];

        $title    = clean($b['title']       ?? '');
        $desc     = clean($b['description'] ?? '');
        $status   = in_array($b['status']   ?? '', ['todo','in_progress','done'])        ? $b['status']   : 'todo';
        $priority = in_array($b['priority'] ?? '', ['low','medium','high','urgent'])     ? $b['priority'] : 'medium';
        $category = clean($b['category']    ?? '');
        $due_date = !empty($b['due_date'])   ? $b['due_date'] : null;

        if ($title === '') err('Title is required.');

        $stmt = $db->prepare(
            'INSERT INTO tasks (user_id, title, description, status, priority, category, due_date)
             VALUES (:uid,:title,:desc,:status,:priority,:cat,:due)');
        $stmt->execute([
            ':uid' => $uid, ':title' => $title, ':desc' => $desc,
            ':status' => $status, ':priority' => $priority,
            ':cat' => $category, ':due' => $due_date,
        ]);
        $newId = (int)$db->lastInsertId();
        $s2 = $db->prepare('SELECT * FROM tasks WHERE id=:id');
        $s2->execute([':id' => $newId]);
        ok(['task' => $s2->fetch()]);

    /* ── UPDATE ── */
    case 'update':
        if ($method !== 'POST') err('Method not allowed.', 405);
        $b  = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = (int)($b['id'] ?? 0);

        $chk = $db->prepare('SELECT id FROM tasks WHERE id=:id AND user_id=:uid');
        $chk->execute([':id' => $id, ':uid' => $uid]);
        if (!$chk->fetch()) err('Task not found.', 404);

        $title    = clean($b['title']       ?? '');
        $desc     = clean($b['description'] ?? '');
        $status   = in_array($b['status']   ?? '', ['todo','in_progress','done'])        ? $b['status']   : 'todo';
        $priority = in_array($b['priority'] ?? '', ['low','medium','high','urgent'])     ? $b['priority'] : 'medium';
        $category = clean($b['category']    ?? '');
        $due_date = !empty($b['due_date'])   ? $b['due_date'] : null;

        if ($title === '') err('Title is required.');

        $stmt = $db->prepare(
            'UPDATE tasks SET title=:title, description=:desc, status=:status,
             priority=:priority, category=:cat, due_date=:due
             WHERE id=:id AND user_id=:uid');
        $stmt->execute([
            ':title' => $title, ':desc' => $desc, ':status' => $status,
            ':priority' => $priority, ':cat' => $category,
            ':due' => $due_date, ':id' => $id, ':uid' => $uid,
        ]);
        $s2 = $db->prepare('SELECT * FROM tasks WHERE id=:id');
        $s2->execute([':id' => $id]);
        ok(['task' => $s2->fetch()]);

    /* ── DELETE ── */
    case 'delete':
        if ($method !== 'POST') err('Method not allowed.', 405);
        $b  = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = (int)($b['id'] ?? 0);

        $stmt = $db->prepare('DELETE FROM tasks WHERE id=:id AND user_id=:uid');
        $stmt->execute([':id' => $id, ':uid' => $uid]);
        if ($stmt->rowCount() === 0) err('Task not found.', 404);
        ok(['deleted_id' => $id]);

    /* ── STATS ── */
    case 'stats':
        $stmt = $db->prepare(
            'SELECT COUNT(*) AS total,
             SUM(status="todo") AS todo,
             SUM(status="in_progress") AS in_progress,
             SUM(status="done") AS done,
             SUM(priority="urgent") AS urgent
             FROM tasks WHERE user_id=:uid');
        $stmt->execute([':uid' => $uid]);
        ok(['stats' => $stmt->fetch()]);

    default:
        err('Unknown action.', 400);
}
