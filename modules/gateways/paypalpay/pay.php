<?php
/** PayPal: create the order and send the customer to the approval link. */
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../paypalpay.php';

$module = 'paypalpay';
$gw = getGatewayVariables($module);
if (empty($gw['type'])) {
    die('Module Not Activated');
}
$invoiceId = (int) (isset($_POST['invoiceid']) ? $_POST['invoiceid'] : (isset($_GET['invoiceid']) ? $_GET['invoiceid'] : 0));
$ctx = PgHelper::startContext($gw, $module, $invoiceId);

if (!PgHelper::setting($gw, 'clientId') || !PgHelper::setting($gw, 'clientSecret')) {
    PgHelper::errorPage($gw, $invoiceId, 'This payment method is not configured yet. Please contact support.',
        'PayPal Client ID / Secret is not set in Payment Gateways settings.');
}
list($token, $err) = paypalpay_token($gw);
if (!$token) {
    PgHelper::errorPage($gw, $invoiceId, $err);
}

$ref = PgHelper::makeOrderId($invoiceId);
$value = in_array($ctx['currency'], array('JPY', 'HUF', 'TWD'), true) ? (string) round($ctx['amount']) : PgHelper::money($ctx['amount']);
$r = PgHelper::http('POST', paypalpay_base($gw) . '/v2/checkout/orders', json_encode(array(
    'intent' => 'CAPTURE',
    'purchase_units' => array(array(
        'reference_id' => $ref,
        'custom_id' => (string) $invoiceId,
        'invoice_id' => $ref,                                  // must be unique in PayPal
        'description' => $ctx['description'],
        'amount' => array('currency_code' => $ctx['currency'], 'value' => $value),
    )),
    'payment_source' => array('paypal' => array('experience_context' => array(
        'return_url' => PgHelper::callbackUrl($gw, $module),
        'cancel_url' => PgHelper::invoiceUrl($gw, $invoiceId, 'failed'),
        'user_action' => 'PAY_NOW',
        'shipping_preference' => 'NO_SHIPPING',
        'brand_name' => substr(isset($gw['companyname']) ? $gw['companyname'] : 'Payment', 0, 127),
    ))),
)), array('Content-Type: application/json', 'Authorization: Bearer ' . $token, 'PayPal-Request-Id: ' . $ref),
    null, array($module, 'create_order', array($token)));

$link = '';
if (!empty($r['json']['links'])) {
    foreach ($r['json']['links'] as $l) {
        if (isset($l['rel']) && in_array($l['rel'], array('payer-action', 'approve'), true)) {
            $link = $l['href'];
            break;
        }
    }
}
if (!in_array($r['code'], array(200, 201), true) || !$link) {
    PgHelper::errorPage($gw, $invoiceId, PgHelper::apiError($r, 'Unable to create the PayPal order'));
}
PgHelper::redirect($link);
