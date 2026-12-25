@extends('admin.layouts.app')
@section('title', ($conflict->exists ? 'Sửa' : 'Thêm') . ' Xung đột Topping - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ $conflict->exists ? 'Cập nhật Quy tắc Xung đột' : 'Thêm Quy tắc Xung đột' }}</h4>
    <a href="{{ route('admin.topping-conflicts.index') }}" class="btn btn-outline-secondary rounded-3">Quay lại</a>
</div>

<div class="hc-card p-4" style="max-width: 700px;">
    <form action="{{ $conflict->exists ? route('admin.topping-conflicts.update', $conflict) : route('admin.topping-conflicts.store') }}" method="POST">
        @csrf
        @if($conflict->exists) @method('PUT') @endif

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Topping thứ nhất <span class="text-danger">*</span></label>
                <select name="topping_id" class="form-select @error('topping_id') is-invalid @enderror" required>
                    <option value="">-- Chọn topping --</option>
                    @foreach($toppings as $topping)
                        <option value="{{ $topping->id }}" {{ (int) old('topping_id', $conflict->topping_id) === (int) $topping->id ? 'selected' : '' }}>
                            {{ $topping->name }} ({{ $topping->status === 'active' ? 'Đang bán' : 'Ngừng bán' }})
                        </option>
                    @endforeach
                </select>
                @error('topping_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Topping thứ hai <span class="text-danger">*</span></label>
                <select name="conflicting_topping_id" class="form-select @error('conflicting_topping_id') is-invalid @enderror" required>
                    <option value="">-- Chọn topping --</option>
                    @foreach($toppings as $topping)
                        <option value="{{ $topping->id }}" {{ (int) old('conflicting_topping_id', $conflict->conflicting_topping_id) === (int) $topping->id ? 'selected' : '' }}>
                            {{ $topping->name }} ({{ $topping->status === 'active' ? 'Đang bán' : 'Ngừng bán' }})
                        </option>
                    @endforeach
                </select>
                @error('conflicting_topping_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-medium">Loại xung đột <span class="text-danger">*</span></label>
            <select name="type" class="form-select @error('type') is-invalid @enderror" required>
                <option value="warning" {{ old('type', $conflict->type) === 'warning' ? 'selected' : '' }}>Warning (Cảnh báo, vẫn cho đặt)</option>
                <option value="block" {{ old('type', $conflict->type) === 'block' ? 'selected' : '' }}>Block (Chặn không cho kết hợp)</option>
            </select>
            @error('type')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-medium">Lý do <span class="text-danger">*</span></label>
            <input type="text" name="reason" class="form-control @error('reason') is-invalid @enderror" value="{{ old('reason', $conflict->reason) }}" required>
            @error('reason')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $conflict->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="is_active">Kích hoạt quy tắc</label>
        </div>

        <button type="submit" class="btn btn-hc px-4 py-2">
            <i class="bi bi-save me-1"></i> Lưu quy tắc
        </button>
    </form>
</div>
@endsection
