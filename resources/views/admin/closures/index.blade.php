@php
    $period = function ($closure) {
        $end = $closure->ends_at;
        $allDay = $closure->starts_at->format('H:i') === '00:00' && $end->format('H:i') === '00:00';
        if ($allDay) {
            $lastDay = $end->subDay();
            return $closure->starts_at->isSameDay($lastDay)
                ? $closure->starts_at->format('D j M Y').' (all day)'
                : $closure->starts_at->format('j M').' – '.$lastDay->format('j M Y').' (all day)';
        }
        return $closure->starts_at->format('D j M Y, H:i').' – '.($closure->starts_at->isSameDay($end) ? $end->format('H:i') : $end->format('D j M Y, H:i'));
    };
@endphp
<x-layouts.app title="Closures">
    <x-page-header title="Closures and holidays" subtitle="Times when no new bookings are accepted.">
        <x-slot:actions>
            <a href="{{ route('admin.closures.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add closure</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-4">
        <div class="card-header">Current and upcoming</div>
        @if ($upcoming->isEmpty())
            <x-empty-state icon="calendar-check" title="No closures planned" />
        @else
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th scope="col">When</th><th scope="col">Applies to</th><th scope="col">Reason</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($upcoming as $closure)
                            <tr>
                                <td>{{ $period($closure) }}</td>
                                <td>{{ $closure->service?->name ?? 'All services' }}</td>
                                <td>{{ $closure->reason }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.closures.destroy', $closure) }}" data-confirm="Remove this closure? Bookings will be accepted again for this period." data-confirm-button="Remove closure">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($past->isNotEmpty())
        <div class="card">
            <div class="card-header">Past closures</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th scope="col">When</th><th scope="col">Applies to</th><th scope="col">Reason</th></tr></thead>
                    <tbody>
                        @foreach ($past as $closure)
                            <tr class="text-muted">
                                <td>{{ $period($closure) }}</td>
                                <td>{{ $closure->service?->name ?? 'All services' }}</td>
                                <td>{{ $closure->reason }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $past->links() }}</div>
    @endif
</x-layouts.app>
