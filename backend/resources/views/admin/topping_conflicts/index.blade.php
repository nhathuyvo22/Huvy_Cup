@extends('admin.layouts.app')
@section('title', 'Xung đột Topping - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Quy tắc Xung đột Topping</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Quản lý cặp topping cấm kết hợp (block) hoặc cảnh báo (warning)</p>
    </div>
    <div class="d-flex gap-2">
        <form method="GET" action="{{ route('admin.topping-conflicts.index') }}">
            <select name="type" class="form-select rounded-3" onchange="this.form.submit()">
                <option value="">Tất cả loại</option>
                <option value="block" {{ request('type') === 'block' ? 'selected' : '' }}>Block (Chặn)</option>
                <option value="warning" {{ request('type') === 'warning' ? 'selected' : '' }}>Warning (Cảnh báo)</option>
            </select>
        </form>
        <a href="{{ route('admin.topping-conflicts.create') }}" class="btn btn-hc px-3 py-2">
            <i class="bi bi-plus-lg me-1"></i> Thêm quy tắc
        </a>
    </div>
</div>

<div class="hc-card p-3">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cặp topping</th>
                    <th>Loại</th>
                    <th>Lý do</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($conflicts as $conflict)
                <tr>
                    <td>#{{ $conflict->id }}</td>
                    <td class="fw-semibold">
                        {{ $conflict->topping->name ?? "#{$conflict->topping_id}" }}
                        <i class="bi bi-arrow-left-right mx-1 text-muted"></i>
                        {{ $conflict->conflictingTopping->name ?? "#{$conflict->conflicting_topping_id}" }}
                    </td>
                    <td>
                        @if($conflict->type === 'block')
                            <span class="badge bg-danger-subtle text-danger">Block</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis">Warning</span>
                        @endif
                    </td>
                    <td>{{ $conflict->reason }}</td>
                    <td>
                        @if($conflict->is_active)
                            <span class="badge bg-success-subtle text-success">Đang bật</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">Đang tắt</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <form action="{{ route('admin.topping-conflicts.toggle', $conflict) }}" method="POST" class="d-inline">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-secondary rounded-3" title="{{ $conflict->is_active ? 'Tắt' : 'Bật' }}">
                                <i class="bi {{ $conflict->is_active ? 'bi-toggle-on text-success' : 'bi-toggle-off' }}"></i>
                            </button>
                        </form>
                        <a href="{{ route('admin.topping-conflicts.edit', $conflict) }}" class="btn btn-sm btn-outline-primary rounded-3">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Chưa có quy tắc xung đột nào</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $conflicts->withQueryString()->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
