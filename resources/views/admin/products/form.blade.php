<div class="card-body">
    @if ($categories->isEmpty())
    <div class="alert alert-warning" role="alert">
        Ürün eklemeden önce bir kategori oluşturmalısınız.
        <a href="{{ route('admin.categories.create') }}" class="alert-link">Yeni Kategori</a>
    </div>
    @endif

    <div class="mb-3">
        <label for="category_id" class="form-label">Kategori</label>

        <select id="category_id" name="category_id" class="form-select" required>
            <option value="">Kategori seçiniz</option>
            @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id ?? '') == $category->id)>
                {{ $category->name }}{{ $category->is_active ? '' : ' (Pasif)' }}
            </option>
            @endforeach
        </select>

        @error('category_id')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="name" class="form-label">Ürün adı</label>

        <input
            id="name"
            type="text"
            name="name"
            value="{{ old('name', $product->name ?? '') }}"
            class="form-control"
            maxlength="255"
            required>

        @error('name')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Açıklama</label>

        <textarea id="description" name="description" class="form-control" rows="3" maxlength="500">{{ old('description', $product->description ?? '') }}</textarea>

        @error('description')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="price" class="form-label">Fiyat (TL)</label>

        <input
            id="price"
            type="number"
            name="price"
            value="{{ old('price', $product->price ?? '') }}"
            class="form-control"
            min="0"
            max="999999.99"
            step="0.01"
            required>

        @error('price')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="image" class="form-label">Fotoğraf</label>

        <input id="image" type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">

        <div class="form-text">JPG, PNG veya WebP. Fotoğraf yüklemek zorunlu değildir.</div>

        @error('image')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror

        @if (isset($product) && $product->image)
        <div class="mt-3">
            <img
                src="{{ asset('storage/' . $product->image) }}"
                alt="{{ $product->name }}"
                width="120"
                height="120"
                class="rounded object-fit-cover">
        </div>

        <input type="hidden" name="remove_image" value="0">

        <div class="form-check mt-2">
            <input
                id="remove_image"
                type="checkbox"
                name="remove_image"
                value="1"
                class="form-check-input"
                @checked(old('remove_image', '0') == '1')>

            <label for="remove_image" class="form-check-label">Mevcut fotoğrafı kaldır</label>
        </div>

        <div class="form-text">Yeni fotoğraf seçerseniz mevcut fotoğrafın yerine yüklenir.</div>
        @endif

        @error('remove_image')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <input type="hidden" name="is_available" value="0">

    <div class="form-check">
        <input
            id="is_available"
            type="checkbox"
            name="is_available"
            value="1"
            class="form-check-input"
            @checked(old('is_available', $product->is_available ?? true) == 1)>

        <label for="is_available" class="form-check-label">Stokta var</label>
    </div>

    @error('is_available')
    <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror

    @php
        $selectedTags = old('tags', $product->tags ?? []);
        if (! is_array($selectedTags)) {
            $selectedTags = [];
        }
    @endphp

    <div class="mt-3">
        <label class="form-label d-block">Alerjen &amp; Etiket Rozetleri</label>
        <div class="d-flex flex-wrap gap-3">
            @foreach (\App\Models\Product::AVAILABLE_TAGS as $tagKey => $tagMeta)
            <div class="form-check">
                <input
                    id="tag-{{ $tagKey }}"
                    type="checkbox"
                    name="tags[]"
                    value="{{ $tagKey }}"
                    class="form-check-input"
                    @checked(in_array($tagKey, $selectedTags, true))>
                <label for="tag-{{ $tagKey }}" class="form-check-label">
                    <span class="badge {{ $tagMeta['badge'] }}">{{ $tagMeta['label'] }}</span>
                </label>
            </div>
            @endforeach
        </div>
        @error('tags')
        <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>
