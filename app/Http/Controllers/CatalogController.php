<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['primaryImage', 'images', 'category', 'variants'])->where('is_active', true)->inActiveCategory();

        // Filter by category
        if ($request->filled('category')) {
            $catSlug = $request->category;
            $slugs = in_array($catSlug, ['colouring-books', 'coloring-books'])
                ? ['colouring-books', 'coloring-books']
                : [$catSlug];
            $category = Category::active()->whereIn('slug', $slugs)->first();
            if ($category) {
                $query->where('category_id', $category->id);
            } else {
                $query->whereRaw('1 = 0'); // unknown or switched-off category
            }
        }

        // Filter by age
        if ($request->filled('age')) {
            $age = $request->age;
            // 6-piece puzzles suit preschoolers (3-6), 12-piece puzzles suit children over 6.
            // Everything else (and the mixed puzzle set) suits both groups.
            if (in_array($age, ['3-6', 'preschoolers', '2-4', '4-7'], true)) {
                $query->where(fn ($q) => $q->whereNull('sku')->orWhere('sku', '!=', 'PD-PUZ-SET-12'));
            } elseif (in_array($age, ['6+', 'over-6', '7+'], true)) {
                $query->where(fn ($q) => $q->whereNull('sku')->orWhere('sku', '!=', 'PD-PUZ-SET-6'));
            }
        }

        // Filter by price range (NGN)
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        // Search query
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Sorting
        switch ($request->get('sort', 'newest')) {
            case 'price_low':
                $query->orderBy('price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('price', 'desc');
                break;
            case 'bestsellers':
                $query->orderBy('is_featured', 'desc');
                break;
            default:
                $query->latest();
                break;
        }

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::active()->get();

        return view('storefront.catalog', compact('products', 'categories'));
    }

    public function show($slug)
    {
        $productQuery = Product::with(['primaryImage', 'images', 'category', 'reviews', 'variants'])->where('slug', $slug);
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            $productQuery->where('is_active', true)->inActiveCategory();
        }
        $product = $productQuery->firstOrFail();
        $relatedProducts = Product::with(['primaryImage', 'images', 'category', 'variants'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)->inActiveCategory()
            ->take(4)
            ->get();

        return view('storefront.product_detail', compact('product', 'relatedProducts'));
    }

    public function storeReview(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:4|max:1000',
        ]);

        $validated['product_id'] = $product->id;
        $validated['user_id'] = auth()->id();
        $validated['is_approved'] = true;

        \App\Models\Review::create($validated);

        return back()->with('success', 'Thank you! Your rating and review have been published.');
    }
}
