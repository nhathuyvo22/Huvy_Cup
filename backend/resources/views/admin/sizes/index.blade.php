@extends('admin.layouts.app')
@section('title', 'Quản lý Size ly - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Quản lý Size ly</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Các kích cỡ ly đồ uống (S, M, L...)</p>
    </div>
    <a href="{{ route('admin.sizes.create') }}" class="btn btn-hc px-3 py-2">
        <i class="bi bi-plus-lg me-1"></i> Thêm Size
    </a>
</div>

<div class="hc-card p-3">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên Size</th>
                    <th>Mô tả</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sizes as $size)
                <tr>
                    <td>#{{ $size->id }}</td>
                    <td class="fw-bold">{{ $size->name }}</td>
                    <td class="text-muted">{{ $size->description ?? '-' }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.sizes.edit', $size) }}" class="btn btn-sm btn-outline-primary rounded-3">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form action="{{ route('admin.sizes.destroy', $size) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa size này?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger rounded-3"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Chưa có size nào</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $sizes->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
