<?php
/* ============================================================
   PayFlow — backend/admin/payment-actions.php
   Acciones de modificación sobre cuotas
   ============================================================ */
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
require_ajax_post();
$u   = requireRole('admin','superadmin');
$tid = $u['tenant_id'];
$uid = $u['id'];

$b      = get_json_body();
$action = $b['action'] ?? '';
$id     = $b['id']     ?? '';  // installment_id
if (!$id) json_error('ID de cuota requerido');

// Verificar que la cuota pertenece a un cliente del tenant
$inst = DB::queryOne(
    'SELECT i.*, cl.tenant_id, cl.id AS client_id, cl.name AS client_name,
            cl.email AS client_email, cu.code AS currency
       FROM installments i
       JOIN contracts ct  ON i.contract_id  = ct.id
       JOIN clients   cl  ON ct.client_id   = cl.id
       JOIN currencies cu ON i.currency_id  = cu.id
      WHERE i.id = ? AND cl.tenant_id = ?',
    [$id, $tid]
);
if (!$inst) json_error('Cuota no encontrada o sin acceso', 404);

// ── AUMENTO ────────────────────────────────────
if ($action === 'increase') {
    $type  = $b['calc_type'] ?? 'fixed'; // fixed | percent
    $value = (float)($b['value'] ?? 0);
    if ($value <= 0) json_error('Valor inválido');

    $original = (float)$inst['amount'];
    $new = $type === 'percent'
        ? round($original * (1 + $value / 100), 2)
        : round($original + $value, 2);

    DB::execute('UPDATE installments SET amount=? WHERE id=?', [$new, $id]);
    _log_modification($id, $uid, 'increase', $original, $new, null, null, $b['reason'] ?? '');
    json_ok(['message' => 'Monto actualizado', 'new_amount' => $new, 'currency' => $inst['currency']]);
}

// ── DESCUENTO ──────────────────────────────────
if ($action === 'discount') {
    $type  = $b['calc_type'] ?? 'fixed';
    $value = (float)($b['value'] ?? 0);
    if ($value <= 0) json_error('Valor inválido');

    $original = (float)$inst['amount'];
    $new = $type === 'percent'
        ? round($original * (1 - $value / 100), 2)
        : round($original - $value, 2);

    if ($new < 0) json_error('El descuento no puede superar el monto original');

    DB::execute('UPDATE installments SET amount=? WHERE id=?', [$new, $id]);
    _log_modification($id, $uid, 'discount', $original, $new, null, null, $b['reason'] ?? '');
    json_ok(['message' => 'Descuento aplicado', 'new_amount' => $new, 'currency' => $inst['currency']]);
}

// ── CAMBIO DE FECHA ────────────────────────────
if ($action === 'date_change') {
    $newDate = $b['new_date'] ?? '';
    if (!$newDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
        json_error('Fecha inválida (formato: YYYY-MM-DD)');
    }
    $originalDate = $inst['due_date'];
    DB::execute('UPDATE installments SET due_date=?, status="pending" WHERE id=?', [$newDate, $id]);
    _log_modification($id, $uid, 'date_change', null, null, $originalDate, $newDate, $b['reason'] ?? '');
    json_ok(['message' => 'Fecha de vencimiento actualizada', 'new_date' => $newDate]);
}

// ── ANULAR ─────────────────────────────────────
if ($action === 'cancel') {
    if ($inst['status'] === 'paid') json_error('No se puede anular una cuota ya pagada');
    $originalAmount = (float)$inst['amount'];
    DB::execute('UPDATE installments SET status="waived", amount=0 WHERE id=?', [$id]);
    // Marcar pagos pendientes relacionados como anulados
    DB::execute(
        'UPDATE payments SET status="refunded"
          WHERE installment_id=? AND status IN ("pending","partial")',
        [$id]
    );
    _log_modification($id, $uid, 'cancel', $originalAmount, 0, null, null, $b['reason'] ?? '');
    json_ok(['message' => 'Cuota anulada correctamente']);
}

// ── APLICAR A MÚLTIPLES CUOTAS DEL CONTRATO ───
if ($action === 'bulk') {
    // Aplica la misma modificación a todas las cuotas pendientes de un contrato
    $contractId = $b['contract_id'] ?? '';
    $subAction  = $b['sub_action']  ?? '';
    if (!$contractId || !$subAction) json_error('Datos incompletos');

    $pending = DB::query(
        'SELECT i.id FROM installments i
          WHERE i.contract_id=?
            AND i.status IN ("pending","partial","overdue")',
        [$contractId]
    );
    if (empty($pending)) json_error('No hay cuotas pendientes en ese contrato');

    foreach ($pending as $row) {
        $b['id'] = $row['id'];
        $b['action'] = $subAction;
        // Re-invocar recursivamente sería complejo, hacemos inline
        $pinst = DB::queryOne('SELECT amount,due_date FROM installments WHERE id=?', [$row['id']]);
        if (!$pinst) continue;

        if ($subAction === 'increase' || $subAction === 'discount') {
            $type  = $b['calc_type'] ?? 'fixed';
            $value = (float)($b['value'] ?? 0);
            $orig  = (float)$pinst['amount'];
            $new   = $subAction === 'increase'
                ? ($type === 'percent' ? round($orig*(1+$value/100),2) : round($orig+$value,2))
                : ($type === 'percent' ? round($orig*(1-$value/100),2) : round($orig-$value,2));
            if ($new < 0) $new = 0;
            DB::execute('UPDATE installments SET amount=? WHERE id=?', [$new, $row['id']]);
            _log_modification($row['id'], $uid, $subAction, $orig, $new, null, null, $b['reason']??'Aplicación masiva');
        } elseif ($subAction === 'date_shift') {
            $days = (int)($b['days'] ?? 0);
            $newDate = date('Y-m-d', strtotime($pinst['due_date'] . " +{$days} days"));
            DB::execute('UPDATE installments SET due_date=? WHERE id=?', [$newDate, $row['id']]);
            _log_modification($row['id'], $uid, 'date_change', null, null, $pinst['due_date'], $newDate, $b['reason']??'Aplicación masiva');
        }
    }
    json_ok(['message' => 'Modificación aplicada a ' . count($pending) . ' cuota(s)', 'count' => count($pending)]);
}

json_error('Acción no válida');

function _log_modification($instId, $userId, $type, $origAmt, $newAmt, $origDate, $newDate, $reason) {
    DB::execute(
        'INSERT INTO payment_modifications
         (id,installment_id,modified_by,type,original_amount,new_amount,original_date,new_date,reason)
         VALUES (?,?,?,?,?,?,?,?,?)',
        [uuid4(), $instId, $userId, $type, $origAmt, $newAmt, $origDate, $newDate, $reason]
    );
}
