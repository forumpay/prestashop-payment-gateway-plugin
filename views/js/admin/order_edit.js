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

jQuery(document).ready(function($) {
    let baseUrl = '';
    if (!baseUrl) {
        const protocol = window.location.protocol;
        const host = window.location.host;
        baseUrl = protocol + "//" + host;
    }

    const paymentIdElement = $('.order_payment_id');
    const paymentId = paymentIdElement.text();

    var feeLabelEl  = document.getElementById('forumpay_fee_label');
    var feeAmountEl = document.getElementById('forumpay_fee_amount');
    if (feeLabelEl && feeAmountEl) {
        var label  = feeLabelEl.textContent.trim();
        var amount = feeAmountEl.textContent.trim();
        if (label && amount) {
            var col = '<div class="col-sm text-center">' +
                '<p class="text-muted mb-0"><strong>' + $('<span>').text(label).html() + '</strong></p>' +
                '<strong>' + $('<span>').text(amount).html() + '</strong>' +
                '</div>';
            $('#orderTotal').closest('.col-sm').before(col);
        }
    }

    $('#forumpay_api_sync_payment').on('click', function(e) {
        e.preventDefault();

        var $button = $(this);
        var originalText = $button.text();
        $button.prop('disabled', true);
        $button.text('Syncing ...');

        $.ajax({
            url: baseUrl + '/module/forumpay/rest?ajax&act=syncPayment',
            type: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({
                payment_id: paymentId,
            }),
            success: function(response) {
                $button.prop('disabled', false);
                $button.text(originalText);
                const syncMessage = response?.order_status_changed
                    ? 'Order status updated to: ' + response?.status
                    : 'No updates';
                showForumPayAdminDialog(syncMessage, function () {
                    window.location.reload();
                });
            },
            error: function(error) {
                $button.prop('disabled', false);
                $button.text(originalText);

                showForumPayAdminDialog("Unknown error occurred. Please contact support.");
            }
        });
    });
});
