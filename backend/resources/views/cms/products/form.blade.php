@extends('cms.layouts.app')
@section('title', ($product->exists ? 'Sửa' : 'Thêm') . ' Đồ uống - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ $product->exists ? 'Cập nhật Đồ uống' : 'Thêm Đồ uống mới' }}</h4>
    <a href="{{ route('cms.products.index') }}" class="btn btn-outline-secondary rounded-3">Quay lại</a>
</div>

<div class="hc-card p-4" style="max-width: 720px;">
    <form action="{{ $product->exists ? route('cms.products.update', $product) : route('cms.products.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($product->exists) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label fw-medium">Tên đồ uống <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Danh mục <span class="text-danger">*</span></label>
                <select name="category_id" class="form-select" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Trạng thái</label>
                <select name="status" class="form-select">
                    <option value="active" {{ old('status', $product->status ?? 'active') === 'active' ? 'selected' : '' }}>Đang bán</option>
                    <option value="inactive" {{ old('status', $product->status) === 'inactive' ? 'selected' : '' }}>Ngừng bán</option>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-medium">Hình ảnh</label>
            <input type="file" name="image" class="form-control" accept="image/*">
            @if($product->image)
                <img src="{{ asset($product->image) }}" alt="" class="mt-2 rounded-3" style="height:80px;">
            @endif
        </div>

        <div class="mb-3">
            <label class="form-label fw-medium">Giá theo Size (VNĐ)</label>
            <div class="row g-2">
                @foreach($sizes as $size)
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text fw-bold">{{ $size->name }}</span>
                        <input type="number"
                               name="sizes[{{ $size->id }}]"
                               class="form-control"
                               min="0"
                               step="1000"
                               placeholder="Giá size {{ $size->name }}"
                               value="{{ old('sizes.' . $size->id, $sizePrices[$size->id] ?? '') }}">
                    </div>
                </div>
                @endforeach
            </div>
            <small class="text-muted">Để trống nếu đồ uống không bán size đó.</small>
        </div>

        <div class="mb-4">
            <label class="form-label fw-medium">Mô tả</label>
            <textarea name="description" rows="3" class="form-control">{{ old('description', $product->description) }}</textarea>
        </div>

        <button type="submit" class="btn btn-hc px-4 py-2">
            <i class="bi bi-save me-1"></i> Lưu đồ uống
        </button>
    </form>
</div>
@endsection
