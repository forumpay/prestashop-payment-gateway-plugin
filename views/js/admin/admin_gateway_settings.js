jQuery(document).ready(function ($) {
    let baseUrl = '';
    if (!baseUrl) {
        const protocol = window.location.protocol;
        const host = window.location.host;
        baseUrl = protocol + "//" + host + "/module/forumpay/rest?ajax&act=ping";
    }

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

    const pingButton = $('#form_api_test_button');
    pingButton.parent().css('margin', '0');
    pingButton.closest('.form-group.row').find('label').css('visibility', 'hidden');
    pingButton.addClass('btn-primary');

    pingButton.on('click', function (e) {
        e.preventDefault();

        var $button = $(this);
        var originalText = $button.text();
        $button.prop('disabled', true);
        $button.text('Testing ...');

        // You can perform AJAX calls or other logic here
        $.ajax({
            url: baseUrl, // This is a global variable in admin that points to admin-ajax.php
            type: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({
                apiEnv: $('#form_api_url').val(),
                apiKey: $('#form_api_user').val(),
                apiSecret: $('#form_api_key').val(),
                apiUrlOverride: $('#form_api_url_override').val(),
                webhookUrl: $('#form_webhook_url').val(),
            }),
            showLoader: true,
            success: function (response) {
                $button.prop('disabled', false);
                $button.text(originalText);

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
                $button.prop('disabled', false);
                $button.text(originalText);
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
