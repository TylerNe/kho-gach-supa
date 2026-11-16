@extends('layouts.app')
@section('title', 'Phiếu nhập')
@section('content')
<x-app-shell>
    <div class="page-heading flex flex-wrap justify-between gap-4"><div><h1>Phiếu nhập</h1><p>Theo dõi phiếu nhập của cửa hàng.</p></div><a class="ui-button ui-button--primary" href="{{ route('inventory.receipts.create') }}">Tạo phiếu nháp</a></div>
    @if(session('success'))<div class="ui-alert ui-alert--success mt-5" role="status">{{ session('success') }}</div>@endif
    <section class="welcome-panel"><div class="grid gap-3">@forelse($receipts as $receipt)
        <article class="border border-slate-200 rounded-md p-4"><h2 class="font-semibold"><a class="underline" href="{{ route('inventory.receipts.show', $receipt->id) }}">{{ $receipt->receipt_number }}</a></h2><p>{{ \Carbon\Carbon::parse($receipt->receipt_date)->format('d/m/Y') }} · {{ ['draft' => 'Nháp', 'confirmed' => 'Đã xác nhận', 'cancelled' => 'Đã hủy'][$receipt->status] }}</p></article>
    @empty<p>Chưa có phiếu nhập.</p>@endforelse</div><div class="mt-5">{{ $receipts->links() }}</div></section>
</x-app-shell>
@endsection
