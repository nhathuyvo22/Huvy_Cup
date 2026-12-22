@extends('admin.layouts.app')
@section('title', 'Quản lý Người dùng - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Quản lý Người dùng</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Danh sách tài khoản hềEthống</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-hc px-3 py-2">
        <i class="bi bi-plus-lg me-1"></i> Thêm người dùng
    </a>
</div>

<div class="hc-card p-3">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>HềEtên</th>
                    <th>Email</th>
                    <th>SềEđiện thoại</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td>#{{ $user->id }}</td>
                    <td class="fw-semibold">{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->phone ?? '-' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $user->role->name ?? 'N/A' }}</span></td>
                    <td>
                        @if($user->status === 'active')
                            <span class="badge bg-success-subtle text-success">Hoạt động</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">Đã khóa</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary rounded-3">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa người dùng này?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger rounded-3"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có người dùng nào</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
