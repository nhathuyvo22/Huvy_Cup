@extends('admin.layouts.app')
@section('title', 'Quản lý Topping - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Quản lý Topping</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Các loại topping thêm cho đềEuống</p>
    </div>
    <a href="{{ route('admin.toppings.create') }}" class="btn btn-hc px-3 py-2">
        <i class="bi bi-plus-lg me-1"></i> Thêm Topping
    </a>
</div>

<div class="hc-card p-3">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên Topping</th>
                    <th>Giá thêm</th>
                    <th>Mô tả</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($toppings as $topping)
                <tr>
                    <td>#{{ $topping->id }}</td>
                    <td class="fw-semibold">{{ $topping->name }}</td>
                    <td class="fw-semibold text-primary">{{ number_format($topping->price, 0, ',', '.') }}āE/td>
                    <td class="text-muted">{{ Str::limit($topping->description, 45) }}</td>
                    <td>
                        @if($topping->status === 'active')
                            <span class="badge bg-success-subtle text-success">Còn hàng</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">Hết hàng</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('admin.toppings.edit', $topping) }}" class="btn btn-sm btn-outline-primary rounded-3">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form action="{{ route('admin.toppings.destroy', $topping) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa topping này?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger rounded-3"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Chưa có topping nào</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $toppings->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
