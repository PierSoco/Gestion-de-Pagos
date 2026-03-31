<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth/session-check.php';
require_ajax_post();
$u = requireRole('client');

$client = DB::queryOne('SELECT id,name,email,tenant_id FROM clients WHERE user_id=?',[$u['id']]);
if (!$client) json_error('Cliente no encontrado',404);
$cid = $client['id'];
$tid = $client['tenant_id'];

$b       = get_json_body();
$id      = $b['id']      ?? ''; if(!$id)      json_error('ID requerido');
$gateway = $b['gateway'] ?? ''; if(!$gateway) json_error('Gateway requerido');

// Determinar si es cuota o factura
$inst = DB::queryOne(
    'SELECT i.*,cu.code AS currency,pl.name AS plan_name
       FROM installments i JOIN contracts ct ON i.contract_id=ct.id
       JOIN currencies cu ON i.currency_id=cu.id JOIN plans pl ON ct.plan_id=pl.id
      WHERE i.id=? AND ct.client_id=?',
    [$id,$cid]
);
$inv = null;
if (!$inst) {
    $inv = DB::queryOne('SELECT * FROM invoices WHERE id=? AND client_id=?',[$id,$cid]);
    if (!$inv) json_error('Ítem no encontrado');
}

$amount   = $inst ? (float)$inst['amount'] : (float)$inv['total'];
$currency = $inst ? $inst['currency'] : 'ARS';
$title    = $inst ? "Cuota {$inst['number']} - {$inst['plan_name']}" : "Factura {$inv['number']}";

$successUrl = APP_URL.'/panel-client.php?payment=success';
$failUrl    = APP_URL.'/panel-client.php?payment=fail';

if ($gateway === 'mercadopago') {
    if (!MP_ACCESS_TOKEN) json_error('MercadoPago no está configurado. Completá MP_ACCESS_TOKEN en config.php.');
    $payload = json_encode([
        'items' => [[
            'title'       => $title,
            'quantity'    => 1,
            'unit_price'  => $amount,
            'currency_id' => $currency,
        ]],
        'payer'           => ['email' => $client['email']],
        'back_urls'       => ['success'=>$successUrl,'failure'=>$failUrl,'pending'=>$failUrl],
        'auto_return'     => 'approved',
        'external_reference' => $id,
    ]);
    $ch = curl_init('https://api.mercadopago.com/checkout/preferences');
    curl_setopt_array($ch,[
        CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$payload, CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.MP_ACCESS_TOKEN]
    ]);
    $res  = json_decode(curl_exec($ch),true); curl_close($ch);
    $link = $res['init_point'] ?? null;
    if (!$link) json_error('No se pudo generar el link de MercadoPago. Verificá las credenciales.');
    json_ok(['redirect_url'=>$link]);
}

if ($gateway === 'stripe') {
    if (!STRIPE_SECRET_KEY) json_error('Stripe no está configurado. Completá STRIPE_SECRET_KEY en config.php.');
    // Stripe usa centavos para ARS y USD
    $amountCents = (int)round($amount * 100);
    $curLower    = strtolower($currency);
    $payload     = http_build_query([
        'payment_method_types[]'       => 'card',
        'line_items[0][price_data][currency]'             => $curLower,
        'line_items[0][price_data][unit_amount]'          => $amountCents,
        'line_items[0][price_data][product_data][name]'   => $title,
        'line_items[0][quantity]'       => 1,
        'mode'                          => 'payment',
        'success_url'                   => $successUrl,
        'cancel_url'                    => $failUrl,
        'customer_email'                => $client['email'],
        'metadata[reference_id]'        => $id,
    ]);
    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
    curl_setopt_array($ch,[
        CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$payload, CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_USERPWD=>STRIPE_SECRET_KEY.':'
    ]);
    $res  = json_decode(curl_exec($ch),true); curl_close($ch);
    $link = $res['url'] ?? null;
    if (!$link) json_error('No se pudo generar el link de Stripe. Verificá las credenciales.');
    json_ok(['redirect_url'=>$link]);
}

json_error('Gateway no soportado');
