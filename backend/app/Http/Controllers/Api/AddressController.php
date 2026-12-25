<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAddressRequest;
use App\Http\Requests\Api\UpdateAddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = Address::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        return AddressResource::collection($addresses);
    }

    public function store(StoreAddressRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $address = DB::transaction(function () use ($user, $data): Address {
            $hasAny = Address::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->exists();

            $isDefault = ! $hasAny || (bool) ($data['is_default'] ?? false);

            if ($isDefault) {
                Address::query()
                    ->where('user_id', $user->id)
                    ->update(['is_default' => false]);
            }

            return Address::create([
                'user_id' => $user->id,
                'recipient_name' => $data['recipient_name'],
                'phone' => $data['phone'],
                'label' => $data['label'] ?? null,
                'address' => $data['address'],
                'is_default' => $isDefault,
            ]);
        });

        return response()->json([
            'message' => 'Đã thêm địa chỉ giao hàng.',
            'data' => new AddressResource($address),
        ], 201);
    }

    public function update(UpdateAddressRequest $request, int $id): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $address = DB::transaction(function () use ($user, $id, $data): ?Address {
            $target = Address::query()
                ->where('user_id', $user->id)
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if (! $target) {
                return null;
            }

            $wantsDefault = array_key_exists('is_default', $data) ? (bool) $data['is_default'] : (bool) $target->is_default;

            if ($wantsDefault) {
                Address::query()
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $target->id)
                    ->update(['is_default' => false]);
            }

            $target->update([
                'recipient_name' => $data['recipient_name'],
                'phone' => $data['phone'],
                'label' => $data['label'] ?? null,
                'address' => $data['address'],
                'is_default' => $wantsDefault,
            ]);

            // Ensure at least one default if user still has addresses
            if (! $wantsDefault && ! Address::query()->where('user_id', $user->id)->where('is_default', true)->exists()) {
                $target->update(['is_default' => true]);
            }

            return $target->fresh();
        });

        if (! $address) {
            return response()->json([
                'message' => 'Không tìm thấy địa chỉ.',
            ], 404);
        }

        return response()->json([
            'message' => 'Đã cập nhật địa chỉ.',
            'data' => new AddressResource($address),
        ], 200);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $deleted = DB::transaction(function () use ($user, $id): bool {
            $target = Address::query()
                ->where('user_id', $user->id)
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if (! $target) {
                return false;
            }

            $wasDefault = (bool) $target->is_default;
            $target->delete();

            if ($wasDefault) {
                $fallback = Address::query()
                    ->where('user_id', $user->id)
                    ->orderByDesc('id')
                    ->first();

                if ($fallback) {
                    $fallback->update(['is_default' => true]);
                }
            }

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'Không tìm thấy địa chỉ.',
            ], 404);
        }

        return response()->json([
            'message' => 'Đã xóa địa chỉ.',
        ], 200);
    }

    public function setDefault(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $address = DB::transaction(function () use ($user, $id): ?Address {
            $target = Address::query()
                ->where('user_id', $user->id)
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if (! $target) {
                return null;
            }

            Address::query()
                ->where('user_id', $user->id)
                ->update(['is_default' => false]);

            $target->update(['is_default' => true]);

            return $target->fresh();
        });

        if (! $address) {
            return response()->json([
                'message' => 'Không tìm thấy địa chỉ.',
            ], 404);
        }

        return response()->json([
            'message' => 'Đã đặt làm địa chỉ mặc định.',
            'data' => new AddressResource($address),
        ], 200);
    }
}
