<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-slate-100 leading-tight">
                Khách hàng
            </h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Search Bar -->
            <div class="mb-6">
                <form method="GET" action="{{ route('customers.index') }}" class="flex gap-3">
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ $search }}"
                        placeholder="Tìm khách hàng (tên, SĐT, mã...)"
                        class="flex-1 rounded-lg border-slate-700 bg-slate-800 text-slate-100 placeholder-slate-500 focus:border-cyan-500 focus:ring-cyan-500"
                    >
                    <button type="submit" class="px-6 py-2.5 bg-cyan-500 hover:bg-cyan-600 text-white rounded-lg font-medium transition-colors">
                        Tìm kiếm
                    </button>
                    @if($search)
                        <a href="{{ route('customers.index') }}" class="px-6 py-2.5 bg-slate-700 hover:bg-slate-600 text-slate-200 rounded-lg font-medium transition-colors">
                            Xóa
                        </a>
                    @endif
                </form>
            </div>

            <!-- Customers Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($customers as $customer)
                    <a href="{{ route('customers.show', $customer) }}" 
                       class="block bg-slate-800 rounded-2xl border border-slate-700 p-6 hover:border-cyan-500 transition-all hover:shadow-lg hover:shadow-cyan-500/10">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-slate-100 mb-1">{{ $customer->name }}</h3>
                                <p class="text-sm text-slate-400">{{ $customer->code }}</p>
                            </div>
                            @if($customer->is_active)
                                <span class="px-2 py-1 bg-green-500/10 text-green-400 text-xs rounded-md">Hoạt động</span>
                            @else
                                <span class="px-2 py-1 bg-slate-600 text-slate-400 text-xs rounded-md">Ngưng</span>
                            @endif
                        </div>

                        <div class="space-y-2 mb-4">
                            @if($customer->phone)
                                <div class="flex items-center text-sm text-slate-300">
                                    <svg class="w-4 h-4 mr-2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                    {{ $customer->phone }}
                                </div>
                            @endif
                            @if($customer->address)
                                <div class="flex items-start text-sm text-slate-300">
                                    <svg class="w-4 h-4 mr-2 mt-0.5 text-slate-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span class="line-clamp-2">{{ $customer->address }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="pt-4 border-t border-slate-700 flex items-center justify-between">
                            <div>
                                <p class="text-xs text-slate-500 mb-1">Tổng đơn hàng</p>
                                <p class="text-xl font-bold text-cyan-400">{{ $customer->sales_count }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-slate-500 mb-1">Công nợ</p>
                                <p class="text-sm font-semibold text-orange-400">{{ number_format($customer->receivableBalance()) }} đ</p>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="col-span-full text-center py-16">
                        <svg class="w-16 h-16 mx-auto text-slate-600 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <p class="text-slate-400">
                            @if($search)
                                Không tìm thấy khách hàng nào
                            @else
                                Chưa có khách hàng nào
                            @endif
                        </p>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if($customers->hasPages())
                <div class="mt-6">
                    {{ $customers->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>