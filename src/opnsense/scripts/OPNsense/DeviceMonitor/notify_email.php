#!/usr/local/bin/php
<?php

// Include shared handler
require_once('/usr/local/opnsense/scripts/OPNsense/DeviceMonitor/NotificationHandler.php');

// Zavolej funkci
$handler = new NotificationHandler(); // Žádný namespace = GLOBÁLNÍ NAMESPACE
$test = in_array('--test', $argv ?? [], true);
$handler->fLog($test ? "Preparing to send test email" : "Preparing to send email", 'EMAIL');
$result = $handler->sendEmail($test);

// Loguj výsledek
//$handler->fLog("Result: " . json_encode($result), "EMAIL-SCRIPT");
$ok = in_array($result['result'] ?? '', ['sent', 'ok'], true);
$logMessage = ($test ? "Test email result: " : "Email notification result: ") . ($ok ? "SUCCESS" : "FAILED");
if (!$ok) {
    $logMessage .= " | Reason: " . ($result['message'] ?? 'Unknown error');
}
$handler->fLog($logMessage, "NOTIFY_EMAIL.php");

// V CLI scriptu MUSÍ být echo + exit!
echo json_encode($result);
// Always exit 0: configd's script_output replaces the payload with
// "Execute error" on a non-zero exit, discarding the JSON verdict.
exit(0);