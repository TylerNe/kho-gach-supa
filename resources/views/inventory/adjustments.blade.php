@extends('layouts.app')
@section('title', 'Điều chỉnh tồn kho')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>Điều chỉnh tồn kho</h1><p>Tồn đầu kỳ, tăng, giảm và hư hỏng. Chỉ phiếu đã chốt mới thay đổi tồn.</p></div>
    <section class="welcome-panel">
        <a class="ui-button ui-button--primary" href="{{ route('inventory.adjustments.create') }}">Tạo phiếu điều chỉnh</a>
        <div class="grid gap-3 mt-5">
            @forelse($adjustments as $item)
                <article class="border border-slate-200 rounded-md p-4 min-w-0">
                    <a class="font-semibold underline break-words" href="{{ route('inventory.adjustments.show', $item->id) }}">{{ \App\Services\Inventory\Adjustments::TYPES[$item->adjustment_type] ?? 'Điều chỉnh kiểm kê' }}</a>
                    <p>{{ ['draft' => 'Nháp', 'confirmed' => 'Đã chốt', 'cancelled' => 'Đã hủy'][$item->status] }} · {{ \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p>
                    <p class="break-words">{{ $item->reason }}</p>
                </article>
            @empty<p>Chưa có phiếu điều chỉnh. Tạo phiếu đầu tiên khi cần ghi nhận tồn thực tế.</p>@endforelse
        </div>
        <div class="mt-5">{{ $adjustments->links() }}</div>
    </section>
</x-app-shell>
@endsection
