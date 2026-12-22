@extends('admin.layouts.app')
@section('title', ($topping->exists ? 'Sửa' : 'Thêm') . ' Topping - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ $topping->exists ? 'Cập nhật Topping' : 'Thêm Topping mới' }}</h4>
    <a href="{{ route('admin.toppings.index') }}" class="btn btn-outline-secondary rounded-3">Quay lại</a>
</div>

<div class="hc-card p-4" style="max-width: 650px;">
    <form action="{{ $topping->exists ? route('admin.toppings.update', $topping) : route('admin.toppings.store') }}" method="POST">
        @csrf
        @if($topping->exists) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label fw-medium">Tên Topping <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $topping->name) }}" required>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Giá (VNāE <span class="text-danger">*</span></label>
                <input type="number" name="price" class="form-control" min="0" step="1000" value="{{ old('price', $topping->price ?? 8000) }}" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Trạng thái</label>
                <select name="status" class="form-select">
                    <option value="active" {{ old('status', $topping->status ?? 'active') === 'active' ? 'selected' : '' }}>Còn hàng</option>
                    <option value="inactive" {{ old('status', $topping->status) === 'inactive' ? 'selected' : '' }}>Hết hàng</option>
                </select>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label fw-medium">Mô tả</label>
            <textarea name="description" rows="3" class="form-control">{{ old('description', $topping->description) }}</textarea>
        </div>

        <button type="submit" class="btn btn-hc px-4 py-2">
            <i class="bi bi-save me-1"></i> Lưu Topping
        </button>
    </form>
</div>
@endsection
