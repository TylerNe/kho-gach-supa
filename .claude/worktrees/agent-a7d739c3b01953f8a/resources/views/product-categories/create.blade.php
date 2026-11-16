<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Tạo nhóm sản phẩm mới</h2>
                <p class="mt-1 text-sm text-slate-500">Thêm nhóm sản phẩm mới vào hệ thống</p>
            </div>
            <a href="{{ route('products.index') }}" class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200">
                ← Quay lại
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('product-categories.store') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                @csrf

                <div class="space-y-5">
                    {{-- Name --}}
                    <div>
                        <label for="name" class="mb-2 block text-sm font-medium text-slate-700">
                            Tên nhóm sản phẩm <span class="text-orange-600">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="name" 
                            id="name" 
                            value="{{ old('name') }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500 @error('name') border-red-500 @enderror"
                            placeholder="VD: Gạch lát nền, Gạch ốp tường...">
                        @error('name')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Description --}}
                    <div>
                        <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                            Mô tả
                        </label>
                        <textarea 
                            name="description" 
                            id="description" 
                            rows="3"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500 @error('description') border-red-500 @enderror"
                            placeholder="Mô tả ngắn về nhóm sản phẩm...">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Is Active --}}
                    <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <input 
                            type="checkbox" 
                            name="is_active" 
                            id="is_active" 
                            value="1"
                            {{ old('is_active', true) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <label for="is_active" class="text-sm font-medium text-slate-700">
                            Kích hoạt nhóm sản phẩm này
                        </label>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                    <a href="{{ route('products.index') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                        Hủy
                    </a>
                    <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                        Tạo nhóm sản phẩm
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
