<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\ProductService;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected ProductService $productService,
    ) {}

    /**
     * Display the product detail page for the given slug.
     */
    public function detail(string $slug): View
    {
        $data = $this->productService->getProductDetail($slug);

        return view('frontend.products.detail', $data);
    }
}
