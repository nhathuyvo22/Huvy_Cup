@extends('cms.layouts.app')
@section('title', 'Chi tiết Đơn hàng ' . $order->order_code)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Đơn hàng {{ $order->order_code }}</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}</p>
    </div>
    <a href="{{ route('cms.orders.index') }}" class="btn btn-outline-secondary rounded-3">Quay lại</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="hc-card p-4 mb-3">
            <h6 class="fw-bold mb-3">Danh sách đồ uống</h6>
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
                        <td class="text-end fw-semibold">{{ number_format($item->subtotal, 0, ',', '.') }}đ</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="border-top pt-3 mt-3 text-end">
                <div class="text-muted">Tạm tính: {{ number_format($order->subtotal, 0, ',', '.') }}đ</div>
                <div class="text-muted">Phí giao hàng: {{ number_format($order->delivery_fee, 0, ',', '.') }}đ</div>
                <div class="fs-5 fw-bold text-danger mt-1">Tổng cộng: {{ number_format($order->total_amount, 0, ',', '.') }}đ</div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="hc-card p-4 mb-3">
            <h6 class="fw-bold mb-3">Thông tin giao hàng</h6>
            <p class="mb-1"><strong>Người nhận:</strong> {{ $order->receiver_name }}</p>
            <p class="mb-1"><strong>SĐT:</strong> {{ $order->receiver_phone }}</p>
            <p class="mb-1"><strong>Hình thức:</strong> {{ $order->delivery_method }}</p>
            <p class="mb-1"><strong>Địa chỉ:</strong> {{ $order->delivery_address }}</p>
            <p class="mb-0"><strong>Ghi chú:</strong> {{ $order->note ?? 'Không có' }}</p>
        </div>

        <div class="hc-card p-4">
            <h6 class="fw-bold mb-3">Cập nhật trạng thái</h6>
            <form action="{{ route('cms.orders.updateStatus', $order) }}" method="POST">
                @csrf @method('PATCH')
                <div class="mb-3">
                    <label class="form-label fw-medium">Trạng thái đơn</label>
                    <select name="order_status" class="form-select">
                        <option value="pending" {{ $order->order_status === 'pending' ? 'selected' : '' }}>Chờ xác nhận</option>
                        <option value="preparing" {{ $order->order_status === 'preparing' ? 'selected' : '' }}>Đang pha chế</option>
                        <option value="delivering" {{ $order->order_status === 'delivering' ? 'selected' : '' }}>Đang giao</option>
                        <option value="completed" {{ $order->order_status === 'completed' ? 'selected' : '' }}>Hoàn thành</option>
                        <option value="cancelled" {{ $order->order_status === 'cancelled' ? 'selected' : '' }}>Đã hủy</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Trạng thái thanh toán</label>
                    <select name="payment_status" class="form-select">
                        <option value="unpaid" {{ $order->payment_status === 'unpaid' ? 'selected' : '' }}>Chưa thanh toán</option>
                        <option value="paid" {{ $order->payment_status === 'paid' ? 'selected' : '' }}>Đã thanh toán</option>
                        <option value="refunded" {{ $order->payment_status === 'refunded' ? 'selected' : '' }}>Hoàn tiền</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-hc w-100">Cập nhật</button>
            </form>
        </div>
    </div>
</div>
@endsection
