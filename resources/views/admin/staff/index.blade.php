<x-layouts.app title="Staff accounts">
    <x-page-header title="Staff accounts" subtitle="Schedulers manage appointments. Administrators also manage configuration and accounts.">
        <x-slot:actions>
            <a href="{{ route('admin.staff.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>New staff account</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Extra permissions</th>
                        <th scope="col">Last sign-in</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($staff as $member)
                        <tr @class(['text-muted' => ! $member->is_active])>
                            <td class="fw-semibold">{{ $member->name }} @if ($member->is(auth()->user()))<span class="badge text-bg-light border">You</span>@endif</td>
                            <td>{{ $member->email }}</td>
                            <td>{{ Str::headline($member->roles->first()?->name) }}</td>
                            <td class="small">{{ $member->permissions->pluck('name')->map(fn ($p) => \App\Support\Abilities::DESCRIPTIONS[$p] ?? $p)->join('; ') ?: '—' }}</td>
                            <td class="small">{{ $member->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td>{!! $member->is_active ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Deactivated</span>' !!}</td>
                            <td class="text-end"><a href="{{ route('admin.staff.edit', $member) }}" class="btn btn-sm btn-outline-primary">Edit<span class="visually-hidden"> {{ $member->name }}</span></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
