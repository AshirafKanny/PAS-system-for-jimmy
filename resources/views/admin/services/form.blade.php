@php($editing = $service->exists)
<x-layouts.app :title="$editing ? 'Edit service' : 'New service'">
    <x-page-header :title="$editing ? 'Edit '.$service->name : 'New service'" :back="route('admin.services.index')" back-label="Services" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ $editing ? route('admin.services.update', $service) : route('admin.services.store') }}" novalidate>
                        @csrf
                        @if ($editing) @method('PUT') @endif

                        <x-input name="name" label="Name" :value="$service->name" maxlength="100" required help="Shown to patients and in notifications. Use a neutral name that does not reveal a medical condition." />
                        <x-textarea name="description" label="Description" :value="$service->description" maxlength="1000" help="Shown to patients when choosing a service." />

                        <div class="row">
                            <div class="col-sm-6">
                                @php($lengthLocked = $editing && ($upcomingCount ?? 0) > 0)
                                <x-input name="duration_minutes" type="number" label="Appointment length (minutes)" :value="$service->duration_minutes" min="5" max="240" step="5" required
                                    :help="$lengthLocked ? 'Locked while '.$upcomingCount.' upcoming appointment(s) exist.' : null" :readonly="$lengthLocked" />
                            </div>
                            <div class="col-sm-6">
                                <x-input name="capacity" type="number" label="Patients per time slot" :value="$service->capacity" min="1" max="50" required help="1 means each time can be booked by one patient." />
                            </div>
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="is_active" value="1" @checked(old('is_active', $service->is_active))>
                            <label class="form-check-label" for="is_active">Accepting bookings</label>
                        </div>

                        <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create service' }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
