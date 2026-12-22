@extends('admin.layouts.app')
@section('title', 'Quản lý Danh mục - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Quản lý Danh mục</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Phân loại đềEuống của cửa hàng</p>
    </div>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-hc px-3 py-2">
        <i class="bi bi-plus-lg me-1"></i> Thêm danh mục
    </a>
</div>

<div class="hc-card p-3">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên danh mục</th>
                    <th>Mô tả</th>
                    <th>SềEsản phẩm</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $cat)
                <tr>
                    <td>#{{ $cat->id }}</td>
                    <td class="fw-semibold">{{ $cat->name }}</td>
                    <td class="text-muted">{{ Str::limit($cat->description, 50) }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $cat->products_count }} món</span></td>
                    <td>
                        @if($cat->status === 'active')
                            <span class="badge bg-success-subtle text-success">Hiển thềE/span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">Ẩn</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('admin.categories.edit', $cat) }}" class="btn btn-sm btn-outline-primary rounded-3">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa danh mục này?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger rounded-3"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Chưa có danh mục nào</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $categories->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
