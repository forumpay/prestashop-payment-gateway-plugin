function showForumPayAdminDialog(message, onClose) {
    if (window.ForumPayAdminDialog) {
        window.ForumPayAdminDialog.show(message, onClose);
        return;
    }

    var text = '';
    if (message && typeof message === 'object') {
        if (message.html && window.jQuery) {
            text = window.jQuery('<div>').html(message.html).text();
        } else {
            text = message.text || message.message || message.title || '';
        }
    } else {
        text = message == null ? '' : String(message);
    }

    if (text) {
        alert(text);
    }
    if (typeof onClose === 'function') {
        onClose();
    }
}

jQuery(document).ready(function ($) {
    const baseUrl = window.location.protocol + '//' + window.location.host
        + '/module/forumpay/rest?ajax&act=testCredentials';

    const fields = [
        'accept_underpayment',
        'accept_overpayment',
    ];
    function initializeFieldHandlers(field) {
        $(`input[name="form[${field}]"]`).change(() => {
            togglePaymentOptions(field);
        });

        $(`input[name="form[${field}_modify_order_total]"]`).change(() => {
            toggleModifyOrderDescription(field);
        });
    }

    function togglePaymentOptions(field) {
        const isChecked = $(`input[name="form[${field}]"]:checked`).val() === "1";

        $(`input[name="form[${field}_threshold]"]`).closest('.form-group.row').toggle(isChecked);

        $(`input[name="form[${field}_modify_order_total]"]`).closest('.form-group.row').toggle(isChecked);

        validateThreshold(field, isChecked);
        toggleModifyOrderDescription(field);
    }

    function validateThreshold(field, isChecked) {
        const thresholdElement = $(`input[name="form[${field}_threshold]"]`);

        if (thresholdElement.length === 0) {
            return;
        }

        if (field === 'accept_underpayment' && isChecked) {
            thresholdElement.attr('pattern', '^(?!0+(\\.0{1,2})?$)(\\d{1,2})(\\.\\d{1,2})?$');
            thresholdElement.attr('title', 'Please enter a valid percentage between 0 and 100 or leave blank to accept any underpayment amount.');
        }

        if (field === 'accept_overpayment' && isChecked) {
            thresholdElement.attr('pattern', '^(?!0+(\\.0{1,2})?$)(\\d{1,2})(\\.\\d{1,2})?$');
            thresholdElement.attr('title', 'Please enter a valid percentage between 0 and 100 or leave blank to accept any overpayment amount.');
        }

        if (!isChecked) {
            thresholdElement.removeAttr('pattern');
            thresholdElement.removeAttr('title');
        }

        thresholdElement.on('blur', function () {
            this.value = this.value.trim();
            const value = this.value;

            if (!isNaN(value) && value !== '') {
                const floatValue = Number(value);
                const decimals = (value.split('.')[1] || '').length;

                if (decimals > 2) {
                    this.value = floatValue.toFixed(2);
                }
            }

            if (/^0\d+/.test(value) || parseFloat(value) === 0) {
                this.value = 0;
            }
        });
    }

    function toggleModifyOrderDescription(field) {
        const isModifyOrderChecked = $(`input[name="form[${field}_modify_order_total]"]:checked`).val() === "1";
        const isModifyOrderVisible = $(`input[name="form[${field}]"]:checked`).val() === "1";

        $(`input[name="form[${field}_modify_order_total_description]"]`).closest('.form-group.row').toggle(isModifyOrderVisible && isModifyOrderChecked);
        $(`input[name="form[${field}_modify_order_total_description]"]`).prop('required', isModifyOrderVisible && isModifyOrderChecked);
    }

    fields.forEach(field => {
        togglePaymentOptions(field);
        initializeFieldHandlers(field);
    });

    let webhookUrlHelp = $('#form_webhook_url + small');
    let webhookUrlHelpText = webhookUrlHelp.text();
    const matchUrl = webhookUrlHelpText.match(/http.*?webhook /);
    if (matchUrl) {
        const parts = webhookUrlHelpText.split(matchUrl[0]);

        webhookUrlHelp.text('');

        webhookUrlHelp.append(document.createTextNode(parts[0]));
        webhookUrlHelp.append(
            $('<span>').text(matchUrl[0]).css('font-weight', 'bold')
        );
        webhookUrlHelp.append('<br>')
        webhookUrlHelp.append(document.createTextNode(parts[1]));
    }

    const feePaidBySelect = $('#form_network_processing_fee_paid_by');
    if (feePaidBySelect.length) {
        const noticeHtml = '<small id="network_processing_fee_merchant_notice">' +
            'This option must be enabled for your account before you can select \'Merchant\'. ' +
            'Contact your account representative or <a href="mailto:support@forumpay.com">support@forumpay.com</a>.' +
            '</small>';
        feePaidBySelect.next('small').after(noticeHtml);

        function toggleMerchantNotice() {
            $('#network_processing_fee_merchant_notice').toggle(feePaidBySelect.val() === 'merchant');
        }
        feePaidBySelect.on('change', toggleMerchantNotice);
        toggleMerchantNotice();
    }

    const SECRET_MASK = '******';
    const INVALID_URL_ERROR_CODE = 4022;

    function normalizeUrl(url) {
        url = (url || '').trim();
        if (!url) {
            return '';
        }

        return url.replace(/\/+$/, '').toLowerCase();
    }

    const $apiEnvField = $('#form_api_url');
    const $apiUrlOverrideField = $('#form_api_url_override');
    const $apiSecretField = $('#form_api_key');
    const savedApiEnv = normalizeUrl($apiEnvField.val());
    const savedOverrideBaseline = normalizeUrl($apiUrlOverrideField.val());

    const $credentialNotice = $('<small id="forumpay-api-url-change-notice" class="form-text" style="display:none;color:#c05c60;">'
        + 'Enter your API Secret to change the API environment.'
        + '</small>');
    const $secretHelp = $apiSecretField.next('small');
    if ($secretHelp.length) {
        $secretHelp.after($credentialNotice);
    } else {
        $apiSecretField.after($credentialNotice);
    }

    function envOrOverrideChanged() {
        return normalizeUrl($apiEnvField.val()) !== savedApiEnv
            || normalizeUrl($apiUrlOverrideField.val()) !== savedOverrideBaseline;
    }

    /** True when env/override changed and secret is still empty or ******. */
    function credentialsMissing() {
        if (!envOrOverrideChanged()) {
            return false;
        }
        const secret = ($apiSecretField.val() || '').trim();
        return secret === '' || secret === SECRET_MASK;
    }

    function updateCredentialNotice() {
        $credentialNotice.toggle(credentialsMissing());
    }

    function updateTestButtonState() {
        $('#form_api_test_button').prop('disabled', credentialsMissing());
        updateCredentialNotice();
    }

    function blockSettingsSaveIfCredentialsMissing(e) {
        if (!credentialsMissing()) {
            return;
        }

        e.preventDefault();
        $credentialNotice.show();
        $apiSecretField.focus();

        return false;
    }

    $apiEnvField.on('change', updateTestButtonState);
    $apiUrlOverrideField.on('change input', updateTestButtonState);
    $apiSecretField.on('input change', updateTestButtonState);
    $apiSecretField.closest('form').on('submit', blockSettingsSaveIfCredentialsMissing);
    updateTestButtonState();

    const permissionNotices = {
        MISSING_PERMISSIONS:
            'This API key cannot sell. Create an API key with Can perform Payments (can_sell) enabled, then use that key here. Checkout will not work until then.',
        EXCESS_PERMISSIONS:
            'This API key has more permissions than PrestaShop needs. Create a new API key with only Can perform Payments (can_sell), then use that key here.',
        UNKNOWN:
            'API key permissions could not be verified.',
    };

    function escapeHtml(value) {
        return $('<span>').text(value == null ? '' : String(value)).html();
    }

    function emphasizeSellPermission(text) {
        const phrase = 'Can perform Payments (can_sell)';
        const escapedPhrase = escapeHtml(phrase);
        const replacement = '<strong>Can perform Payments</strong> (<code>can_sell</code>)';

        return escapeHtml(text).split(escapedPhrase).join(replacement);
    }

    function detailLine(label, value) {
        if (value === undefined || value === null || value === '') {
            return '';
        }

        return '<p class="mb-1"><strong>' + escapeHtml(label) + ':</strong> ' + escapeHtml(value) + '</p>';
    }

    function buildAlertHtml(type, title, bodyHtml, spacingClass) {
        return '<div class="alert alert-' + type + ' ' + (spacingClass || 'mb-0') + '" role="alert">' +
            '<p class="mb-2"><strong>' + escapeHtml(title) + '</strong></p>' +
            bodyHtml +
            '</div>';
    }

    function buildPermissionsNotice(permissionsStatus, permissions) {
        const notice = permissionNotices[permissionsStatus];
        if (!notice) {
            return '';
        }

        const enabledLine = Array.isArray(permissions)
            ? '<p class="mb-0"><strong>Enabled permissions:</strong> ' + (
                permissions.length > 0
                    ? permissions.map(function (permission) {
                        return '<code>' + escapeHtml(permission) + '</code>';
                    }).join(', ')
                    : '<em>none</em>'
            ) + '</p>'
            : '';
        let type = 'warning';
        if (permissionsStatus === 'MISSING_PERMISSIONS') {
            type = 'danger';
        } else if (permissionsStatus === 'UNKNOWN') {
            type = 'info';
        }

        return '<div class="alert alert-' + type + ' mt-3 mb-0" role="alert">' +
            '<p class="mb-2"><strong>API Key Permissions</strong></p>' +
            '<p class="mb-1">' + emphasizeSellPermission(notice) + '</p>' +
            enabledLine +
            '</div>';
    }

    function buildConnectionHtml(response) {
        const message = response && response.message;
        const permissionsStatus = response && response.permissionsStatus;
        const credentialsOk = message === 'OK';
        const missingPermissions = permissionsStatus === 'MISSING_PERMISSIONS';
        const isSuccess = credentialsOk && !missingPermissions;
        const alertType = missingPermissions
            ? 'danger'
            : (isSuccess ? 'success' : 'warning');
        const heading = missingPermissions
            ? 'API Test Failed'
            : (isSuccess ? 'API Test Successful' : 'API Test Results');
        const status = missingPermissions
            ? 'This API key cannot sell'
            : (isSuccess
                ? 'Connected to ForumPay successfully'
                : 'Connection issues detected');

        return buildAlertHtml(
            alertType,
            heading,
            detailLine('Server Response', message) + detailLine('API Status', status)
        );
    }

    // Delivery status values come from the ForumPay webhook notification (last_status).
    function webhookFailureReason(status, responseCode) {
        switch (status) {
            case 'ok':
                // Delivered with a 2xx response, but the body was not this shop's webhook reply
                return 'Wrong response body';
            case 'wrong_response_code':
                return responseCode ? 'Wrong response code (HTTP ' + responseCode + ')' : 'Wrong response code';
            case 'timeout':
                return 'Timeout';
            case 'connection_error':
                return 'Connection error';
            case 'system_error':
                return 'System error';
            default:
                return 'Unknown error';
        }
    }

    function buildWebhookHtml(response) {
        const webhookSuccess = response && response.webhookSuccess;
        const webhook = response && response.webhookPingResponse;
        if (!webhookSuccess || !webhook) {
            return '';
        }

        const isSuccess = webhookSuccess === 'OK';
        let bodyHtml = detailLine('Webhook responded', webhookSuccess);

        if (!isSuccess) {
            bodyHtml += detailLine('Reason', webhookFailureReason(webhook.status, webhook.responseCode));
            if (webhook.duration !== undefined && webhook.duration !== null) {
                bodyHtml += detailLine('Duration', webhook.duration + ' seconds');
            }
            bodyHtml += detailLine('Webhook URL', webhook.webhookUrl);

            if (webhook.responseCode) {
                bodyHtml += detailLine('Response Code', webhook.responseCode);
            }

            if (webhook.responseBody) {
                bodyHtml += detailLine('Response Body', webhook.responseBody);
            }
        }

        return buildAlertHtml(
            isSuccess ? 'success' : 'danger',
            isSuccess ? 'Webhook Test Successful' : 'Webhook Test Failed',
            bodyHtml,
            'mt-3 mb-0'
        );
    }

    const pingButton = $('#form_api_test_button');
    pingButton.parent().css('margin', '0');
    pingButton.closest('.form-group.row').find('label').css('visibility', 'hidden');
    pingButton.addClass('btn-primary');

    pingButton.on('click', function (e) {
        e.preventDefault();

        if (credentialsMissing()) {
            updateCredentialNotice();
            $apiSecretField.focus();
            return;
        }

        var $button = $(this);
        var originalText = $button.text();
        $button.prop('disabled', true);
        $button.text('Testing ...');

        $.ajax({
            url: baseUrl,
            type: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({
                apiEnv: $apiEnvField.val(),
                apiKey: $('#form_api_user').val(),
                apiSecret: $apiSecretField.val(),
                apiUrlOverride: $apiUrlOverrideField.val(),
                webhookUrl: $('#form_webhook_url').val(),
            }),
            showLoader: true,
            success: function (response) {
                $button.text(originalText);
                updateTestButtonState();

                showForumPayAdminDialog({
                    title: 'API Test Results',
                    html: buildConnectionHtml(response) +
                        buildPermissionsNotice(
                            response && response.permissionsStatus,
                            response && response.permissions
                        ) +
                        buildWebhookHtml(response),
                });
            },
            error: function (error) {
                $button.text(originalText);
                updateTestButtonState();

                if (error?.responseJSON?.code === INVALID_URL_ERROR_CODE) {
                    showForumPayAdminDialog({
                        title: 'API Test Error',
                        html: buildAlertHtml(
                            'danger',
                            'API Test Failed',
                            '<p class="mb-0">' + escapeHtml(error.responseJSON.message) + '</p>'
                        )
                    });
                    return;
                }

                const now = new Date();

                // Extract the UTC components
                const year = now.getUTCFullYear();
                const month = String(now.getUTCMonth() + 1).padStart(2, '0'); // Months are zero-indexed, so add 1
                const day = String(now.getUTCDate()).padStart(2, '0');
                const hours = String(now.getUTCHours()).padStart(2, '0');
                const minutes = String(now.getUTCMinutes()).padStart(2, '0');
                const seconds = String(now.getUTCSeconds()).padStart(2, '0');

                // Format the date and time in UTC
                const currentDateTimeUTC = `${year}-${month}-${day} ${hours}:${minutes}:${seconds} UTC`;

                var message = '';

                if (error?.responseJSON?.code > 0) {
                    message += error.responseJSON.code + ' - ';
                }

                message += error?.responseJSON?.message ?? "Unknown error occurred. Please contact support.";

                showForumPayAdminDialog({
                    title: 'API Test Error',
                    html: buildAlertHtml(
                        'danger',
                        'API Test Failed',
                        '<p class="mb-1">' + escapeHtml(message) + '</p>' +
                        detailLine('Date', currentDateTimeUTC) +
                        detailLine('Ray Id', error && error.responseJSON && error.responseJSON.cfray_id)
                    )
                });
            }
        });
    });
});
