{{--
    Shared product form partial.
    Usage: @include('admin.products._form', ['product' => $product ?? null, 'categories' => $categories])
--}}

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
                <div class="row g-3">
                    {{-- Arabic Name --}}
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Name') }} (AR)</label>
                        <input type="text" name="name_ar"
                               class="form-control @error('name_ar') is-invalid @enderror"
                               value="{{ old('name_ar', $product->name_ar ?? '') }}" required>
                        @error('name_ar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    {{-- English Name --}}
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Name') }} (EN)</label>
                        <input type="text" name="name_en"
                               class="form-control @error('name_en') is-invalid @enderror"
                               value="{{ old('name_en', $product->name_en ?? '') }}" required>
                        @error('name_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    {{-- Arabic Description --}}
                    <div class="col-12">
                        <label class="form-label">{{ __('Description') }} (AR)</label>
                        <textarea name="description_ar" rows="3"
                                  class="form-control @error('description_ar') is-invalid @enderror">{{ old('description_ar', $product->description_ar ?? '') }}</textarea>
                        @error('description_ar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    {{-- English Description --}}
                    <div class="col-12">
                        <label class="form-label">{{ __('Description') }} (EN)</label>
                        <textarea name="description_en" rows="3"
                                  class="form-control @error('description_en') is-invalid @enderror">{{ old('description_en', $product->description_en ?? '') }}</textarea>
                        @error('description_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    {{-- Category --}}
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Category') }}</label>
                        <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            <option value="">— {{ __('Category') }} —</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}"
                                {{ old('category_id', $product->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    {{-- Price --}}
                    <div class="col-md-3">
                        <label class="form-label">{{ __('Price') }} ({{ __('SYP') }})</label>
                        <input type="number" name="price" step="0.01"
                               class="form-control @error('price') is-invalid @enderror"
                               value="{{ old('price', $product->price ?? '') }}" required min="0">
                        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    {{-- Online stock --}}
                    <div class="col-md-6">
                        <label class="form-label">{{ __('shop.products.stock') }}</label>
                        <input type="number" name="stock_quantity" min="0" step="1"
                               class="form-control @error('stock_quantity') is-invalid @enderror"
                               value="{{ old('stock_quantity', $product->stock_quantity ?? '') }}"
                               placeholder="{{ __('shop.products.stock_unlimited') }}">
                        <div class="form-text">{{ __('shop.products.stock_help') }}</div>
                        @error('stock_quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    {{-- Sort Order --}}
                    <div class="col-md-3">
                        <label class="form-label">{{ app()->getLocale() === 'ar' ? 'الترتيب' : 'Sort Order' }}</label>
                        <input type="number" name="sort_order"
                               class="form-control"
                               value="{{ old('sort_order', $product->sort_order ?? 0) }}" min="0">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Image upload --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
            <div class="card-body p-4">
                <label class="form-label">{{ __('Image') }}</label>
                <div class="text-center mb-3">
                    <img id="imagePreview"
                         src="{{ isset($product) && $product->image ? asset('storage/'.$product->image) : asset('images/product-placeholder.png') }}"
                         alt="preview"
                         style="width:100%;height:160px;object-fit:cover;border-radius:.75rem;">
                </div>
                <input type="file" name="image" id="productImage"
                       class="form-control @error('image') is-invalid @enderror"
                       accept="image/*">
                @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @if(isset($product) && $product->image)
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image" value="1">
                        <label class="form-check-label" for="remove_image">{{ __('Remove image') }}</label>
                    </div>
                @endif
            </div>
        </div>

        {{-- Toggles --}}
        <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active"
                               id="is_active" value="1"
                               {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-600" for="is_active">{{ __('Active') }}</label>
                    </div>
                </div>
                <div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_featured"
                               id="is_featured" value="1"
                               {{ old('is_featured', $product->is_featured ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-600" for="is_featured">{{ __('Featured') }}</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-brand rounded-pill px-5">{{ __('Save') }}</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
            {{ __('Cancel') }}
        </a>
    </div>
</div>
