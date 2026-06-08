<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function list(Request $request): LengthAwarePaginator
    {
        return Product::query()
            ->when(
                $request->search,
                fn ($query) => $query->where(
                    'name',
                    'like',
                    "%{$request->search}%"
                )
            )
            ->orderBy('id')
            ->paginate(
                $request->integer('per_page', 15)
            );
    }
}