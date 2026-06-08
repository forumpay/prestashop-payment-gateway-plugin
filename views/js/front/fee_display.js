document.addEventListener('DOMContentLoaded', function () {
    var labelEl = document.getElementById('forumpay_fee_label');
    var amountEl = document.getElementById('forumpay_fee_amount');
    if (!labelEl || !amountEl) {
        return;
    }

    var label = labelEl.textContent.trim();
    var amount = amountEl.textContent.trim();
    if (!label || !amount) {
        return;
    }

    // Order confirmation page: tr.total-value (2 columns)
    var totalRow = document.querySelector('tr.total-value');
    if (totalRow) {
        var feeRow = document.createElement('tr');
        var td1 = document.createElement('td');
        var td2 = document.createElement('td');
        td1.textContent = label;
        td2.textContent = amount;
        feeRow.appendChild(td1);
        feeRow.appendChild(td2);
        totalRow.parentNode.insertBefore(feeRow, totalRow);
        return;
    }

    // Order detail page (desktop): tr.line-total (colspan=3 + 1 column)
    totalRow = document.querySelector('tr.line-total');
    if (totalRow) {
        var feeRow = document.createElement('tr');
        feeRow.className = 'text-xs-right';
        var td1 = document.createElement('td');
        td1.setAttribute('colspan', '3');
        var td2 = document.createElement('td');
        td1.textContent = label;
        td2.textContent = amount;
        feeRow.appendChild(td1);
        feeRow.appendChild(td2);
        totalRow.parentNode.insertBefore(feeRow, totalRow);

        // Order detail page (mobile): div.order-total inside .order-totals
        var mobileTotals = document.querySelector('.order-totals');
        if (mobileTotals) {
            var mobileTotalRow = mobileTotals.querySelector('.order-total:last-child');
            if (mobileTotalRow) {
                var mobileRow = document.createElement('div');
                mobileRow.className = 'order-total row';
                var col1 = document.createElement('div');
                col1.className = 'col-xs-8';
                col1.textContent = label;
                var col2 = document.createElement('div');
                col2.className = 'col-xs-4 text-xs-right';
                col2.textContent = amount;
                mobileRow.appendChild(col1);
                mobileRow.appendChild(col2);
                mobileTotals.insertBefore(mobileRow, mobileTotalRow);
            }
        }
    }
});
