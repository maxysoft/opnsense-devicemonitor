<?php

namespace OPNsense\DeviceMonitor\Api;

use OPNsense\Base\ApiControllerBase;
use OPNsense\Core\Backend;

/**
 * Endpoints that are not plain settings.
 *
 * Reading and writing the configuration itself lives in SettingsController,
 * which is backed by the General model.
 */
class ConfigController extends ApiControllerBase
{
    /**
     * Version of the installed package, as recorded by the plugin framework.
     */
    public function getversionAction()
    {
        $versionFile = '/usr/local/opnsense/version/devicemonitor';
        if (is_readable($versionFile)) {
            $info = json_decode((string)@file_get_contents($versionFile), true);
            if (!empty($info['product_version'])) {
                return ['version' => $info['product_version']];
            }
        }

        return ['version' => 'unknown'];
    }

    /**
     * Interface labels the scanner can produce, so the notification filters
     * can be filled in with values that actually match.
     */
    public function getinterfacesAction()
    {
        // Same map the notifications use, keyed by the OPNsense interface name,
        // which is what the scanner stores against each device.
        return \OPNsense\DeviceMonitor\DeviceMonitor::getInterfaceNames();
    }

    public function testemailAction()
    {
        return $this->runTest('testEmail');
    }

    public function testWebhookAction()
    {
        return $this->runTest('testWebhook');
    }

    /**
     * Render the saved settings, then send through configd as root: with
     * privilege separation the web UI runs as wwwonly and cannot read the
     * 0600 config.json, so sending from here would silently use defaults.
     */
    private function runTest($action)
    {
        if (!$this->request->isPost()) {
            return ['result' => 'failed', 'message' => gettext('POST required')];
        }

        $backend = new Backend();
        // A failed render leaves the previous settings, including an old URL.
        if (trim((string)$backend->configdRun('template reload OPNsense/DeviceMonitor')) !== 'OK') {
            return ['result' => 'failed', 'message' => gettext('Applying the saved settings failed.')];
        }
        $out =trim((string)$backend->configdRun("devicemonitor {$action}"));

        $start = strpos($out, '{');
        $end = strrpos($out, '}');
        $result = ($start !== false && $end > $start)
            ? json_decode(substr($out, $start, $end - $start + 1), true)
            : null;
        if (is_array($result)) {
            return $result;
        }
        return ['result' => 'failed', 'message' => $out !== '' ? $out : 'configd returned no verdict'];
    }
}
