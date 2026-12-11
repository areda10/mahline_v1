<p style="margin:0 0 20px"><img src="{{ asset('images/branding/mahline-logo.webp') }}" alt="MAHLINE" width="190" style="display:block;width:190px;height:auto"></p>
<p>{{ __('finance.invoice_email_greeting', ['name' => $invoice->snapshot['customer_name'] ?? __('finance.customer')]) }}</p>
<p>{{ __('finance.invoice_email_body', [
    'number' => $invoice->number,
    'order' => $invoice->snapshot['order_reference'] ?? '',
]) }}</p>
<p>{{ __('finance.invoice_email_amount', ['amount' => mahline_money($invoice->grand_total, $invoice->currency)]) }}</p>
<p>{{ __('finance.invoice_email_access') }}</p>
<p>{{ __('finance.invoice_email_thanks') }}<br>{{ __('finance.invoice_email_signature') }}</p>
