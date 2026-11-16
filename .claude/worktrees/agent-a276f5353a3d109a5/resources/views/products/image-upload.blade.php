{{-- Image upload section --}}
<div class="mt-8 border-t border-slate-200 pt-8">
    <h3 class="mb-4 text-lg font-semibold text-slate-900">Hình ảnh sản phẩm</h3>
    
    @if($product->exists && $product->images->count() > 0)
        <div class="mb-6" x-data="{ deletedImages: [] }">
            <label class="form-label">Ảnh hiện có</label>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                @foreach($product->images as $image)
                    <div class="group relative overflow-hidden rounded-lg border-2 transition-all" 
                         :class="deletedImages.includes({{ $image->id }}) ? 'border-rose-300 opacity-50' : 'border-slate-200'">
                        <img src="{{ $image->url() }}" alt="{{ $image->alt_text }}" class="aspect-square w-full object-cover" loading="lazy">
                        
                        @if($image->is_primary)
                            <div class="absolute left-2 top-2 rounded-full bg-orange-500 px-2 py-1 text-xs font-semibold text-white">
                                Ảnh đại diện
                            </div>
                        @endif
                        
                        <div class="absolute inset-0 flex items-center justify-center gap-2 bg-slate-900/60 opacity-0 transition-opacity group-hover:opacity-100">
                            @if(!$image->is_primary)
                                <label class="cursor-pointer rounded-lg bg-orange-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-orange-600">
                                    <input type="radio" name="primary_image_id" value="{{ $image->id }}" class="sr-only">
                                    Đặt làm đại diện
                                </label>
                            @endif
                            <button type="button" 
                                    @click="deletedImages.includes({{ $image->id }}) ? deletedImages = deletedImages.filter(id => id !== {{ $image->id }}) : deletedImages.push({{ $image->id }})"
                                    class="rounded-lg px-3 py-1.5 text-xs font-medium text-white transition-colors"
                                    :class="deletedImages.includes({{ $image->id }}) ? 'bg-emerald-500 hover:bg-emerald-600' : 'bg-rose-500 hover:bg-rose-600'">
                                <span x-text="deletedImages.includes({{ $image->id }}) ? 'Hoàn tác' : 'Xóa'"></span>
                            </button>
                        </div>
                    </div>
                    <input type="hidden" :name="deletedImages.includes({{ $image->id }}) ? 'delete_images[]' : ''" value="{{ $image->id }}">
                @endforeach
            </div>
        </div>
    @endif
    
    <div>
        <label class="form-label">Thêm ảnh mới</label>
        <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" 
               class="block w-full rounded-lg border border-slate-300 text-sm file:mr-4 file:border-0 file:bg-orange-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-orange-600 hover:file:bg-orange-100"
               onchange="previewImages(this)">
        <p class="mt-1 text-xs text-slate-500">Định dạng: JPEG, PNG, WebP. Tối đa 5MB/ảnh. Có thể chọn nhiều ảnh cùng lúc.</p>
        
        <div id="image-preview" class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4"></div>
    </div>
</div>

<script>
function previewImages(input) {
    const preview = document.getElementById('image-preview');
    preview.innerHTML = '';
    
    if (input.files) {
        Array.from(input.files).forEach((file, index) => {
            if (file.type.match('image.*')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const div = document.createElement('div');
                    div.className = 'relative overflow-hidden rounded-lg border-2 border-emerald-300';
                    div.innerHTML = `
                        <img src="${e.target.result}" class="aspect-square w-full object-cover" alt="Preview ${index + 1}">
                        <div class="absolute left-2 top-2 rounded-full bg-emerald-500 px-2 py-1 text-xs font-semibold text-white">
                            Ảnh mới
                        </div>
                    `;
                    preview.appendChild(div);
                };
                reader.readAsDataURL(file);
            }
        });
    }
}
</script>
