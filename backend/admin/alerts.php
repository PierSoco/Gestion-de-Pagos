<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
$u = requireRole('admin','superadmin');
$tid = $u['tenant_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $unread = !empty($_GET['unread']);
    $type   = $_GET['type'] ?? '';
    $sql = 'SELECT n.id, n.type, n.title, n.message, n.read_at, n.created_at,
                   cl.name AS client_name
              FROM notifications n
              LEFT JOIN clients cl ON n.client_id = cl.id
             WHERE n.tenant_id = ? AND n.channel = "in_app"';
    $params = [$tid];
    if ($unread) { $sql .= ' AND n.read_at IS NULL'; }
    if ($type)   { $sql .= ' AND n.type=?'; $params[]=$type; }
    $sql .= ' ORDER BY n.created_at DESC LIMIT 100';
    $alerts = DB::query($sql,$params);
    // Añadir campo 'read' boolean
    foreach ($alerts as &$a) $a['read_at'] = $a['read_at'] ?: null;
    json_ok(['alerts'=>$alerts]);
}

require_ajax_post();
$b = get_json_body();
if (($b['action']??'') === 'mark_read') {
    $id = $b['id'] ?? '';
    DB::execute('UPDATE notifications SET read_at=NOW() WHERE id=? AND tenant_id=?',[$id,$tid]);
    json_ok(['message'=>'Marcada como leída']);
}
if (($b['action']??'') === 'mark_all_read') {
    DB::execute('UPDATE notifications SET read_at=NOW() WHERE tenant_id=? AND read_at IS NULL',[$tid]);
    json_ok(['message'=>'Todas marcadas como leídas']);
}
json_error('Acción no válida');
