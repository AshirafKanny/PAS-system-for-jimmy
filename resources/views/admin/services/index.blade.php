<x-layouts.app title="Services">
    <x-page-header title="Services and opening hours" subtitle="Patients can book a service only when it is active and has opening hours.">
        <x-slot:actions>
            <a href="{{ route('admin.services.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New service</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        @if ($services->isEmpty())
            <x-empty-state icon="clipboard-plus" title="No services yet">
                <a href="{{ route('admin.services.create') }}">Create the first service</a>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Service</th>
                            <th scope="col">Length</th>
                            <th scope="col">Per slot</th>
                            <th scope="col">Opening hours</th>
                            <th scope="col">Upcoming</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($services as $service)
                            <tr>
                                <td class="fw-semibold">{{ $service->name }}</td>
                                <td class="font-tabular">{{ $service->duration_minutes }} min</td>
                                <td class="font-tabular">{{ $service->capacity }}</td>
                                <td>
                                    @if ($service->availability_windows_count)
                                        {{ $service->availability_windows_count }} {{ Str::plural('period', $service->availability_windows_count) }}
                                    @else
                                        <span class="text-danger">None set</span>
                                    @endif
                                </td>
                                <td class="font-tabular">{{ $service->upcoming_count }}</td>
                                <td>
                                    @if ($service->is_active)
                                        <span class="badge text-bg-success">Active</span>
                                    @else
                                        <span class="badge text-bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @can(\App\Support\Abilities::AVAILABILITY_MANAGE)
                                        <a href="{{ route('admin.services.hours', $service) }}" class="btn btn-sm btn-outline-secondary">Hours</a>
                                    @endcan
                                    <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>
