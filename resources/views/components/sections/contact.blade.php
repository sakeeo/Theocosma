@props([
    'content' => [],
    'mediaMap' => null,
    'isFirst' => false,
])

@php
    $companySettings = app(\App\Settings\CompanySettings::class);
    $showForm = (bool) ($content['show_form'] ?? true);
    $mapEmbedUrl = is_string($content['map_embed_url'] ?? null) ? trim($content['map_embed_url']) : '';
    $hasValidMap = $mapEmbedUrl !== '' && str_starts_with($mapEmbedUrl, 'https://');
@endphp

<section class="py-16 sm:py-20">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-5">
                @if (! empty($content['heading']))
                    <h2 class="text-2xl font-bold tracking-tight text-zinc-950 sm:text-3xl">{{ $content['heading'] }}</h2>
                @endif
                @if (! empty($content['subheading']))
                    <p class="text-sm leading-relaxed text-zinc-600 sm:text-base">{{ $content['subheading'] }}</p>
                @endif

                <dl class="space-y-3 text-sm text-zinc-700">
                    @if ($companySettings->company_email)
                        <div>
                            <dt class="text-xs font-semibold text-zinc-500 uppercase">Email</dt>
                            <dd><a href="mailto:{{ $companySettings->company_email }}" class="hover:text-indigo-600">{{ $companySettings->company_email }}</a></dd>
                        </div>
                    @endif
                    @if ($companySettings->company_phone)
                        <div>
                            <dt class="text-xs font-semibold text-zinc-500 uppercase">Phone</dt>
                            <dd>{{ $companySettings->company_phone }}</dd>
                        </div>
                    @endif
                    @if ($companySettings->company_address)
                        <div>
                            <dt class="text-xs font-semibold text-zinc-500 uppercase">Address</dt>
                            <dd>{{ $companySettings->company_address }}</dd>
                        </div>
                    @endif
                    @if ($companySettings->operating_hours)
                        <div>
                            <dt class="text-xs font-semibold text-zinc-500 uppercase">Operating Hours</dt>
                            <dd>{{ $companySettings->operating_hours }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($hasValidMap)
                    <div class="overflow-hidden rounded-xl border border-zinc-200">
                        <iframe
                            src="{{ $mapEmbedUrl }}"
                            title="Company Location Map"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            class="h-64 w-full border-0"
                        ></iframe>
                    </div>
                @endif
            </div>

            @if ($showForm)
                <div class="lg:col-span-7">
                    <div class="rounded-2xl border border-zinc-200 bg-white p-6 sm:p-8">
                        @if (session('contact_success'))
                            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                                {{ session('contact_success') }}
                            </div>
                        @endif

                        @if (\Illuminate\Support\Facades\Route::has('public.contact.submit'))
                            <form method="POST" action="{{ route('public.contact.submit') }}" class="space-y-4">
                                @csrf
                                @if (class_exists(\Spatie\Honeypot\Honeypot::class))
                                    <x-honeypot />
                                @endif

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="contact-name" class="block text-xs font-medium text-zinc-700">Full Name *</label>
                                        <input id="contact-name" type="text" name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="contact-email" class="block text-xs font-medium text-zinc-700">Email *</label>
                                        <input id="contact-email" type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="contact-phone" class="block text-xs font-medium text-zinc-700">Phone</label>
                                        <input id="contact-phone" type="text" name="phone" value="{{ old('phone') }}" class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                        @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="contact-company" class="block text-xs font-medium text-zinc-700">Company</label>
                                        <input id="contact-company" type="text" name="company" value="{{ old('company') }}" class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                        @error('company') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div>
                                    <label for="contact-subject" class="block text-xs font-medium text-zinc-700">Subject *</label>
                                    <input id="contact-subject" type="text" name="subject" value="{{ old('subject') }}" required class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                    @error('subject') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="contact-message" class="block text-xs font-medium text-zinc-700">Message *</label>
                                    <textarea id="contact-message" name="message" rows="4" required class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">{{ old('message') }}</textarea>
                                    @error('message') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <button type="submit" class="inline-flex items-center rounded-lg bg-zinc-950 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-zinc-800">
                                    Send Message
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
