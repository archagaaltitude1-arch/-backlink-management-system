<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 28px 32px; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #152029;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            line-height: 1.45;
        }
        .sheet { border: 1px solid #e3e8ee; }
        .accent { height: 6px; background: #ff4917; }
        .pad { padding: 28px 32px 32px; }
        table { border-collapse: collapse; }
        .top { width: 100%; border-bottom: 1px solid #e3e8ee; margin-bottom: 22px; }
        .top td { vertical-align: top; padding-bottom: 22px; }
        .mark {
            width: 32px;
            height: 32px;
            background: #d63a10;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            border-radius: 8px;
        }
        .brand { padding-left: 10px; font-size: 16px; font-weight: 700; }
        h1 { margin: 14px 0 0; font-size: 28px; line-height: 1.1; }
        .invoice-no { margin: 6px 0 0; color: #d63a10; font-size: 13px; font-weight: 700; }
        .company { width: 230px; text-align: right; color: #5b6770; }
        .company strong { display: block; margin-bottom: 6px; color: #152029; font-size: 13px; }
        .meta { width: 100%; margin-bottom: 8px; }
        .meta td { vertical-align: top; }
        .gap { width: 16px; }
        .card { border: 1px solid #e3e8ee; border-radius: 12px; background: #fbfcfd; padding: 14px 16px; }
        .card h2 {
            margin: 0 0 8px;
            color: #d63a10;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .card p { margin: 0; }
        .name { margin-bottom: 4px; font-size: 14px; font-weight: 700; }
        .muted { color: #5b6770; }
        .items { width: 100%; margin-top: 22px; border: 1px solid #e3e8ee; }
        .items th {
            background: #152029;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            text-align: left;
            padding: 10px 12px;
        }
        .items td { padding: 10px 12px; border-top: 1px solid #e3e8ee; vertical-align: top; }
        .items th.num, .items td.num { text-align: right; white-space: nowrap; }
        .service { font-weight: 700; }
        .summary { width: 100%; margin-top: 18px; }
        .summary-box { width: 250px; border: 1px solid #e3e8ee; border-radius: 12px; }
        .summary-box td { padding: 6px 14px; color: #5b6770; }
        .summary-box td.amount { text-align: right; color: #152029; font-weight: 700; }
        .summary-box tr.total td {
            border-top: 1px solid #e3e8ee;
            padding-top: 12px;
            padding-bottom: 12px;
            color: #152029;
            font-size: 16px;
            font-weight: 700;
        }
        .payment { margin-top: 18px; border-left: 4px solid #ff4917; background: #fff8f5; padding: 12px 14px; }
        .payment h2 { margin: 0 0 6px; font-size: 12px; letter-spacing: 0.04em; text-transform: uppercase; }
        .payment p { margin: 0; color: #5b6770; }
        .footer { margin-top: 22px; padding-top: 14px; border-top: 1px solid #e3e8ee; color: #5b6770; font-size: 11px; text-align: center; }
    </style>
</head>
<body>
    @php
        $company = app(\App\Support\SiteSettings::class)->companyLines();
        $order = $invoice->order;
        $order->loadMissing('items');
        $billingAddress = $invoice->customer->billingAddresses
            ->sortByDesc(fn ($address) => [(int) $address->is_default, $address->id])
            ->first();
        $subtotal = $order->merchandiseTotal();
        $packageDiscount = $order->packageDiscountIsSeparate() ? (float) $order->package_discount_amount : 0.0;
        $discount = (float) $order->discount_amount;
    @endphp
    <div class="sheet">
        <div class="accent"></div>
        <div class="pad">
            <table class="top">
                <tr>
                    <td>
                        <table>
                            <tr>
                                <td class="mark">L</td>
                                <td class="brand">LinksBee</td>
                            </tr>
                        </table>
                        <h1>Invoice</h1>
                        <p class="invoice-no">{{ $invoice->invoice_number }}</p>
                    </td>
                    <td class="company">
                        <strong>{{ $company['name'] }}</strong>
                        {{ $company['address'] }}<br>
                        {{ $company['locality'] }}<br>
                        {{ $company['country'] }}
                        <br><br>
                        Issued {{ $invoice->issued_at->format('M j, Y') }}
                    </td>
                </tr>
            </table>

            <table class="meta">
                <tr>
                    <td class="card" width="50%">
                        <h2>Bill to</h2>
                        <p class="name">{{ $billingAddress?->full_name ?: $invoice->customer->name }}</p>
                        <p class="muted">{{ $invoice->customer->email }}</p>
                        @if ($billingAddress)
                            @if (filled($billingAddress->company))
                                <p class="muted">{{ $billingAddress->company }}</p>
                            @endif
                            <p class="muted">{{ $billingAddress->address_line_1 }}</p>
                            @if (filled($billingAddress->address_line_2))
                                <p class="muted">{{ $billingAddress->address_line_2 }}</p>
                            @endif
                            <p class="muted">{{ collect([$billingAddress->city, $billingAddress->state, $billingAddress->postal_code])->filter()->implode(', ') }}</p>
                            <p class="muted">{{ $billingAddress->country }}</p>
                        @endif
                    </td>
                    <td class="gap"></td>
                    <td class="card" width="50%">
                        <h2>Order</h2>
                        <p class="name">{{ $invoice->order->order_number }}</p>
                        <p class="muted">Payment confirmation for this order</p>
                    </td>
                </tr>
            </table>

            <table class="items">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th class="num">Qty</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->order->items as $item)
                        <tr>
                            <td class="service">{{ $item->item_name }}</td>
                            <td class="num">{{ $item->quantity }}</td>
                            <td class="num">${{ number_format($item->unit_price * $item->quantity, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="summary">
                <tr>
                    <td></td>
                    <td class="summary-box">
                        <table width="100%">
                            <tr>
                                <td>Subtotal</td>
                                <td class="amount">${{ number_format($subtotal, 2) }}</td>
                            </tr>
                            @if ($packageDiscount > 0)
                                <tr>
                                    <td>Package discount</td>
                                    <td class="amount">-${{ number_format($packageDiscount, 2) }}</td>
                                </tr>
                            @endif
                            @if ($discount > 0)
                                <tr>
                                    <td>{{ $order->discountLabel() }}</td>
                                    <td class="amount">-${{ number_format($discount, 2) }}</td>
                                </tr>
                            @endif
                            <tr class="total">
                                <td>Total</td>
                                <td class="amount">${{ number_format($invoice->total_amount, 2) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            @if (isset($payment))
                <div class="payment">
                    <h2>Payment received</h2>
                    <p>
                        Method: {{ $payment->payment_method }}<br>
                        Reference: {{ $payment->transaction_id }}
                        @if ($payment->paid_at)
                            <br>Paid on: {{ $payment->paid_at->format('M j, Y') }}
                        @endif
                    </p>
                </div>
            @endif

            <p class="footer">Thank you for your business. This invoice was issued by {{ $company['name'] }}.</p>
        </div>
    </div>
</body>
</html>
