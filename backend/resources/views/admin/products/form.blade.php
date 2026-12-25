@extends('admin.layouts.app')
@section('title', ($product->exists ? 'Sửa' : 'Thêm') . ' Đồ uống - Huvy Cup CMS')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">
            {{ $product->exists ? 'Cập nhật Đồ uống' : 'Thêm Đồ uống mới' }}
        </h4>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-3">
            Quay lại
        </a>
    </div>

    <div class="hc-card p-4" style="max-width: 900px;">
        <form action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
            method="POST" enctype="multipart/form-data">

            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif

            {{-- Tên đồ uống --}}
            <div class="mb-3">
                <label class="form-label fw-medium">
                    Tên đồ uống <span class="text-danger">*</span>
                </label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}"
                    required>
            </div>

            {{-- Danh mục và trạng thái --}}
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-medium">
                        Danh mục <span class="text-danger">*</span>
                    </label>
                    <select name="category_id" class="form-select" required>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}"
                                {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label fw-medium">Trạng thái</label>
                    <select name="status" class="form-select">
                        <option value="active"
                            {{ old('status', $product->status ?? 'active') === 'active' ? 'selected' : '' }}>
                            Đang bán
                        </option>
                        <option value="inactive" {{ old('status', $product->status) === 'inactive' ? 'selected' : '' }}>
                            Ngừng bán
                        </option>
                    </select>
                </div>
            </div>

            {{-- Hình ảnh --}}
            <div class="mb-4">
                <label class="form-label fw-medium">Hình ảnh</label>
                <input type="file" name="image" class="form-control" accept="image/*">

                @if ($product->image)
                    <div class="mt-2">
                        <small class="text-muted d-block mb-1">Ảnh hiện tại:</small>
                        <img src="{{ asset($product->image) }}" alt="Ảnh sản phẩm" class="rounded-3"
                            style="height: 100px; max-width: 160px; object-fit: cover;">
                    </div>
                @endif
            </div>

            {{-- Giá theo Size --}}
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label fw-medium mb-0">
                        Giá theo Size (VNĐ) <span class="text-danger">*</span>
                    </label>

                    <button type="button" id="add-size" class="btn btn-outline-primary btn-sm rounded-3">
                        <i class="bi bi-plus-circle me-1"></i> Thêm Size
                    </button>
                </div>

                <div id="size-container" class="d-flex flex-column gap-2">

                    @php
                        // Ưu tiên dữ liệu cũ nếu validation thất bại
                        $selectedSizes = old('sizes');

                        // Nếu không có dữ liệu cũ, lấy Size đã lưu của sản phẩm
                        if ($selectedSizes === null) {
                            $selectedSizes = [];

                            foreach ($sizePrices as $sizeId => $price) {
                                $selectedSizes[] = [
                                    'size_id' => $sizeId,
                                    'price' => $price,
                                ];
                            }
                        }

                        // Sản phẩm mới mặc định có một dòng trống
                        if (count($selectedSizes) === 0) {
                            $selectedSizes = [['size_id' => '', 'price' => '']];
                        }
                    @endphp

                    @foreach ($selectedSizes as $index => $selectedSize)
                        <div class="row g-2 align-items-center size-row">

                            <div class="col-md-5">
                                <select name="sizes[{{ $index }}][size_id]" class="form-select size-select"
                                    required>
                                    <option value="">-- Chọn Size --</option>

                                    @foreach ($sizes as $size)
                                        <option value="{{ $size->id }}"
                                            {{ ($selectedSize['size_id'] ?? '') == $size->id ? 'selected' : '' }}>
                                            {{ $size->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-5">
                                <input type="number" name="sizes[{{ $index }}][price]" class="form-control"
                                    min="1" step="1000" placeholder="Nhập giá (VNĐ)"
                                    value="{{ $selectedSize['price'] ?? '' }}" required>
                            </div>

                            <div class="col-md-2">
                                <button type="button" class="btn btn-outline-danger w-100 remove-size">
                                    <i class="bi bi-trash"></i> Xóa
                                </button>
                            </div>

                        </div>
                    @endforeach

                </div>

                <small class="text-muted d-block mt-2">
                    Mỗi Size chỉ được chọn một lần. Giá bán phải lớn hơn 0.
                </small>
            </div>

            {{-- Topping tương thích --}}
            <div class="mb-4">
                <label class="form-label fw-medium">Topping tương thích</label>
                @php
                    $checkedToppings = old('toppings', $selectedToppingIds ?? []);
                @endphp
                <div class="row g-2">
                    @forelse($toppings as $topping)
                        <div class="col-md-4 col-sm-6">
                            <label class="border rounded-3 p-2 d-flex align-items-center gap-2 w-100" style="cursor:pointer;">
                                <input type="checkbox"
                                       class="form-check-input mt-0"
                                       name="toppings[]"
                                       value="{{ $topping->id }}"
                                       {{ in_array($topping->id, $checkedToppings) ? 'checked' : '' }}>
                                <span class="small">
                                    <strong>{{ $topping->name }}</strong>
                                    <span class="d-block text-muted">
                                        {{ number_format($topping->price, 0, ',', '.') }}đ
                                        @if($topping->status !== 'active')
                                            <span class="badge bg-secondary-subtle text-secondary ms-1">Ngừng bán</span>
                                        @endif
                                    </span>
                                </span>
                            </label>
                        </div>
                    @empty
                        <div class="col-12 text-muted small">Chưa có topping nào trong hệ thống.</div>
                    @endforelse
                </div>
                @error('toppings')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                @error('toppings.*')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Mô tả --}}
            <div class="mb-4">
                <label class="form-label fw-medium">Mô tả</label>
                <textarea name="description" rows="3" class="form-control">{{ old('description', $product->description) }}</textarea>
            </div>

            <button type="submit" class="btn btn-hc px-4 py-2">
                <i class="bi bi-save me-1"></i> Lưu đồ uống
            </button>
        </form>
    </div>

    {{-- JavaScript xử lý Size động --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.getElementById('size-container');
            const addButton = document.getElementById('add-size');

            // Danh sách Size lấy từ Laravel
            const availableSizes = @json(
                $sizes->map(function ($size) {
                        return [
                            'id' => $size->id,
                            'name' => $size->name,
                        ];
                    })->values());

            // Tạo các option cho dropdown
            function createOptions() {
                let html = '<option value="">-- Chọn Size --</option>';

                availableSizes.forEach(function(size) {
                    html += `<option value="${size.id}">${size.name}</option>`;
                });

                return html;
            }

            // Kiểm tra Size đã được chọn ở dòng khác chưa
            function checkDuplicateSizes() {
                const selects = container.querySelectorAll('.size-select');
                const selectedValues = [];

                selects.forEach(function(select) {
                    select.classList.remove('is-invalid');

                    if (select.value !== '') {
                        if (selectedValues.includes(select.value)) {
                            select.classList.add('is-invalid');
                        } else {
                            selectedValues.push(select.value);
                        }
                    }
                });

                return selects.length > 0 &&
                    !container.querySelector('.size-select.is-invalid');
            }

            // Cập nhật trạng thái các nút xóa
            function updateRemoveButtons() {
                const rows = container.querySelectorAll('.size-row');

                rows.forEach(function(row) {
                    const removeButton = row.querySelector('.remove-size');

                    // Luôn giữ lại ít nhất một dòng
                    removeButton.disabled = rows.length === 1;
                });
            }

            // Đánh lại chỉ số name để Laravel nhận đúng mảng
            function reindexRows() {
                const rows = container.querySelectorAll('.size-row');

                rows.forEach(function(row, index) {
                    row.querySelector('.size-select').name =
                        `sizes[${index}][size_id]`;

                    row.querySelector('input[name*="[price]"]').name =
                        `sizes[${index}][price]`;
                });
            }

            // Thêm dòng Size mới
            addButton.addEventListener('click', function() {
                const row = document.createElement('div');

                row.className = 'row g-2 align-items-center size-row';

                row.innerHTML = `
            <div class="col-md-5">
                <select class="form-select size-select" required>
                    ${createOptions()}
                </select>
            </div>

            <div class="col-md-5">
                <input type="number"
                       class="form-control"
                       min="1"
                       step="1000"
                       placeholder="Nhập giá (VNĐ)"
                       required>
            </div>

            <div class="col-md-2">
                <button type="button"
                        class="btn btn-outline-danger w-100 remove-size">
                    <i class="bi bi-trash"></i> Xóa
                </button>
            </div>
        `;

                container.appendChild(row);

                reindexRows();
                updateRemoveButtons();
            });

            // Xóa dòng Size
            container.addEventListener('click', function(event) {
                const removeButton = event.target.closest('.remove-size');

                if (!removeButton) return;

                const rows = container.querySelectorAll('.size-row');

                if (rows.length > 1) {
                    removeButton.closest('.size-row').remove();

                    reindexRows();
                    updateRemoveButtons();
                    checkDuplicateSizes();
                }
            });

            // Kiểm tra trùng ngay khi thay đổi Size
            container.addEventListener('change', function(event) {
                if (event.target.classList.contains('size-select')) {
                    checkDuplicateSizes();
                }
            });

            // Ngăn gửi form nếu Size bị trùng
            container.closest('form').addEventListener('submit', function(event) {
                if (!checkDuplicateSizes()) {
                    event.preventDefault();
                    alert('Bạn không được chọn trùng Size!');
                }
            });

            // Khởi tạo khi trang vừa tải
            reindexRows();
            updateRemoveButtons();
            checkDuplicateSizes();
        });
    </script>
@endsection
