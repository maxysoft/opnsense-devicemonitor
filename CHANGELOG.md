# Changelog

Releases before 2.11.0 are recorded only as git tags.

## [2.11.0] - 2026-12-09

### Added

- Webhook authentication. Choose none (the default), basic authentication with
  a username and password, or a bearer token. Only the fields of the selected
  method are shown.

### Fixed

- **Test email** and **Test webhook** now send with the settings just saved.
  They used to send with the settings applied at the last Save, so a changed
  SMTP server, webhook type or TLS option was not tested. They now run as root
  through configd, so they also work when the web GUI runs as the unprivileged
  `wwwonly` user, and Test webhook always sends to the saved URL.
- On OPNsense 26.7 the rendered `config.json`, which holds the SMTP password
  and webhook credentials, is written with mode 0600 directly. It used to be
  readable by local users until the following `chmod`. OPNsense 26.1 still
  relies on that `chmod`.
- No more `curl_close()` call. It has done nothing since PHP 8.0 and is
  deprecated in PHP 8.5, which OPNsense 26.7 ships.

### Changed

- Every configd action except `status` accepts only callers in the `wheel` or
  `wwwonly` group, as OPNsense 26.7.10 does for its own service actions.
