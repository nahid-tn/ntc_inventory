<script>
$(document).ready(function () {

    let selectedSaleId = @json($selectedSaleId ?? '');

    // Customer Autocomplete
    $("#customer_name").autocomplete({

        source: "{{ route('customer.autocomplete') }}",

        minLength: 1,

        select: function (event, ui) {

            $("#customer_id").val(ui.item.id);
            $("#customer_name").val(ui.item.value);

            loadInvoices(ui.item.id, '');

            return false;
        },

        change: function (event, ui) {

            if (!ui.item) {
                $("#customer_id").val('');
                $("#sale_id").html(
                    '<option value="">-- Without Invoice --</option>'
                );

                $("#invoice_result").hide();
            }
        }

    });

    // Load Customer Invoices
    function loadInvoices(customerId, selectedId) {

        if (!customerId) {
            $("#sale_id").html(
                '<option value="">-- Without Invoice --</option>'
            );
            return;
        }

        $.getJSON(
            "{{ url('/customer') }}/" + customerId + "/sales-invoices",
            function (data) {

                let options =
                    '<option value="">-- Without Invoice --</option>';

                $.each(data, function (index, invoice) {

                    let due = parseFloat(invoice.due_amount || 0);

                    options += `
                        <option value="${invoice.id}">
                            ${invoice.invoice_no}
                            | Date: ${invoice.date}
                            | Due: ${due.toFixed(2)}
                        </option>
                    `;

                });

                $("#sale_id").html(options);

                if (selectedId) {
                    $("#sale_id").val(selectedId).trigger('change');
                }

            }
        );
    }

    // Invoice Information
    $("#sale_id").on('change', function () {

        let invoiceId = $(this).val();

        if (!invoiceId) {
            $("#invoice_result").hide();
            return;
        }

        $.getJSON(
            "{{ url('/sales-invoice') }}/" + invoiceId + "/payment-info",
            function (data) {

                $("#res_invoice_no").text(data.invoice_no);
                $("#res_invoice_date").text(data.date);
                $("#res_total").text(
                    parseFloat(data.total_amount).toFixed(2)
                );
                $("#res_paid").text(
                    parseFloat(data.paid_amount).toFixed(2)
                );
                $("#res_due").text(
                    parseFloat(data.due_amount).toFixed(2)
                );

                let html = '';

                if (data.payments && data.payments.length > 0) {

                    $.each(data.payments, function (index, payment) {

                        html += `
                            <li>
                                ${payment.date}
                                | ${parseFloat(payment.amount).toFixed(2)}
                                | ${payment.method ?? ''}
                                ${payment.track ? '| ' + payment.track : ''}
                            </li>
                        `;

                    });

                } else {

                    html = '<li>No previous payments.</li>';

                }

                $("#res_payments").html(html);

                $("#invoice_result").show();

            }
        );

    });

    // Edit Page: Load Existing Customer's Invoices
    let customerId = $("#customer_id").val();

    if (customerId) {
        loadInvoices(customerId, selectedSaleId);
    }

});
</script>