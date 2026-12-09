# Audit

## 2026-12-09: OPNsense 26.7.11 check and webhook authentication (2.11.0)

- Baseline: `8e3de7b`. Fix commits: `4848b7e`, `9130b07`, `d3fe1f1`, `b62a0bd`. Feature: `e757add`. Release: `801b610`.
- Version: 2.11.0.
- Process: compatibility check of core 26.7.3 against 26.7.11 and the 26.7.4 to 26.7.11 changelogs. Reviewed by two independent readers (Opus, Fable) and Astra (two passes). Severity and fix-now decisions by Jev. PHP lint and tests run on PHP 8.5.13 and 8.3.37 in Docker.

### OPNsense 26.7.11 compatibility

No breaking change for the plugin. Hostwatch 1.0.15 keeps the `v_hosts` columns the scanner reads. The dashboard widget, MVC base classes, `base_form` and configd changes are additive. The interfaces MVC (26.7.6) still stores `<interfaces><key><if>/<descr>` in `config.xml`. The only problem found was `curl_close()`, deprecated in PHP 8.5 (F10).

### Findings

| id | location | final sev | raised by | outcome |
|----|----------|-----------|-----------|---------|
| F1 | `Api/ConfigController.php` testWebhook | MEDIUM | Fable | fixed: the test sends to the stored URL only, so stored credentials never go to a caller-chosen URL |
| F2 | `Api/ConfigController.php` test actions | MEDIUM | Fable, Opus | fixed: tests run as root through configd `testEmail`/`testWebhook`, so they work when the GUI runs as `wwwonly` |
| F3 | `settings.volt` Save | LOW | Fable | fixed: Save reports a failed reconfigure instead of success |
| F4 | `templates/.../+TARGETS` | MEDIUM | Opus, Astra | fixed on 26.7: `config.json` is rendered with mode 0600. 26.1 still relies on the later `chmod` (see open items) |
| F5 | `settings.volt` test buttons | LOW | Opus | fixed: tests no longer restart the daemon or trigger a scan |
| F6 | webhook auth over `http://` | MEDIUM | Astra | won't fix: user decision. LAN endpoints keep working, and the help text recommends `https://` |
| F7 | template renders inactive credentials | LOW | Astra | won't fix: the file is 0600 root, and the values stay in `config.xml` anyway |
| F8 | `Api/ConfigController.php` runTest | MEDIUM | Astra | fixed: no test is sent if `template reload` does not return `OK` |
| F9 | first render of `config.json` | LOW | Astra | deferred: on first creation the file exists briefly with the umask mode before the in-process chmod |
| F10 | `NotificationHandler.php` | LOW | 26.7.11 check | fixed: `curl_close()` removed |
| F11 | opnsense-repo CI lint | LOW | 26.7.11 check | fixed in opnsense-repo (uncommitted there): lint with php83 for 26.1 and php85 for 26.7, `OPNSENSE_PLUGINS_REF` 26.7.11 |

### Open items

- F9, and F4 on OPNsense 26.1: `config.json` can be readable by local users for a moment after a render. Fix: create `/var/db/devicemonitor` with mode 0711 in packaging. configd then derives 0600 from the folder, and the web UI can still reach `devices.db`.
- Release: tag `v2.11.0` and push it before pushing the opnsense-repo `PLUGIN_VERSION` bump. The CI resolves the version to that tag.
- Supply chain: this repo has no CI, no version check script, and no tags were checked for signing. It has no dependency manifests.

### Dependency scan

2026-12-09: no manifests or lockfiles in this repo. The plugin uses only OPNsense-provided PHP, the Python standard library and `sqlite3`. osv-scanner has nothing to scan. Result: none.

### UI check

Not run: no OPNsense instance was available. The settings page JavaScript was reviewed but not executed.
