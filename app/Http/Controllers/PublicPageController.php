<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\AvailabilityService;
use App\Support\Slot;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function home(): View
    {
        $services = $this->bookableServices();

        return view('public.home', [
            'services' => $services,
            'nextSlots' => $this->nextAvailable($services),
        ]);
    }

    public function services(): View
    {
        $services = $this->bookableServices()->load('availabilityWindows');

        return view('public.services', [
            'services' => $services,
            'nextSlots' => $this->nextAvailable($services),
        ]);
    }

    private function bookableServices(): Collection
    {
        return Service::query()->active()->has('availabilityWindows')->orderBy('name')->get();
    }

    /**
     * First free slot per service within the next three weeks, keyed by service id.
     *
     * @return array<int, ?Slot>
     */
    private function nextAvailable(Collection $services): array
    {
        $from = now()->startOfDay();
        $to = now()->addDays(21);

        return $services->mapWithKeys(fn (Service $service) => [
            $service->id => $this->availability->slotsForRange($service, $from, $to)
                ->flatten()
                ->first(fn (Slot $slot) => $slot->isAvailable()),
        ])->all();
    }
}
