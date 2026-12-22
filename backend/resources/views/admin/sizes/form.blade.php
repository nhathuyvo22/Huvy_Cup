@extends('admin.layouts.app')
@section('title', ($size->exists ? 'Sửa' : 'Thêm') . ' Size - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ $size->exists ? 'Cập nhật Size' : 'Thêm Size mới' }}</h4>
    <a href="{{ route('admin.sizes.index') }}" class="btn btn-outline-secondary rounded-3">Quay lại</a>
</div>

<div class="hc-card p-4" style="max-width: 550px;">
    <form action="{{ $size->exists ? route('admin.sizes.update', $size) : route('admin.sizes.store') }}" method="POST">
        @csrf
        @if($size->exists) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label fw-medium">Tên Size <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="VD: S, M, L" value="{{ old('name', $size->name) }}" required>
        </div>

        <div class="mb-4">
            <label class="form-label fw-medium">Mô tả</label>
            <input type="text" name="description" class="form-control" placeholder="VD: Size vừa (500ml)" value="{{ old('description', $size->description) }}">
        </div>

        <button type="submit" class="btn btn-hc px-4 py-2">
            <i class="bi bi-save me-1"></i> Lưu Size
        </button>
    </form>
</div>
@endsection
