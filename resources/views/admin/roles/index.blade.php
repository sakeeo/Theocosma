<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Roles &amp; Permissions - {{ config('app.name', 'Theocosma') }}</title>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    <div class="mx-auto max-w-6xl px-4 py-8">
        <h1 class="mb-6 text-2xl font-semibold">Roles &amp; Permissions</h1>

        @if (session('status'))
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="space-y-6">
            @foreach ($roles as $role)
                @php
                    $rolePermissionNames = $role->permissions->pluck('name')->all();
                @endphp
                <form action="{{ route('admin.roles.update', $role) }}" method="POST" class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                    @csrf
                    @method('PUT')

                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-lg font-semibold">{{ $role->name }}</h2>
                        <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white">
                            Save Permissions
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                        @foreach ($permissions as $permission)
                            <label class="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permission->name }}"
                                    @checked(in_array($permission->name, $rolePermissionNames, true))
                                >
                                <span>{{ $permission->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </form>
            @endforeach
        </div>
    </div>
</body>
</html>
