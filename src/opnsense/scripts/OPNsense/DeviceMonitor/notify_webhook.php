#!/usr/local/bin/php
<?php

// Include shared handler
require_once('/usr/local/opnsense/scripts/OPNsense/DeviceMonitor/NotificationHandler.php');

// Zavolej funkci
$handler = new NotificationHandler(); // Žádný namespace = GLOBÁLNÍ NAMESPACE
$test = in_array('--test', $argv ?? [], true);
$handler->fLog($test ? "Preparing to send test webhook" : "Preparing to send webhook", 'WEBHOOK');
if ($test) {
    // The stored URL, so the stored credentials only ever go to it. Works
    // while the channel is still disabled.
    $config = \OPNsense\DeviceMonitor\DeviceMonitor::getConfig();
    $result = $handler->sendWebhook(true, (string)($config['webhook_url'] ?? ''));
} else {
    $result = $handler->sendWebhook(false);
}

// Loguj výsledek
//$handler->fLog("Result: " . json_encode($result), "WEBHOOK-SCRIPT");
$ok = in_array($result['result'] ?? '', ['sent', 'ok'], true);
$logMessage = ($test ? "Test webhook result: " : "Webhook notification result: ") . ($ok ? "SUCCESS" : "FAILED");
if (!$ok) {
    $logMessage .= " | Reason: " . ($result['message'] ?? 'Unknown error');
}
$handler->fLog($logMessage, "NOTIFY_WEBHOOK.php");

// V CLI scriptu MUSÍ být echo + exit!
echo json_encode($result);
// Always exit 0: configd's script_output replaces the payload with
// "Execute error" on a non-zero exit, discarding the JSON verdict.
exit(0);

