<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phiếu giao hàng {{ $sale->code }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        @page {
            size: A4 portrait;
            margin: 15mm;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 13px;
            line-height: 1.5;
            color: #1e293b;
        }
        .print-wrapper {
            max-width: 210mm;
            margin: 0 auto;
            background: white;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 16px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 20px;
        }
        .store-info h1 {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .store-info p {
            font-size: 12px;
            color: #475569;
            line-height: 1.6;
        }
        .doc-title {
            text-align: center;
            margin-bottom: 20px;
        }
        .doc-title h2 {
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .doc-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            font-size: 12px;
        }
        .doc-meta div {
            display: flex;
            gap: 8px;
        }
        .doc-meta strong {
            font-weight: 600;
        }
        .info-section {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
        }
        .info-section h3 {
            font-size: 14px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 8px;
        }
        .info-grid dt {
            color: #64748b;
            font-weight: 500;
        }
        .info-grid dd {
            color: #0f172a;
            font-weight: 600;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        thead {
            background: #0f172a;
            color: white;
        }
        thead th {
            padding: 12px 8px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        thead th.text-center { text-align: center; }
        thead th.text-right { text-align: right; }
        tbody tr {
            border-bottom: 1px solid #e2e8f0;
        }
        tbody tr:last-child {
            border-bottom: 2px solid #0f172a;
        }
        tbody td {
            padding: 10px 8px;
            font-size: 13px;
        }
        tbody td.text-center { text-align: center; }
        tbody td.text-right { text-align: right; }
        .product-code {
            font-size: 11px;
            color: #64748b;
            display: block;
            margin-top: 2px;
        }
        .summary {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 14px;
        }
        .summary-row strong {
            font-weight: 700;
        }
        .notes {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 12px;
        }
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 40px;
            page-break-inside: avoid;
        }
        .signature-box {
            text-align: center;
        }
        .signature-box strong {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .signature-box .date {
            font-size: 11px;
            color: #64748b;
            font-style: italic;
            margin-bottom: 60px;
        }
        .signature-box .name {
            border-top: 1px solid #94a3b8;
            padding-top: 8px;
            font-size: 12px;
            color: #475569;
        }
        .no-print {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: flex;
            gap: 12px;
            z-index: 1000;
        }
        .no-print button, .no-print a {
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s;
        }
        .btn-print {
            background: #38bdf8;
            color: white;
        }
        .btn-print:hover {
            background: #0ea5e9;
        }
        .btn-back {
            background: #e2e8f0;
            color: #0f172a;
        }
        .btn-back:hover {
            background: #cbd5e1;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 0;
                padding: 0;
            }
            .print-wrapper {
                max-width: 100%;
            }
        }
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 16px;
            }
            .doc-meta {
                flex-direction: column;
                gap: 8px;
            }
            .signatures {
                grid-template-columns: 1fr;
                gap: 24px;
            }
            table {
                font-size: 11px;
            }
            thead th, tbody td {
                padding: 8px 4px;
            }
        }
    </style>
</head>
<body>
    <div class="print-wrapper">
        <div class="header">
            <div class="store-info">
                <h1>Cửa hàng Gạch Men Công Thành</h1>
            </div>
        </div>

        <div class="doc-title">
            <h2>Phiếu giao hàng</h2>
        </div>

        <div class="doc-meta">
            <div>
                <strong>Mã phiếu:</strong>
                <span>{{ $sale->code }}</span>
            </div>
            <div>
                <strong>Ngày tạo:</strong>
                <span>{{ $sale->sold_at?->format('d/m/Y H:i') }}</span>
            </div>
            @if($sale->scheduled_delivery_at)
            <div>
                <strong>Giao dự kiến:</strong>
                <span>{{ $sale->scheduled_delivery_at->format('d/m/Y H:i') }}</span>
            </div>
            @endif
        </div>

        <div class="info-section">
            <h3>Thông tin khách hàng</h3>
            <dl class="info-grid">
                <dt>Tên khách hàng:</dt>
                <dd>{{ $sale->customer_name ?: ($sale->customer?->name ?: 'Khách lẻ') }}</dd>
                
                <dt>Số điện thoại:</dt>
                <dd>{{ $sale->customer_phone ?: ($sale->customer?->phone ?: '—') }}</dd>
                
                <dt>Địa chỉ giao hàng:</dt>
                <dd>{{ $sale->delivery_address ?: $sale->customer_address ?: ($sale->customer?->address ?: '—') }}</dd>
                
                @if($sale->construction_site)
                <dt>Địa chỉ công trình:</dt>
                <dd>{{ $sale->construction_site }}</dd>
                @endif
            </dl>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 40px;">STT</th>
                    <th>Sản phẩm</th>
                    <th class="text-center" style="width: 100px;">Số lượng</th>
                    <th class="text-right" style="width: 80px;">m²</th>
                    <th style="width: 120px;">Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalBoxes = 0;
                    $totalM2 = 0;
                @endphp
                @foreach($sale->items as $index => $item)
                @php
                    $boxes = 0;
                    $m2 = 0;
                    if ($item->pieces_per_box > 0) {
                        $boxes = ceil($item->quantity / $item->pieces_per_box);
                        $totalBoxes += $boxes;
                    }
                    if ($item->m2_per_box > 0 && $boxes > 0) {
                        $m2 = $boxes * $item->m2_per_box;
                        $totalM2 += $m2;
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        <span class="product-code">
                            {{ $item->product_sku }}
                            @if($item->product?->size) · {{ $item->product->size }} @endif
                            @if($item->product?->color) · {{ $item->product->color }} @endif
                            @if($item->lot_code) · Lô: {{ $item->lot_code }} @endif
                            @if($item->shade_code) · Sắc độ: {{ $item->shade_code }} @endif
                        </span>
                    </td>
                    <td class="text-center">
                        @if($boxes > 0)
                            {{ number_format($boxes, 0, ',', '.') }} thùng
                            <span class="product-code">({{ number_format($item->quantity) }} viên)</span>
                        @else
                            {{ number_format($item->quantity) }} viên
                        @endif
                    </td>
                    <td class="text-right">
                        @if($m2 > 0)
                            {{ number_format($m2, 2, ',', '.') }}
                        @else
                            —
                        @endif
                    </td>
                    <td style="font-size: 11px; color: #64748b;">{{ $item->note ?: '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary">
            <div class="summary-row">
                <span>Tổng số thùng:</span>
                <strong>{{ number_format($totalBoxes, 0, ',', '.') }} thùng</strong>
            </div>
            @if($totalM2 > 0)
            <div class="summary-row">
                <span>Tổng diện tích:</span>
                <strong>{{ number_format($totalM2, 2, ',', '.') }} m²</strong>
            </div>
            @endif
        </div>

        @if($sale->delivery_note || $sale->note)
        <div class="notes">
            <strong style="display: block; margin-bottom: 4px;">Ghi chú giao hàng:</strong>
            {{ $sale->delivery_note ?: $sale->note }}
        </div>
        @endif

        <div class="signatures">
            <div class="signature-box">
                <strong>Người giao hàng</strong>
                <div class="date">(Ký, ghi rõ họ tên)</div>
                <div class="name">&nbsp;</div>
            </div>
            <div class="signature-box">
                <strong>Người nhận hàng</strong>
                <div class="date">(Ký, ghi rõ họ tên và ngày giờ)</div>
                <div class="name">&nbsp;</div>
            </div>
        </div>
    </div>

    <div class="no-print">
        <button onclick="window.print()" class="btn-print">In / Lưu PDF</button>
        <a href="{{ route('sales.show', $sale) }}" class="btn-back">Quay lại</a>
    </div>
</body>
</html>