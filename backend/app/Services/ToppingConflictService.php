<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Topping;
use App\Models\ToppingConflict;
use Illuminate\Support\Collection;

class ToppingConflictService
{
    /**
     * Lấy danh sách quy tắc xung đột (active) liên quan đến một tập topping_ids.
     * Hạn chế N+1 bằng cách truy vấn 1 lần với whereIn và eager load tên topping.
     */
    public function getRulesForToppings(array $toppingIds): Collection
    {
        $ids = $this->normalizeIds($toppingIds);

        if (empty($ids)) {
            return collect();
        }

        return ToppingConflict::query()
            ->active()
            ->with(['topping:id,name', 'conflictingTopping:id,name'])
            ->where(function ($query) use ($ids) {
                $query->whereIn('topping_id', $ids)
                    ->orWhereIn('conflicting_topping_id', $ids);
            })
            ->get();
    }

    /**
     * Lấy các cặp xung đột nằm hoàn toàn trong danh sách topping đã chọn.
     */
    public function getConflictsAmongSelected(array $toppingIds, ?string $type = null): Collection
    {
        $ids = $this->normalizeIds($toppingIds);

        if (count($ids) < 2) {
            return collect();
        }

        $query = ToppingConflict::query()
            ->active()
            ->with(['topping:id,name', 'conflictingTopping:id,name'])
            ->whereIn('topping_id', $ids)
            ->whereIn('conflicting_topping_id', $ids);

        if ($type !== null) {
            $query->ofType($type);
        }

        return $query->get();
    }

    /**
     * Lấy danh sách cặp Block trong các topping đã chọn.
     */
    public function getBlockConflicts(array $toppingIds): Collection
    {
        return $this->getConflictsAmongSelected($toppingIds, 'block');
    }

    /**
     * Lấy danh sách cặp Warning trong các topping đã chọn.
     */
    public function getWarningConflicts(array $toppingIds): Collection
    {
        return $this->getConflictsAmongSelected($toppingIds, 'warning');
    }

    /**
     * Kiểm tra toàn diện danh sách topping khách chọn cho một sản phẩm
     * (tái sử dụng cho cả Giỏ hàng và Đặt hàng).
     *
     * @return array{
     *   valid: bool,
     *   errors: array<int, string>,
     *   warnings: array<int, array<string, mixed>>,
     *   toppings: Collection
     * }
     */
    public function validateSelection(Product $product, array $toppingIds): array
    {
        $ids = $this->normalizeIds($toppingIds);

        if (empty($ids)) {
            return [
                'valid' => true,
                'errors' => [],
                'warnings' => [],
                'toppings' => collect(),
            ];
        }

        // 1. Lấy thông tin topping từ DB (1 query)
        $toppings = Topping::query()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $errors = [];

        // 2. Kiểm tra topping tồn tại & đang active (status === 'active')
        foreach ($ids as $id) {
            $topping = $toppings->get($id);
            if (! $topping) {
                $errors[] = "Topping ID {$id} không tồn tại.";
                continue;
            }
            if ($topping->status !== 'active') {
                $errors[] = "Topping \"{$topping->name}\" hiện đang tạm ngừng phục vụ.";
            }
        }

        // 3. Kiểm tra topping có thuộc product_toppings của sản phẩm không (1 query)
        $allowedIds = $product->toppings()
            ->whereIn('toppings.id', $ids)
            ->pluck('toppings.id')
            ->all();

        $incompatibleIds = array_diff($ids, $allowedIds);
        foreach ($incompatibleIds as $id) {
            $topping = $toppings->get($id);
            if ($topping) {
                $errors[] = "Topping \"{$topping->name}\" không tương thích với món \"{$product->name}\".";
            }
        }

        // 4. Kiểm tra các cặp Block (1 query)
        $blocks = $this->getBlockConflicts($ids);
        foreach ($blocks as $block) {
            $nameA = $block->topping?->name ?? "#{$block->topping_id}";
            $nameB = $block->conflictingTopping?->name ?? "#{$block->conflicting_topping_id}";
            $errors[] = "Không thể kết hợp \"{$nameA}\" và \"{$nameB}\": {$block->reason}";
        }

        // 5. Lấy danh sách Warning (không chặn đơn hàng) (1 query)
        $warnings = $this->getWarningConflicts($ids)->map(function (ToppingConflict $warning) {
            return [
                'topping_id' => $warning->topping_id,
                'conflicting_topping_id' => $warning->conflicting_topping_id,
                'topping_name' => $warning->topping?->name,
                'conflicting_topping_name' => $warning->conflictingTopping?->name,
                'reason' => $warning->reason,
            ];
        })->values()->all();

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'toppings' => $toppings->values(),
        ];
    }

    /**
     * Kiểm tra danh sách topping kèm số lượng từng phần trên mỗi ly.
     *
     * @param  array<int, array{topping_id: mixed, quantity: mixed}>  $toppingItems
     * @return array{
     *   valid: bool,
     *   errors: array<int, string>,
     *   warnings: array<int, array<string, mixed>>,
     *   toppings: Collection,
     *   normalized_items: array<int, array{topping_id: int, quantity: int}>
     * }
     */
    public function validateSelectionWithQuantities(Product $product, array $toppingItems): array
    {
        if (empty($toppingItems)) {
            return [
                'valid' => true,
                'errors' => [],
                'warnings' => [],
                'toppings' => collect(),
                'normalized_items' => [],
            ];
        }

        $maxTypes = (int) config('huvy_cup.topping.max_types', 5);
        $maxQtyPerTopping = (int) config('huvy_cup.topping.max_quantity_per_topping', 2);
        $maxTotalPortions = (int) config('huvy_cup.topping.max_total_portions', 6);

        $errors = [];
        $seenIds = [];
        $normalizedItems = [];
        $totalPortions = 0;

        foreach ($toppingItems as $item) {
            $toppingId = (int) ($item['topping_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);

            if ($toppingId <= 0) {
                $errors[] = 'Topping ID không hợp lệ.';
                continue;
            }

            if (isset($seenIds[$toppingId])) {
                $errors[] = "Topping ID {$toppingId} bị trùng lặp trong cùng một ly.";
                continue;
            }
            $seenIds[$toppingId] = true;

            if ($quantity < 1 || $quantity > $maxQtyPerTopping) {
                $errors[] = "Mỗi loại topping chỉ được chọn từ 1 đến {$maxQtyPerTopping} phần mỗi ly.";
                continue;
            }

            $totalPortions += $quantity;
            $normalizedItems[] = [
                'topping_id' => $toppingId,
                'quantity' => $quantity,
            ];
        }

        if (count($seenIds) > $maxTypes) {
            $errors[] = "Mỗi ly chỉ được chọn tối đa {$maxTypes} loại topping.";
        }

        if ($totalPortions > $maxTotalPortions) {
            $errors[] = "Mỗi ly chỉ được chọn tối đa {$maxTotalPortions} phần topping.";
        }

        $ids = array_keys($seenIds);
        $baseResult = $this->validateSelection($product, $ids);
        $allErrors = array_values(array_merge($errors, $baseResult['errors']));

        usort($normalizedItems, fn (array $a, array $b) => $a['topping_id'] <=> $b['topping_id']);

        return [
            'valid' => empty($allErrors),
            'errors' => $allErrors,
            'warnings' => $baseResult['warnings'],
            'toppings' => $baseResult['toppings'],
            'normalized_items' => $normalizedItems,
        ];
    }

    /**
     * Chuẩn hóa mảng ID: ép int, lọc > 0, loại trùng.
     *
     * @return array<int, int>
     */
    private function normalizeIds(array $toppingIds): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', $toppingIds),
            fn (int $id) => $id > 0
        )));
    }
}
