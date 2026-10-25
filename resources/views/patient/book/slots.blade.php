<x-layouts.app :title="'Book: '.$service->name">
    <x-page-header :title="$service->name" :subtitle="$service->duration_minutes.'-minute appointment'" :back="route('patient.book')" back-label="Choose a different service" />
    @include('patient.book.steps', ['current' => 2])

    <x-slot-picker
        :picker="$picker"
        :base-url="route('patient.book.slots', $service)"
        :slot-url="fn ($slot) => route('patient.book.review', [$service, 'start' => $slot->start->format('Y-m-d\TH:i')])"
    />
</x-layouts.app>
