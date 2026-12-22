@extends('admin.layouts.app')
@section('title', 'Quản lý Đơn hàng - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Quản lý Đơn hàng</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Theo dõi và xử lý đơn đặt đềEuống</p>
    </div>
    <form method="GET" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Tất cả trạng thái</option>
            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>ChềExác nhận</option>
            <option value="preparing" {{ request('status') === 'preparing' ? 'selected' : '' }}>Đang pha chế</option>
            <option value="delivering" {{ request('status') === 'delivering' ? 'selected' : '' }}>Đang giao</option>
            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Hoàn thành</option>
            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Đã hủy</option>
        </select>
    </form>
</div>

<div class="hc-card p-3">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái đơn</th>
                    <th>Ngày đặt</th>
                    <th class="text-end">Chi tiết</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $statusColors = [
                        'pending' => 'warning',
                        'preparing' => 'info',
                        'delivering' => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                    ];
                    $statusLabels = [
                        'pending' => 'ChềExác nhận',
                        'preparing' => 'Đang pha chế',
                        'delivering' => 'Đang giao',
                        'completed' => 'Hoàn thành',
                        'cancelled' => 'Đã hủy',
                    ];
                @endphp
                @forelse($orders as $order)
                <tr>
                    <td class="fw-bold">{{ $order->order_code }}</td>
                    <td>
                        <div class="fw-medium">{{ $order->receiver_name }}</div>
                        <small class="text-muted">{{ $order->receiver_phone }}</small>
                    </td>
                    <td class="fw-semibold">{{ number_format($order->total_amount, 0, ',', '.') }}āE/td>
                    <td>
                        <span class="badge bg-{{ $order->payment_status === 'paid' ? 'success' : 'secondary' }}-subtle text-{{ $order->payment_status === 'paid' ? 'success' : 'secondary' }}">
                            {{ strtoupper($order->payment_method) }} - {{ $order->payment_status === 'paid' ? 'Đã TT' : 'Chưa TT' }}
                        </span>
                    </td>
                    <td>
                        @php $color = $statusColors[$order->order_status] ?? 'secondary'; @endphp
                        <span class="badge bg-{{ $color }}-subtle text-{{ $color }}">
                            {{ $statusLabels[$order->order_status] ?? $order->order_status }}
                        </span>
                    </td>
                    <td class="text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-hc">
                            <i class="bi bi-eye"></i> Xem
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có đơn hàng nào</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
