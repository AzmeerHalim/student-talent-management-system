<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories', [
            'categories' => Category::official()->get(),
            'customCategories' => Category::with('lampiranHCategory')->whereNotNull('lampiran_h_category_id')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            // The official catalogue's first row serializes duplicate-name checks across new categories.
            Category::official()->lockForUpdate()->firstOrFail();

            Category::create($request->validate([
                'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
                'lampiran_h_category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNotNull('official_code')],
            ], attributes: ['lampiran_h_category_id' => __('Lampiran H core area')]));
        });

        return redirect()->route('coordinator.categories')->with('success', 'Category added successfully');
    }
}
