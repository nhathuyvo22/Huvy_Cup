<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\User;
use App\Support\ImageUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(
        private readonly PricingService $pricingService,
        private readonly ToppingConflictService $toppingConflictService
    ) {}

    /**
     * Xây dựng dữ liệu giỏ hàng kèm giá live, warnings và cờ khả dụng.
     *
     * @return array<string, mixed>
     */
    public function getCartPayload(User $user): array
    {
        $cart = Cart::query()
            ->where('user_id', $user->id)
            ->with([
                'cartItems' => fn ($q) => $q->orderBy('id'),
                'cartItems.product.category',
                'cartItems.product.sizes',
                'cartItems.product.toppings',
                'cartItems.size',
                'cartItems.cartItemToppings.topping',
            ])
            ->first();

        if (! $cart || $cart->cartItems->isEmpty()) {
            return [
                'id' => $cart?->id,
                'items' => [],
                'subtotal' => 0,
                'total_items' => 0,
                'has_unavailable_items' => false,
                'warnings' => [],
            ];
        }

        $itemsPayload = [];
        $subtotal = 0;
        $totalItems = 0;
        $hasUnavailable = false;
        $allWarnings = [];

        foreach ($cart->cartItems as $item) {
            $evaluated = $this->evaluateCartItem($item);
            $itemsPayload[] = $evaluated;

            if ($evaluated['is_available']) {
                $subtotal += $evaluated['item_subtotal'];
            } else {
                $hasUnavailable = true;
            }

            $totalItems += (int) $item->quantity;

            foreach ($evaluated['warnings'] as $warning) {
                $allWarnings[] = $warning;
            }
        }

        return [
            'id' => $cart->id,
            'items' => $itemsPayload,
            'subtotal' => $subtotal,
            'total_items' => $totalItems,
            'has_unavailable_items' => $hasUnavailable,
            'warnings' => $allWarnings,
        ];
    }

    /**
     * Thêm món vào giỏ hàng; tự động gộp nếu cấu hình giống hệt 100%.
     *
     * @param  array<string, mixed>  $data
     * @return array{cart: array<string, mixed>, warnings: array<int, array<string, mixed>>}
     */
    public function addItem(User $user, array $data): array
    {
        [$product, $productSize, $toppingCheck, $normalizedToppings] = $this->validateConfiguration($data);

        $note = $this->normalizeNote($data['note'] ?? null);
        $iceLevel = (string) ((int) $data['ice_level']);
        $sugarLevel = (int) $data['sugar_level'];
        $quantity = (int) $data['quantity'];
        $maxQty = (int) config('huvy_cup.cart.max_item_quantity', 20);

        $signature = $this->buildSignature(
            $product->id,
            $productSize->size_id,
            $sugarLevel,
            $iceLevel,
            $note,
            $normalizedToppings
        );

        DB::transaction(function () use ($user, $product, $productSize, $quantity, $sugarLevel, $iceLevel, $note, $normalizedToppings, $signature, $maxQty) {
            $cart = $this->lockOrCreateCart($user);
            $cart->load(['cartItems' => fn ($q) => $q->lockForUpdate(), 'cartItems.cartItemToppings']);

            $existing = $this->findMatchingItem($cart, $signature);

            if ($existing) {
                $newQty = $existing->quantity + $quantity;
                if ($newQty > $maxQty) {
                    throw ValidationException::withMessages([
                        'quantity' => ["Tổng số lượng cho cấu hình món này không được vượt quá {$maxQty} ly."],
                    ]);
                }

                $existing->update(['quantity' => $newQty]);
                return;
            }

            $cartItem = CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'size_id' => $productSize->size_id,
                'quantity' => $quantity,
                'sugar_level' => $sugarLevel,
                'ice_level' => $iceLevel,
                'note' => $note,
            ]);

            foreach ($normalizedToppings as $topping) {
                $cartItem->cartItemToppings()->create([
                    'topping_id' => $topping['topping_id'],
                    'quantity' => $topping['quantity'],
                ]);
            }
        });

        return [
            'cart' => $this->getCartPayload($user),
            'warnings' => $toppingCheck['warnings'],
        ];
    }

    /**
     * Cập nhật toàn bộ cấu hình một dòng giỏ hàng; tự gộp nếu trùng dòng khác.
     *
     * @param  array<string, mixed>  $data
     * @return array{cart: array<string, mixed>, warnings: array<int, array<string, mixed>>}|null
     */
    public function updateItem(User $user, int $itemId, array $data): ?array
    {
        $cart = Cart::query()->where('user_id', $user->id)->first();
        if (! $cart) {
            return null;
        }

        $target = CartItem::query()
            ->where('cart_id', $cart->id)
            ->whereKey($itemId)
            ->first();

        if (! $target) {
            return null;
        }

        [$product, $productSize, $toppingCheck, $normalizedToppings] = $this->validateConfiguration($data);

        $note = $this->normalizeNote($data['note'] ?? null);
        $iceLevel = (string) ((int) $data['ice_level']);
        $sugarLevel = (int) $data['sugar_level'];
        $quantity = (int) $data['quantity'];
        $maxQty = (int) config('huvy_cup.cart.max_item_quantity', 20);

        $signature = $this->buildSignature(
            $product->id,
            $productSize->size_id,
            $sugarLevel,
            $iceLevel,
            $note,
            $normalizedToppings
        );

        $updated = DB::transaction(function () use ($user, $itemId, $product, $productSize, $quantity, $sugarLevel, $iceLevel, $note, $normalizedToppings, $signature, $maxQty): bool {
            $cart = Cart::query()->where('user_id', $user->id)->lockForUpdate()->first();
            if (! $cart) {
                return false;
            }

            $target = CartItem::query()
                ->where('cart_id', $cart->id)
                ->whereKey($itemId)
                ->lockForUpdate()
                ->first();

            if (! $target) {
                return false;
            }

            $cart->load(['cartItems' => fn ($q) => $q->lockForUpdate(), 'cartItems.cartItemToppings']);
            $duplicate = $this->findMatchingItem($cart, $signature, $target->id);

            if ($duplicate) {
                $newQty = $duplicate->quantity + $quantity;
                if ($newQty > $maxQty) {
                    throw ValidationException::withMessages([
                        'quantity' => ["Tổng số lượng sau khi gộp vượt quá {$maxQty} ly."],
                    ]);
                }

                $duplicate->update(['quantity' => $newQty]);
                $target->delete();

                return true;
            }

            $target->update([
                'product_id' => $product->id,
                'size_id' => $productSize->size_id,
                'quantity' => $quantity,
                'sugar_level' => $sugarLevel,
                'ice_level' => $iceLevel,
                'note' => $note,
            ]);

            $target->cartItemToppings()->delete();
            foreach ($normalizedToppings as $topping) {
                $target->cartItemToppings()->create([
                    'topping_id' => $topping['topping_id'],
                    'quantity' => $topping['quantity'],
                ]);
            }

            return true;
        });

        if (! $updated) {
            return null;
        }

        return [
            'cart' => $this->getCartPayload($user),
            'warnings' => $toppingCheck['warnings'],
        ];
    }

    public function removeItem(User $user, int $itemId): bool
    {
        return DB::transaction(function () use ($user, $itemId): bool {
            $cart = Cart::query()->where('user_id', $user->id)->lockForUpdate()->first();
            if (! $cart) {
                return false;
            }

            return CartItem::query()
                ->where('cart_id', $cart->id)
                ->whereKey($itemId)
                ->delete() > 0;
        });
    }

    public function clearCart(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $cart = Cart::query()->where('user_id', $user->id)->lockForUpdate()->first();
            if (! $cart) {
                return;
            }

            $cart->cartItems()->delete();
        });
    }

    private function lockOrCreateCart(User $user): Cart
    {
        $cart = Cart::query()->where('user_id', $user->id)->lockForUpdate()->first();
        if ($cart) {
            return $cart;
        }

        try {
            Cart::create(['user_id' => $user->id]);
        } catch (UniqueConstraintViolationException) {
            // Concurrent request created the cart first; lock and reuse it below.
        }

        return Cart::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
    }

    /**
     * Đánh giá trạng thái khả dụng, giá live và warnings của một CartItem.
     *
     * @return array<string, mixed>
     */
    public function evaluateCartItem(CartItem $item): array
    {
        $issues = [];
        $product = $item->product;
        $size = $item->size;

        if (! $product || $product->status !== 'active') {
            $issues[] = 'Sản phẩm hiện đã ngừng phục vụ.';
        } elseif (! $product->category || $product->category->status !== 'active') {
            $issues[] = 'Danh mục của sản phẩm hiện đang tạm ngừng.';
        }

        $productSize = null;
        if ($product && $size) {
            $productSize = $product->sizes
                ->first(fn ($s) => (int) $s->id === (int) $item->size_id && $s->pivot?->status === 'active');
        }

        $basePrice = 0;
        if (! $productSize) {
            $issues[] = 'Kích thước đã chọn hiện không khả dụng.';
        } else {
            $basePrice = (int) $productSize->pivot->price;
        }

        $toppingItemsInput = $item->cartItemToppings->map(fn ($ct) => [
            'topping_id' => $ct->topping_id,
            'quantity' => $ct->quantity,
        ])->all();

        $warnings = [];
        if ($product) {
            $toppingCheck = $this->toppingConflictService->validateSelectionWithQuantities($product, $toppingItemsInput);
            if (! $toppingCheck['valid']) {
                $issues = array_merge($issues, $toppingCheck['errors']);
            }
            $warnings = $toppingCheck['warnings'];
        }

        $toppingPayload = [];
        $pricingToppings = [];
        foreach ($item->cartItemToppings as $ct) {
            $topping = $ct->topping;
            $price = $topping ? (int) $topping->price : 0;
            $qty = (int) $ct->quantity;

            $toppingPayload[] = [
                'topping_id' => $ct->topping_id,
                'name' => $topping?->name,
                'price' => $price,
                'quantity' => $qty,
                'is_active' => $topping?->status === 'active',
                'subtotal_per_cup' => $price * $qty,
            ];

            $pricingToppings[] = [
                'price' => $price,
                'quantity' => $qty,
            ];
        }

        $prices = $this->pricingService->calculateItemPrices($basePrice, $pricingToppings, (int) $item->quantity);

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'product_name' => $product?->name,
            'product_image' => ImageUrl::resolve($product?->image),
            'size_id' => $item->size_id,
            'size_name' => $size?->name,
            'quantity' => (int) $item->quantity,
            'sugar_level' => (int) $item->sugar_level,
            'ice_level' => $item->ice_level === 'normal' ? 100 : (int) $item->ice_level,
            'note' => $item->note,
            'toppings' => $toppingPayload,
            'base_price' => $prices['base_price'],
            'topping_total_per_cup' => $prices['topping_total_per_cup'],
            'cup_price' => $prices['cup_price'],
            'item_subtotal' => $prices['item_subtotal'],
            'is_available' => empty($issues),
            'issues' => array_values(array_unique($issues)),
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: Product, 1: ProductSize, 2: array<string, mixed>, 3: array<int, array{topping_id: int, quantity: int}>}
     */
    private function validateConfiguration(array $data): array
    {
        $product = Product::query()
            ->with('category')
            ->find((int) $data['product_id']);

        if (! $product || $product->status !== 'active') {
            throw ValidationException::withMessages([
                'product_id' => ['Sản phẩm không tồn tại hoặc đã ngừng phục vụ.'],
            ]);
        }

        if (! $product->category || $product->category->status !== 'active') {
            throw ValidationException::withMessages([
                'product_id' => ['Danh mục của sản phẩm hiện đang tạm ngừng.'],
            ]);
        }

        $productSize = ProductSize::query()
            ->where('product_id', $product->id)
            ->where('size_id', (int) $data['size_id'])
            ->where('status', 'active')
            ->first();

        if (! $productSize) {
            throw ValidationException::withMessages([
                'size_id' => ['Kích thước không hợp lệ hoặc không thuộc sản phẩm này.'],
            ]);
        }

        $toppingCheck = $this->toppingConflictService->validateSelectionWithQuantities(
            $product,
            $data['toppings'] ?? []
        );

        if (! $toppingCheck['valid']) {
            throw ValidationException::withMessages([
                'toppings' => $toppingCheck['errors'],
            ]);
        }

        return [$product, $productSize, $toppingCheck, $toppingCheck['normalized_items']];
    }

    private function findMatchingItem(Cart $cart, string $signature, ?int $excludeItemId = null): ?CartItem
    {
        foreach ($cart->cartItems as $item) {
            if ($excludeItemId !== null && (int) $item->id === $excludeItemId) {
                continue;
            }

            $itemToppings = $item->cartItemToppings->map(fn ($ct) => [
                'topping_id' => (int) $ct->topping_id,
                'quantity' => (int) $ct->quantity,
            ])->all();

            usort($itemToppings, fn (array $a, array $b) => $a['topping_id'] <=> $b['topping_id']);

            $itemSig = $this->buildSignature(
                (int) $item->product_id,
                (int) $item->size_id,
                (int) $item->sugar_level,
                (string) ($item->ice_level === 'normal' ? 100 : (int) $item->ice_level),
                $this->normalizeNote($item->note),
                $itemToppings
            );

            if ($itemSig === $signature) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{topping_id: int, quantity: int}>  $sortedToppings
     */
    private function buildSignature(
        int $productId,
        int $sizeId,
        int $sugarLevel,
        string $iceLevel,
        ?string $note,
        array $sortedToppings
    ): string {
        return json_encode([
            'p' => $productId,
            's' => $sizeId,
            'sg' => $sugarLevel,
            'ic' => $iceLevel,
            'n' => $note ?? '',
            't' => $sortedToppings,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function normalizeNote(?string $note): ?string
    {
        if ($note === null) {
            return null;
        }

        $trimmed = trim($note);

        return $trimmed === '' ? null : $trimmed;
    }
}
