<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Tạo đơn hàng mới</h2>
                <p class="mt-1 text-sm text-slate-500">Nhập thông tin đơn hàng và sản phẩm</p>
            </div>
            <a href="{{ route('sales.index') }}" class="rounded-xl bg-slate-600 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                Quay lại
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            @if($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4">
                    <ul class="list-disc list-inside text-sm text-rose-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('sales.store') }}" x-data="saleForm()">
                @csrf
