<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * Chuyển dữ liệu danh mục thành JSON.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'image'       => $this->image
                ? asset('storage/' . $this->image)
                : null,
            'status'      => $this->status,
            'created_at'  => $this->created_at,
        ];
    }
}
