@extends('admin.layouts.app')

@section('title', 'Dashboard - Huvy Cup CMS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Dashboard</h4>
        <p class="text-muted mb-0" style="font-size:14px;">Tổng quan hoạt động kinh doanh Huvy Cup</p>
    </div>
    <span class="badge bg-white text-dark border px-3 py-2 rounded-3 fw-normal">
        <i class="bi bi-calendar3 me-2 text-muted"></i>Hôm nay: {{ now()->format('d/m/Y') }}
    </span>
</div>

<!-- 4 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="hc-card p-3">
            <div class="d-flex align-items-center gap-3 mb-2">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:40px;height:40px;background:#FFF7ED;color:#F97316;">
                    <i class="bi bi-currency-dollar fs-5"></i>
                </div>
                <span class="text-muted fw-medium" style="font-size:14px;">Doanh thu thực nhận</span>
            </div>
            <h4 class="fw-bold mb-1">{{ number_format($totalRevenue, 0, ',', '.') }}đ</h4>
            <small class="text-muted">Giá trị chưa hủy: {{ number_format($activeOrdersValue, 0, ',', '.') }}đ</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="hc-card p-3">
            <div class="d-flex align-items-center gap-3 mb-2">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:40px;height:40px;background:#EFF6FF;color:#3B82F6;">
                    <i class="bi bi-receipt fs-5"></i>
                </div>
                <span class="text-muted fw-medium" style="font-size:14px;">Tổng đơn hàng</span>
            </div>
            <h4 class="fw-bold mb-1">{{ $totalOrders }}</h4>
            <small class="text-success"><i class="bi bi-check-circle"></i> {{ $completedOrders }} đơn hoàn tất</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="hc-card p-3">
            <div class="d-flex align-items-center gap-3 mb-2">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:40px;height:40px;background:#F0FDF4;color:#22C55E;">
                    <i class="bi bi-cup-straw fs-5"></i>
                </div>
                <span class="text-muted fw-medium" style="font-size:14px;">Trung bình / đơn</span>
            </div>
            <h4 class="fw-bold mb-1">{{ number_format($averageOrder, 0, ',', '.') }}đ</h4>
            <small class="text-muted">{{ $paidOrdersCount }} đơn đã thanh toán</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="hc-card p-3">
            <div class="d-flex align-items-center gap-3 mb-2">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:40px;height:40px;background:#FAF5FF;color:#A855F7;">
                    <i class="bi bi-people fs-5"></i>
                </div>
                <span class="text-muted fw-medium" style="font-size:14px;">Khách hàng</span>
            </div>
            <h4 class="fw-bold mb-1">{{ $totalCustomers }}</h4>
            <small class="text-muted">{{ $totalProducts }} món trong menu</small>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="hc-card p-4 h-100">
            <h6 class="fw-bold mb-3">Biểu đồ doanh thu (Sales Overview)</h6>
            <canvas id="salesChart" height="110"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="hc-card p-4 h-100">
            <h6 class="fw-bold mb-3">Phương thức thanh toán</h6>
            <canvas id="paymentChart" height="200"></canvas>
        </div>
    </div>
</div>

<!-- Popular Menu & Recent Orders -->
<div class="hc-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Thực đơn bán chạy (Popular Menu)</h6>
        <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary rounded-3">Xem tất cả</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tên đồ uống</th>
                    <th>Số lượng đã bán</th>
                    <th>Tổng doanh thu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($popularProducts as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="fw-semibold">{{ $item->product_name }}</td>
                    <td>{{ $item->sold_qty }} ly</td>
                    <td class="fw-semibold text-success">{{ number_format($item->total_income, 0, ',', '.') }}đ</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">Chưa có dữ liệu bán hàng</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const salesCtx = document.getElementById('salesChart');
    new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'],
            datasets: [{
                label: 'Doanh thu (VNĐ)',
                data: [1200000, 1850000, 1450000, 2100000, 2600000, 3200000, {{ $totalRevenue }}],
                borderColor: '#F97316',
                backgroundColor: 'rgba(249, 115, 22, 0.12)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#F97316',
                pointRadius: 4
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#F1F5F9' } },
                x: { grid: { display: false } }
            }
        }
    });

    const paymentCtx = document.getElementById('paymentChart');
    const paymentLabels = {!! json_encode(array_keys($paymentStats)) !!};
    const paymentData = {!! json_encode(array_values($paymentStats)) !!};
    new Chart(paymentCtx, {
        type: 'doughnut',
        data: {
            labels: paymentLabels.length ? paymentLabels : ['cash'],
            datasets: [{
                data: paymentData.length ? paymentData : [1],
                backgroundColor: ['#F97316', '#A855F7', '#3B82F6', '#22C55E'],
                borderWidth: 0
            }]
        },
        options: {
            cutout: '70%',
            plugins: { legend: { position: 'bottom' } }
        }
    });
</script>
@endpush
