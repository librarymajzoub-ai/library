(() => {
    const input = document.getElementById('accepted_total');
    const field = document.getElementById('acceptedTotalField');
    const error = document.getElementById('acceptedTotalError');
    const discount = document.getElementById('discount');
    const receivedUsd = document.getElementById('received_usd');
    const receivedLbp = document.getElementById('received_lbp');

    function setError(message) {
        input.setCustomValidity(message);
        error.textContent = message;
    }

    window.InvoiceAcceptedTotal = {
        lineTotal(quantity, price, discountPercent) {
            const round = value => Math.round((value + Number.EPSILON) * 1000) / 1000;
            const gross = round(quantity * price);
            return round(Math.max(gross - round(gross * discountPercent / 100), 0));
        },
        update(grossTotal, invoiceType) {
            field.hidden = invoiceType !== 'sale';
            input.disabled = field.hidden || discount.disabled;
            setError('');
            if (input.disabled) {
                input.value = '';
                return;
            }

            const gross = Math.max(0, Number(grossTotal.toFixed(3)));
            input.max = gross.toFixed(3);
            if (input.value === '') return;

            const accepted = Number(input.value);
            if (!Number.isFinite(accepted) || accepted < 0 || accepted > gross || gross === 0) {
                setError(gross === 0 ? 'Add sale items first.' : `Enter an amount from 0 to ${gross.toFixed(3)} USD.`);
                return;
            }

            // Keep enough precision to reproduce the agreed amount after saving.
            discount.value = Number(Math.max(0, (1 - accepted / grossTotal) * 100).toFixed(12));
        }
    };

    input.addEventListener('input', () => {
        if (input.value === '') discount.value = '0';
        window.calculateTotals();
        if (input.value !== '' && input.checkValidity()) {
            receivedUsd.value = Number(input.value).toFixed(3);
            receivedLbp.value = '0';
            window.calculateTotals();
        }
    });

    // A manually entered percentage replaces the accepted-total calculation.
    discount.addEventListener('input', () => {
        input.value = '';
        setError('');
    });
})();
