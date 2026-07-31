jQuery(document).ready(function ($) {
    const baseUrl = window.location.protocol + '//' + window.location.host
        + '/module/forumpay/rest?ajax&act=ping';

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

                const {webhookSuccess, webhookPingResponse, message} = response || {};
                const {status, duration, webhookUrl, responseCode, responseBody} = webhookPingResponse || {};

                if (!webhookSuccess || !webhookPingResponse) {
                    alert(`Server responded: ${message}`);
                    return;
                }

                if (webhookSuccess === 'OK') {
                    alert(`Server responded: ${message}\n\nWebhook responded: ${webhookSuccess}`);
                    return;
                }

                alert(`Server responded: ${response?.message}\n\nWebhook responded: ${webhookSuccess}
                    Status: ${status}
                    Duration: ${duration} seconds
                    Webhook URL: ${webhookUrl}
                    ${responseCode ? `Response Code: ${responseCode}` : ''}
                    ${responseBody ? `Response Body: ${responseBody}` : ''}
                `);
            },
            error: function (error) {
                $button.text(originalText);
                updateTestButtonState();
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

                message += error?.responseJSON?.message ?? "Unknown error occurred. Please contact support."

                message += "\n\n" + "Date: " + currentDateTimeUTC;
                if (error?.responseJSON?.cfray_id) {
                    message += "\n" + "Ray Id: " + error?.responseJSON?.cfray_id;
                }

                alert(message);
            }
        });
    });
});
