@extends('layouts.guest')

@section('title', 'Forgot Password — ' . config('app.name', 'CMS Admin'))

@section('content')
    <h1 class="mb-2 text-lg font-semibold text-slate-900">Forgot your password?</h1>
    <p class="mb-6 text-sm text-slate-600">
        Enter your email address and we will send you a password reset link.
    </p>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
            >
            @error('email')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2"
        >
            Email Password Reset Link
        </button>

        <div class="text-center">
            <a href="{{ route('login') }}" class="text-sm text-slate-600 underline hover:text-slate-900">
                Back to sign in
            </a>
        </div>
    </form>
@endsection
