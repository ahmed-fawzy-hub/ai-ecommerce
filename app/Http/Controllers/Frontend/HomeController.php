<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\HomeService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        protected HomeService $homeService,
    ) {}

    public function index(): View
    {
        return view('frontend.home.index', $this->homeService->getHomeData());
    }
}
