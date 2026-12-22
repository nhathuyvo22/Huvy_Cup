@extends('admin.layouts.app')
@section('title', 'Chi tiết Đơn hàng ' . $order->order_code)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Đơn hàng {{ $order->order_code }}</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}</p>
    </div>
    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary rounded-3">Quay lại</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="hc-card p-4 mb-3">
            <h6 class="fw-bold mb-3">Danh sách đềEuống</h6>
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Món</th>
                        <th>Size</th>
                        <th>Đường / Đá</th>
                        <th>SL</th>
                        <th class="text-end">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->orderItems as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->product_name }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $item->size_name }}</span></td>
                        <td class="text-muted">{{ $item->sugar_level }}% đường / {{ $item->ice_level }}% đá</td>
                        <td>x{{ $item->quantity }}</td>
                        <td class="text-end fw-semibold">{{ number_format($item->subtotal, 0, ',', '.') }}āE/td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="border-top pt-3 mt-3 text-end">
                <div class="text-muted">Tạm tính: {{ number_format($order->subtotal, 0, ',', '.') }}āE/div>
                <div class="text-muted">Phí giao hàng: {{ number_format($order->delivery_fee, 0, ',', '.') }}āE/div>
                <div class="fs-5 fw-bold text-danger mt-1">Tổng cộng: {{ number_format($order->total_amount, 0, ',', '.') }}āE/div>
            </div>
        </div>

        <div class="hc-card p-4">
            <h6 class="fw-bold mb-3">Lịch sử trạng thái đơn hàng</h6>
            @forelse($order->orderStatusHistories as $history)
                <div class="d-flex justify-content-between align-items-start border-bottom py-2">
                    <div>
                        <span class="badge bg-secondary-subtle text-secondary">{{ $history->old_status }}</span>
                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                        <span class="badge bg-primary-subtle text-primary">{{ $history->new_status }}</span>
                        @if($history->note)
                            <div class="text-muted small mt-1">Ghi chú: {{ $history->note }}</div>
                        @endif
                    </div>
                    <div class="text-end text-muted small">
                        <div>{{ $history->user->name ?? 'HềEthống' }}</div>
                        <div>{{ \Carbon\Carbon::parse($history->created_at)->format('d/m/Y H:i') }}</div>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0 small">Chưa có lịch sử thay đổi trạng thái.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-4">
        <div class="hc-card p-4 mb-3">
            <h6 class="fw-bold mb-3">Thông tin giao hàng</h6>
            <p class="mb-1"><strong>Người nhận:</strong> {{ $order->receiver_name }}</p>
            <p class="mb-1"><strong>SĐT:</strong> {{ $order->receiver_phone }}</p>
            <p class="mb-1"><strong>Hình thức:</strong> {{ $order->delivery_method }}</p>
            @if($order->delivery_method === 'delivery')
                <p class="mb-1"><strong>Nhân viên giao:</strong> {{ $order->deliveryStaff->name ?? 'Chưa phân công' }}</p>
            @endif
            <p class="mb-1"><strong>Địa chềE</strong> {{ $order->delivery_address }}</p>
            <p class="mb-0"><strong>Ghi chú:</strong> {{ $order->note ?? 'Không có' }}</p>
        </div>

        <div class="hc-card p-4">
            <h6 class="fw-bold mb-3">Cập nhật trạng thái</h6>
            <form action="{{ route('admin.orders.updateStatus', $order) }}" method="POST">
                @csrf @method('PATCH')
                <div class="mb-3">
                    <label class="form-label fw-medium">Trạng thái đơn</label>
                    <select name="order_status" id="orderStatusSelect" class="form-select">
                        <option value="{{ $order->order_status }}" selected>{{ $order->order_status }} (Hiện tại)</option>
                        @foreach($allowedNextStatuses as $nextStatus)
                            <option value="{{ $nextStatus }}">{{ $nextStatus }}</option>
                        @endforeach
                    </select>
                </div>
                @if(in_array('assigned', $allowedNextStatuses))
                <div class="mb-3" id="deliveryStaffWrapper" style="display: none;">
                    <label class="form-label fw-medium">Phân công nhân viên giao hàng <span class="text-danger">*</span></label>
                    <select name="delivery_staff_id" id="deliveryStaffSelect" class="form-select">
                        <option value="">-- Chọn nhân viên giao hàng --</option>
                        @foreach($deliveryStaffs as $staff)
                            <option value="{{ $staff->id }}" {{ old('delivery_staff_id', $order->delivery_staff_id) == $staff->id ? 'selected' : '' }}>
                                {{ $staff->name }} ({{ $staff->phone ?? $staff->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="mb-3">
                    <label class="form-label fw-medium">Ghi chú thay đổi</label>
                    <input type="text" name="note" class="form-control" placeholder="VD: Đã xác nhận với khách...">
                </div>
                @if((auth()->user()->role->name ?? '') === 'admin')
                <div class="mb-3">
                    <label class="form-label fw-medium">Trạng thái thanh toán</label>
                    <select name="payment_status" class="form-select">
                        <option value="unpaid" {{ $order->payment_status === 'unpaid' ? 'selected' : '' }}>Chưa thanh toán</option>
                        <option value="paid" {{ $order->payment_status === 'paid' ? 'selected' : '' }}>Đã thanh toán</option>
                        <option value="refunded" {{ $order->payment_status === 'refunded' ? 'selected' : '' }}>Hoàn tiền</option>
                    </select>
                </div>
                @endif
                <button type="submit" class="btn btn-hc w-100">Cập nhật</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const statusSelect = document.getElementById('orderStatusSelect');
    const staffWrapper = document.getElementById('deliveryStaffWrapper');
    const staffSelect = document.getElementById('deliveryStaffSelect');

    function toggleDeliveryStaff() {
        if (!statusSelect || !staffWrapper) return;
        const isAssigned = statusSelect.value === 'assigned';
        staffWrapper.style.display = isAssigned ? 'block' : 'none';
        if (staffSelect) {
            staffSelect.required = isAssigned;
        }
    }

    if (statusSelect) {
        statusSelect.addEventListener('change', toggleDeliveryStaff);
        toggleDeliveryStaff();
    }
</script>
@endpush
