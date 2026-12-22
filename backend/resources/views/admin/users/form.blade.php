@extends('admin.layouts.app')
@section('title', ($user->exists ? 'Sửa' : 'Thêm') . ' Người dùng - Huvy Cup CMS')

@section('content')
@php
    $isSelf = $user->exists && (int) $user->id === (int) auth()->id();
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">{{ $user->exists ? 'Cập nhật Người dùng' : 'Thêm Người dùng mới' }}</h4>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary rounded-3">Quay lại</a>
</div>

<div class="hc-card p-4" style="max-width: 700px;">
    <form action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" method="POST">
        @csrf
        @if($user->exists) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label fw-medium">Họ tên <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Số điện thoại</label>
                <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" placeholder="0xxxxxxxxx hoặc +84xxxxxxxxx">
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Vai trò <span class="text-danger">*</span></label>
                @if($isSelf)
                    <input type="hidden" name="role_id" value="{{ $user->role_id }}">
                    <select class="form-select" disabled>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ (int) $user->role_id === (int) $role->id ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Bạn không thể tự thay đổi vai trò của mình.</small>
                @else
                    <select name="role_id" class="form-select @error('role_id') is-invalid @enderror" required>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ (int) old('role_id', $user->role_id) === (int) $role->id ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('role_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                @endif
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-medium">Trạng thái</label>
                @if($isSelf)
                    <input type="hidden" name="status" value="{{ $user->status }}">
                    <select class="form-select" disabled>
                        <option value="active" {{ $user->status === 'active' ? 'selected' : '' }}>Hoạt động</option>
                        <option value="inactive" {{ $user->status === 'inactive' ? 'selected' : '' }}>Đã khóa</option>
                    </select>
                    <small class="text-muted">Bạn không thể tự khóa tài khoản của mình.</small>
                @else
                    <select name="status" class="form-select @error('status') is-invalid @enderror">
                        <option value="active" {{ old('status', $user->status ?? 'active') === 'active' ? 'selected' : '' }}>Hoạt động</option>
                        <option value="inactive" {{ old('status', $user->status) === 'inactive' ? 'selected' : '' }}>Đã khóa</option>
                    </select>
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                @endif
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-4">
                <label class="form-label fw-medium">
                    Mật khẩu {{ $user->exists ? '(Để trống nếu không đổi)' : '*' }}
                </label>
                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" {{ $user->exists ? '' : 'required' }}>
                <small class="text-muted">Tối thiểu 8 ký tự.</small>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6 mb-4">
                <label class="form-label fw-medium">
                    Xác nhận mật khẩu {{ $user->exists ? '' : '*' }}
                </label>
                <input type="password" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" {{ $user->exists ? '' : 'required' }}>
                @error('password_confirmation')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <button type="submit" class="btn btn-hc px-4 py-2">
            <i class="bi bi-save me-1"></i> Lưu dữ liệu
        </button>
    </form>
</div>
@endsection
