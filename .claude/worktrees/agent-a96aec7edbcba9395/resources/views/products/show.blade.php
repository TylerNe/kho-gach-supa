<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">{{ $product->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $product->sku }} · {{ $product->size ?: 'Chưa có kích thước' }}</p>
            </div>
            <a href="{{ route('products.edit', $product) }}" class="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                Chỉnh sửa
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
            @include('products.show-stats')
            @include('products.image-gallery')
            @include('products.show-stock')
            @include('products.show-details')
        </div>
    </div>
</x-app-layout>
