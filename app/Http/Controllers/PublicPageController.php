<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function home(): View
    {
        return view('public.home', ['services' => $this->bookableServices()]);
    }

    public function services(): View
    {
        return view('public.services', ['services' => $this->bookableServices()->load('availabilityWindows')]);
    }

    private function bookableServices()
    {
        return Service::query()->active()->has('availabilityWindows')->orderBy('name')->get();
    }
}
