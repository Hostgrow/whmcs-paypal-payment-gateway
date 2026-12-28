<?php
/**
 * PayPal Orders v2 (redirect + capture) — WHMCS payment gateway module.
 * Flow: Pay Now -> pay.php creates the order -> PayPal approval page -> return_url (callback/paypalpay.php?token=ORDER)
 *       -> order fetch + capture -> COMPLETED + amount match -> invoice paid.
 *
 * @author Hostgrow
 */
if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}
require_once __DIR__ . '/paypalpay/pg_helper.php';

function paypalpay_MetaData()
{
    return array('DisplayName' => 'PayPal', 'APIVersion' => '1.1', 'DisableLocalCreditCardInput' => true, 'TokenisedStorage' => false);
}

function paypalpay_config()
{
    return array(
        'FriendlyName' => array('Type' => 'System', 'Value' => 'PayPal'),
        'clientId' => array('FriendlyName' => 'Client ID', 'Type' => 'text', 'Size' => '80',
            'Description' => 'developer.paypal.com → Apps & Credentials (Sandbox and Live credentials are different).'),
        'clientSecret' => array('FriendlyName' => 'Secret', 'Type' => 'password', 'Size' => '80'),
        'testMode' => array('FriendlyName' => 'Sandbox Mode', 'Type' => 'yesno', 'Description' => 'Tick = api-m.sandbox.paypal.com'),
        'note' => array('FriendlyName' => 'Note', 'Type' => 'System',
            'Value' => 'PayPal does not support domestic INR payments. Set "Convert To For Processing" to USD (or another supported currency).'),
    );
}

function paypalpay_link($params)
{
    return PgHelper::linkForm($params, 'paypalpay', 'Pay Now (PayPal)');
}

function paypalpay_base(array $gw)
{
    return PgHelper::isTest($gw) ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
}

/** Returns array(token, error) */
function paypalpay_token(array $gw)
{
    $secret = PgHelper::setting($gw, 'clientSecret');
    $r = PgHelper::http('POST', paypalpay_base($gw) . '/v1/oauth2/token', 'grant_type=client_credentials',
        array('Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'),
        PgHelper::setting($gw, 'clientId') . ':' . $secret, array('paypalpay', 'oauth_token', array($secret)));
    if ($r['code'] === 200 && !empty($r['json']['access_token'])) {
        return array($r['json']['access_token'], '');
    }
    return array('', PgHelper::apiError($r, 'PayPal authentication failed'));
}
