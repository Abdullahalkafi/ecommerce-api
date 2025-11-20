<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice - {{ $order->order_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .invoice-header {
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .invoice-title {
            font-size: 32px;
            color: #007bff;
            margin: 0;
        }
        .company-details {
            margin-top: 10px;
        }
        .order-details {
            margin-bottom: 30px;
        }
        .order-details table {
            width: 100%;
        }
        .order-details td {
            padding: 5px 0;
        }
        .order-details .label {
            font-weight: bold;
            width: 150px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .items-table th {
            background-color: #007bff;
            color: white;
            padding: 12px;
            text-align: left;
        }
        .items-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #ddd;
        }
        .items-table tr:last-child td {
            border-bottom: 2px solid #007bff;
        }
        .totals {
            float: right;
            width: 300px;
        }
        .totals table {
            width: 100%;
        }
        .totals td {
            padding: 8px 0;
        }
        .totals .label {
            text-align: right;
            padding-right: 20px;
        }
        .totals .total-row {
            font-weight: bold;
            font-size: 18px;
            border-top: 2px solid #333;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="invoice-header">
        <h1 class="invoice-title">INVOICE</h1>
        <div class="company-details">
            <strong>E-Commerce Platform</strong><br>
            123 Business Street<br>
            City, State 12345<br>
            Email: support@ecommerce.com
        </div>
    </div>

    <div class="order-details">
        <table>
            <tr>
                <td class="label">Invoice Number:</td>
                <td>{{ $order->order_number }}</td>
            </tr>
            <tr>
                <td class="label">Order Date:</td>
                <td>{{ $order->created_at->format('F d, Y') }}</td>
            </tr>
            <tr>
                <td class="label">Status:</td>
                <td>{{ ucfirst($order->status) }}</td>
            </tr>
            <tr>
                <td class="label">Customer:</td>
                <td>
                    {{ $order->user->name }}<br>
                    {{ $order->user->email }}
                </td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>SKU</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
            <tr>
                <td>
                    {{ $item->productVariant->product->name }}<br>
                    <small>{{ $item->productVariant->name }}</small>
                </td>
                <td>{{ $item->productVariant->sku }}</td>
                <td>{{ $item->quantity }}</td>
                <td>${{ number_format($item->price, 2) }}</td>
                <td>${{ number_format($item->subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <table>
            <tr>
                <td class="label">Subtotal:</td>
                <td>${{ number_format($order->subtotal, 2) }}</td>
            </tr>
            <tr>
                <td class="label">Tax (10%):</td>
                <td>${{ number_format($order->tax, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td class="label">Total:</td>
                <td>${{ number_format($order->total, 2) }}</td>
            </tr>
        </table>
    </div>

    <div style="clear: both;"></div>

    <div class="footer">
        <p>Thank you for your business!</p>
        <p>For support, please contact support@ecommerce.com</p>
    </div>
</body>
</html>