@extends('admin.layouts.app')
@section('title', ($category->exists ? 'Sửa' : 'Thêm') . ' Danh mục - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ $category->exists ? 'Cập nhật Danh mục' : 'Thêm Danh mục mới' }}</h4>
    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary rounded-3">Quay lại</a>
</div>

<div class="hc-card p-4" style="max-width: 650px;">
    <form action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST">
        @csrf
        @if($category->exists) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label fw-medium">Tên danh mục <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $category->name) }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label fw-medium">Mô tả</label>
            <textarea name="description" rows="3" class="form-control">{{ old('description', $category->description) }}</textarea>
        </div>

        <div class="mb-4">
            <label class="form-label fw-medium">Trạng thái</label>
            <select name="status" class="form-select">
                <option value="active" {{ old('status', $category->status ?? 'active') === 'active' ? 'selected' : '' }}>Hiển thềE/option>
                <option value="inactive" {{ old('status', $category->status) === 'inactive' ? 'selected' : '' }}>Ẩn</option>
            </select>
        </div>

        <button type="submit" class="btn btn-hc px-4 py-2">
            <i class="bi bi-save me-1"></i> Lưu danh mục
        </button>
    </form>
</div>
@endsection
