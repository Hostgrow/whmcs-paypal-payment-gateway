<?php
/**
 * PayPal return_url (?token=<PayPal order id>&PayerID=..).
 * Order fetch (custom_id = invoice) -> capture -> COMPLETED + amount match -> invoice paid.
 */
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../paypalpay.php';

$module = 'paypalpay';
$gw = getGatewayVariables($module);
if (empty($gw['type'])) {
    die('Module Not Activated');
}
$orderId = isset($_GET['token']) ? trim($_GET['token']) : '';
if (!preg_match('/^[A-Z0-9]+$/', $orderId)) {
    logTransaction($gw['name'], $_GET, 'Error: token missing');
    PgHelper::finish($gw, 0, 'failed');
}
list($token, $err) = paypalpay_token($gw);
if (!$token) {
    logTransaction($gw['name'], $_GET + array('error' => $err), 'Error: auth');
    PgHelper::finish($gw, 0, 'failed');
}
$hdr = array('Content-Type: application/json', 'Authorization: Bearer ' . $token);
$log = array($module, 'capture', array($token));

$o = PgHelper::http('GET', paypalpay_base($gw) . '/v2/checkout/orders/' . $orderId, null, $hdr, null, $log)['json'];
$invoiceId = isset($o['purchase_units'][0]['custom_id']) ? (int) $o['purchase_units'][0]['custom_id'] : 0;
if (!$invoiceId) {
    logTransaction($gw['name'], array('token' => $orderId, 'order' => $o), 'Error: order/invoice not found');
    PgHelper::finish($gw, 0, 'failed');
}

$status = isset($o['status']) ? $o['status'] : '';
if ($status === 'APPROVED') {
    $c = PgHelper::http('POST', paypalpay_base($gw) . '/v2/checkout/orders/' . $orderId . '/capture', '{}',
        array_merge($hdr, array('PayPal-Request-Id: capture-' . $orderId)), null, $log);
    if (!empty($c['json']['status'])) {
        $o = $c['json'];
        $status = $o['status'];
    }
}

$cap = isset($o['purchase_units'][0]['payments']['captures'][0]) ? $o['purchase_units'][0]['payments']['captures'][0] : array();
if ($status === 'COMPLETED' && isset($cap['status']) && $cap['status'] === 'COMPLETED') {
    $res = PgHelper::applyPayment($module, $gw, $invoiceId, $cap['id'], $cap['amount']['value'], $cap['amount']['currency_code'],
        array('order_id' => $orderId, 'capture_id' => $cap['id'], 'amount' => $cap['amount'], 'status' => $cap['status']));
    PgHelper::finish($gw, $invoiceId, $res['ok'] ? 'success' : 'failed');
}
if (isset($cap['status']) && $cap['status'] === 'PENDING') {
    logTransaction($gw['name'], array('order_id' => $orderId, 'capture' => $cap), 'Pending (PayPal review)');
    PgHelper::finish($gw, $invoiceId, null);
}
logTransaction($gw['name'], array('order_id' => $orderId, 'status' => $status, 'response' => $o), 'Failure');
PgHelper::finish($gw, $invoiceId, 'failed');
