<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Topping;
use App\Models\ToppingConflict;
use Illuminate\Http\Request;

class ToppingConflictController extends Controller
{
    public function index(Request $request)
    {
        $query = ToppingConflict::query()
            ->with(['topping', 'conflictingTopping'])
            ->latest();

        if ($request->filled('type') && in_array($request->query('type'), ['block', 'warning'], true)) {
            $query->where('type', $request->query('type'));
        }

        $conflicts = $query->paginate(10);

        return view('admin.topping_conflicts.index', compact('conflicts'));
    }

    public function create()
    {
        $toppings = Topping::query()->orderBy('name')->get();

        return view('admin.topping_conflicts.form', [
            'conflict' => new ToppingConflict(['is_active' => true, 'type' => 'warning']),
            'toppings' => $toppings,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'topping_id' => ['required', 'integer', 'exists:toppings,id'],
            'conflicting_topping_id' => ['required', 'integer', 'exists:toppings,id', 'different:topping_id'],
            'type' => ['required', 'in:block,warning'],
            'reason' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'conflicting_topping_id.different' => 'Không được tạo quy tắc xung đột với chính cùng một topping.',
            'reason.required' => 'Vui lòng nhập lý do xung đột.',
        ]);

        $minId = min((int) $data['topping_id'], (int) $data['conflicting_topping_id']);
        $maxId = max((int) $data['topping_id'], (int) $data['conflicting_topping_id']);

        $exists = ToppingConflict::query()
            ->between($minId, $maxId)
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->with('error', 'Quy tắc xung đột cho cặp topping này đã tồn tại.');
        }

        ToppingConflict::create([
            'topping_id' => $minId,
            'conflicting_topping_id' => $maxId,
            'type' => $data['type'],
            'reason' => trim($data['reason']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.topping-conflicts.index')
            ->with('success', 'Thêm quy tắc xung đột topping thành công!');
    }

    public function edit(ToppingConflict $toppingConflict)
    {
        $toppings = Topping::query()->orderBy('name')->get();

        return view('admin.topping_conflicts.form', [
            'conflict' => $toppingConflict,
            'toppings' => $toppings,
        ]);
    }

    public function update(Request $request, ToppingConflict $toppingConflict)
    {
        $data = $request->validate([
            'topping_id' => ['required', 'integer', 'exists:toppings,id'],
            'conflicting_topping_id' => ['required', 'integer', 'exists:toppings,id', 'different:topping_id'],
            'type' => ['required', 'in:block,warning'],
            'reason' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'conflicting_topping_id.different' => 'Không được tạo quy tắc xung đột với chính cùng một topping.',
            'reason.required' => 'Vui lòng nhập lý do xung đột.',
        ]);

        $minId = min((int) $data['topping_id'], (int) $data['conflicting_topping_id']);
        $maxId = max((int) $data['topping_id'], (int) $data['conflicting_topping_id']);

        $exists = ToppingConflict::query()
            ->between($minId, $maxId)
            ->where('id', '!=', $toppingConflict->id)
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->with('error', 'Quy tắc xung đột cho cặp topping này đã tồn tại.');
        }

        $toppingConflict->update([
            'topping_id' => $minId,
            'conflicting_topping_id' => $maxId,
            'type' => $data['type'],
            'reason' => trim($data['reason']),
            'is_active' => $request->boolean('is_active', false),
        ]);

        return redirect()->route('admin.topping-conflicts.index')
            ->with('success', 'Cập nhật quy tắc xung đột thành công!');
    }

    public function toggle(ToppingConflict $toppingConflict)
    {
        $toppingConflict->update([
            'is_active' => ! $toppingConflict->is_active,
        ]);

        return back()->with('success', $toppingConflict->is_active ? 'Đã bật quy tắc xung đột!' : 'Đã tắt quy tắc xung đột!');
    }
}
