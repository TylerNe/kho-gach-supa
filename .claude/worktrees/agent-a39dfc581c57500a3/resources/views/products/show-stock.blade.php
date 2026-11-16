{{-- Stock by Lots --}}
<div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-5 py-4">
        <h3 class="font-semibold text-slate-900">Tồn theo lô và kho</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3">Kho</th>
                    <th class="px-5 py-3">Lô</th>
                    <th class="px-5 py-3">Sắc độ</th>
                    <th class="px-5 py-3">Calibre</th>
                    <th class="px-5 py-3 text-right">Tồn</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($lots as $lot)
                    <tr>
                        <td class="px-5 py-4">{{ $lot->warehouse?->name }}</td>
                        <td class="px-5 py-4 font-medium">{{ $lot->lot_code }}</td>
                        <td class="px-5 py-4">{{ $lot->shade_code }}</td>
                        <td class="px-5 py-4">{{ $lot->caliber_code }}</td>
                        <td class="px-5 py-4 text-right font-medium">
                            {{ number_format($lot->quantity) }}
                            <small class="ml-2 text-slate-500">viên</small>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-500">Chưa có tồn kho</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
