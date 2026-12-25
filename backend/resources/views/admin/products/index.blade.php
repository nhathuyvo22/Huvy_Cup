@extends('admin.layouts.app')
@section('title', 'Quản lý Đồ uống - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Quản lý Đồ uống</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Danh sách thực đơn thức uống Huvy Cup</p>
    </div>
    <a href="{{ route('admin.products.create') }}" class="btn btn-hc px-3 py-2">
        <i class="bi bi-plus-lg me-1"></i> Thêm đồ uống
    </a>
</div>

<div class="hc-card p-3">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Hình ảnh</th>
                    <th>Tên đồ uống</th>
                    <th>Danh mục</th>
                    <th>Giá theo Size</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                <tr>
                    <td>#{{ $product->id }}</td>
                    <td>
                        @if($product->image)
                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" class="rounded-3 object-fit-cover" style="width:44px;height:44px;">
                        @else
                            <div class="rounded-3 d-flex align-items-center justify-content-center bg-light text-muted" style="width:44px;height:44px;">
                                <i class="bi bi-cup-straw"></i>
                            </div>
                        @endif
                    </td>
                    <td class="fw-semibold">{{ $product->name }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $product->category->name ?? 'N/A' }}</span></td>
                    <td>
                        @forelse($product->productSizes as $ps)
                            <span class="badge bg-warning-subtle text-dark me-1">
                                {{ $ps->size->name ?? '' }}: {{ number_format($ps->price, 0, ',', '.') }}āE                            </span>
                        @empty
                            <span class="text-muted small">Chưa cài giá</span>
                        @endforelse
                    </td>
                    <td>
                        @if($product->status === 'active')
                            <span class="badge bg-success-subtle text-success">Đang bán</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">Ngừng bán</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary rounded-3">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa đồ uống này?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger rounded-3"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có đồ uống nào</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
