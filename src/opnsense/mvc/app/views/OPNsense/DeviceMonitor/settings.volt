<div class="content-box">
    <div class="content-box-main">

        <h1 style="padding-left:10px;">
            {{ lang._('Device Monitor') }}
            <small id="settings-version" style="font-size:13px;color:#888;margin-left:5px;"></small>
            <span style="font-weight:normal;font-size:18px;margin-left:8px;">{{ lang._('Settings') }}</span>
        </h1>

        <div class="alert alert-danger hidden" role="alert" id="responseMsg"></div>

        <div class="col-md-12">
            {{ partial("layout_partials/base_form",['fields':generalForm,'id':'frm_GeneralSettings']) }}
        </div>

        <div class="col-md-12" style="padding-bottom:15px;">
            <button class="btn btn-primary" id="saveAct" type="button">
                <b>{{ lang._('Save') }}</b>
                <i id="saveAct_progress" class=""></i>
            </button>
            <button class="btn btn-default" id="testEmailAct" type="button">
                {{ lang._('Test email') }}
                <i id="testEmailAct_progress" class=""></i>
            </button>
            <button class="btn btn-default" id="testWebhookAct" type="button">
                {{ lang._('Test webhook') }}
                <i id="testWebhookAct_progress" class=""></i>
            </button>
        </div>

        <div class="col-md-12">
            <table class="table table-condensed" style="max-width:600px;">
                <tr>
                    <td style="width:40%;color:#888;">{{ lang._('Original author') }}</td>
                    <td><a href="https://github.com/hacesoft/opnsense-devicemonitor" target="_blank">Hacesoft</a></td>
                </tr>
                <tr>
                    <td style="color:#888;">{{ lang._('Packaged from') }}</td>
                    <td><a href="https://github.com/maxysoft/opnsense-devicemonitor" target="_blank">maxysoft/opnsense-devicemonitor</a></td>
                </tr>
                <tr>
                    <td style="color:#888;">{{ lang._('License') }}</td>
                    <td>BSD 2-Clause</td>
                </tr>
            </table>
        </div>

    </div>
</div>

<script>
$(document).ready(function () {
    var msg = $("#responseMsg");

    function notify(text, isError) {
        msg.removeClass("hidden alert-danger alert-success")
           .addClass(isError ? "alert-danger" : "alert-success")
           .text(text);
    }

    function busy(id, on) {
        $("#" + id + "_progress").toggleClass("fa fa-spinner fa-pulse", on);
        $("#" + id).prop("disabled", on);
    }

    function showAuthFields() {
        var auth = $("#devicemonitor\\.general\\.webhook_auth").val();
        $('tr[id="row_devicemonitor.general.webhook_username"], tr[id="row_devicemonitor.general.webhook_password"]').toggle(auth === 'basic');
        $('tr[id="row_devicemonitor.general.webhook_token"]').toggle(auth === 'bearer');
    }
    $("#devicemonitor\\.general\\.webhook_auth").change(showAuthFields);

    mapDataToFormUI({'frm_GeneralSettings': "/api/devicemonitor/settings/get"}).done(function () {
        $('.selectpicker').selectpicker('refresh');
        showAuthFields();
    });

    $.getJSON("/api/devicemonitor/config/getversion", function (data) {
        $("#settings-version").text("v" + (data.version || "?"));
    });

    function save(id, next) {
        busy(id, true);
        saveFormToEndpoint("/api/devicemonitor/settings/set", 'frm_GeneralSettings', next, false, function () {
            busy(id, false);
        });
    }

    $("#saveAct").click(function () {
        save("saveAct", function () {
            ajaxCall("/api/devicemonitor/service/reconfigure", {}, function (data) {
                busy("saveAct", false);
                var ok = data && data.status === 'ok';
                notify(ok ? "{{ lang._('Settings saved and the daemon reloaded.') }}"
                          : "{{ lang._('Saved, but applying the settings failed.') }}", !ok);
            });
        });
    });

    $("#testEmailAct").click(function () {
        save("testEmailAct", function () {
            ajaxCall("/api/devicemonitor/config/testemail", {}, function (data) {
                busy("testEmailAct", false);
                var ok = data && (data.result === 'sent' || data.result === 'ok');
                notify(ok ? "{{ lang._('Test email sent.') }}"
                          : ((data && data.message) || "{{ lang._('Sending the test email failed.') }}"), !ok);
            });
        });
    });

    $("#testWebhookAct").click(function () {
        save("testWebhookAct", function () {
            ajaxCall("/api/devicemonitor/config/testWebhook", {}, function (data) {
                busy("testWebhookAct", false);
                var ok = data && (data.result === 'sent' || data.result === 'ok');
                notify(ok ? "{{ lang._('Test webhook sent.') }}"
                          : ((data && data.message) || "{{ lang._('Sending the test webhook failed.') }}"), !ok);
            });
        });
    });
});
</script>
