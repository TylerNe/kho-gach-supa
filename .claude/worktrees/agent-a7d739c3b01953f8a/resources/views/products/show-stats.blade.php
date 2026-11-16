{{-- Stats Cards --}}
<div class="grid gap-5 md:grid-cols-4">
    <div class="stat-card">
        <p>Tổng tồn</p>
        <strong>{{ number_format($product->lots_sum_quantity ?? 0) }}</strong>
        <small>{{ $product->describeQty((int) ($product->lots_sum_quantity ?? 0)) }}</small>
    </div>
    <div class="stat-card">
        <p>Giá bán lẻ</p>
        <strong>{{ number_format($product->retail_price, 0, ',', '.') }} đ</strong>
        <small>theo {{ $product->price_unit->label() }}</small>
    </div>
    <div class="stat-card">
        <p>Giá vốn bình quân</p>
        <strong>{{ number_format($product->average_cost, 0, ',', '.') }} đ</strong>
        <small>theo viên</small>
    </div>
    <div class="stat-card">
        <p>Định mức tối thiểu</p>
        <strong>{{ number_format($product->min_stock) }}</strong>
        <small>viên</small>
    </div>
</div>
