<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $user->exists ? 'Edit User' : 'Create User' }} - {{ config('app.name', 'CMS Admin') }}</title>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    <div class="mx-auto max-w-2xl px-4 py-8">
        <h1 class="mb-6 text-2xl font-semibold">{{ $user->exists ? 'Edit User' : 'Create User' }}</h1>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
            method="POST"
            class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 shadow-sm"
        >
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">
                    Password {{ $user->exists ? '(leave blank to keep current)' : '' }}
                </label>
                <input id="password" name="password" type="password" {{ $user->exists ? '' : 'required' }} class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" {{ $user->exists ? '' : 'required' }} class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="role" class="block text-sm font-medium text-slate-700">Role</label>
                @php
                    $currentRole = old('role', $user->roles->first()?->name);
                @endphp
                <select id="role" name="role" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2">
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected($currentRole === $role->name)>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $user->is_active ?? true))>
                <label for="is_active" class="text-sm font-medium text-slate-700">Active</label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-600 hover:underline">Cancel</a>
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white">
                    {{ $user->exists ? 'Update User' : 'Create User' }}
                </button>
            </div>
        </form>
    </div>
</body>
</html>
