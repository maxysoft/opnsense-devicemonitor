<?php
/**
 * Checks how webhook credentials are picked from the rendered configuration.
 *
 *   php tests/test_webhook_auth.php
 */

require_once(__DIR__ . '/../src/opnsense/scripts/OPNsense/DeviceMonitor/WebhookPayload.php');

$failures = 0;

function check($name, $condition)
{
    global $failures;
    if ($condition) {
        echo "ok   {$name}\n";
    } else {
        echo "FAIL {$name}\n";
        $failures++;
    }
}

$creds = [
    'webhook_username' => 'alice',
    'webhook_password' => 'p:ss w0rd',
    'webhook_token' => 'tk_abc123',
];

check('no setting means no authentication', WebhookPayload::auth([]) === null);
check('none sends nothing even with credentials stored',
    WebhookPayload::auth(['webhook_auth' => 'none'] + $creds) === null);
check('basic joins user and password',
    WebhookPayload::auth(['webhook_auth' => 'basic'] + $creds) === ['basic', 'alice:p:ss w0rd']);
check('basic without a password still authenticates the user',
    WebhookPayload::auth(['webhook_auth' => 'basic', 'webhook_username' => 'alice']) === ['basic', 'alice:']);
check('basic without a username sends nothing',
    WebhookPayload::auth(['webhook_auth' => 'basic', 'webhook_password' => 'x']) === null);
check('bearer sends the token, not the basic pair',
    WebhookPayload::auth(['webhook_auth' => 'bearer'] + $creds) === ['bearer', 'tk_abc123']);
check('bearer trims a pasted token',
    WebhookPayload::auth(['webhook_auth' => 'bearer', 'webhook_token' => " tk_abc123\n"]) === ['bearer', 'tk_abc123']);
check('bearer without a token sends nothing',
    WebhookPayload::auth(['webhook_auth' => 'bearer', 'webhook_token' => '  ']) === null);
check('an unknown method sends nothing',
    WebhookPayload::auth(['webhook_auth' => 'digest'] + $creds) === null);

echo $failures === 0 ? "\nall checks passed\n" : "\n{$failures} check(s) failed\n";
exit($failures === 0 ? 0 : 1);
