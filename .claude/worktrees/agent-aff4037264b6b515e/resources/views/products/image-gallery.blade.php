{{-- Product Image Gallery --}}
<div class="rounded-2xl border border-slate-200 bg-white shadow-sm" x-data="{ selectedImage: '{{ $product->primaryImage()?->url() ?? '' }}', showModal: false }">
    <div class="border-b border-slate-100 px-5 py-4">
        <h3 class="font-semibold text-slate-900">Hình ảnh sản phẩm</h3>
    </div>
    <div class="p-6">
        @if($product->images->count() > 0)
            {{-- Main image --}}
            <div class="mb-4 overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                <img :src="selectedImage" alt="{{ $product->name }}" 
                     class="aspect-square w-full cursor-pointer object-cover transition-transform hover:scale-105" 
                     @click="showModal = true">
            </div>
            
            {{-- Thumbnails --}}
            <div class="grid grid-cols-4 gap-3 sm:grid-cols-6 md:grid-cols-8">
                @foreach($product->images as $image)
                    <div class="group relative cursor-pointer overflow-hidden rounded-lg border-2 transition-all" 
                         :class="selectedImage === '{{ $image->url() }}' ? 'border-orange-500' : 'border-slate-200 hover:border-slate-300'"
                         @click="selectedImage = '{{ $image->url() }}'">
                        <img src="{{ $image->url() }}" alt="{{ $image->alt_text }}" 
                             class="aspect-square w-full object-cover" loading="lazy">
                        @if($image->is_primary)
                            <div class="absolute right-1 top-1 rounded bg-orange-500 p-1">
                                <svg class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            
            {{-- Lightbox Modal --}}
            <div x-show="showModal" 
                 x-cloak
                 @click.self="showModal = false"
                 @keydown.escape.window="showModal = false"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/90 p-4"
                 style="display: none;">
                <div class="relative max-h-[90vh] max-w-5xl">
                    <img :src="selectedImage" alt="{{ $product->name }}" class="max-h-[90vh] w-auto rounded-lg">
                    <button @click="showModal = false" 
                            class="absolute right-4 top-4 rounded-full bg-slate-900/60 p-2 text-white hover:bg-slate-900/80">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        @else
            <div class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 py-12">
                <svg class="h-16 w-16 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <p class="mt-2 text-sm text-slate-500">Chưa có hình ảnh</p>
                <a href="{{ route('products.edit', $product) }}" class="mt-3 rounded-lg bg-orange-500 px-4 py-2 text-sm font-medium text-white hover:bg-orange-600">
                    Thêm hình ảnh
                </a>
            </div>
        @endif
    </div>
</div>
