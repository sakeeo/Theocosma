@props([
    'generalSettings',
    'companySettings',
    'socialSettings',
])

@php
    $footerItems = app(\App\Services\Navigation\MenuCacheService::class)->getTree('footer');
    $siteName = $generalSettings->site_name ?: config('app.name', 'Theocosma');
    $siteTagline = $generalSettings->site_tagline ?: config('app.tagline', 'Yoursite under control');
    $socials = array_filter([
        'Instagram' => $socialSettings->instagram_url,
        'LinkedIn' => $socialSettings->linkedin_url,
        'Facebook' => $socialSettings->facebook_url,
        'YouTube' => $socialSettings->youtube_url,
        'X' => $socialSettings->x_url,
        'TikTok' => $socialSettings->tiktok_url,
    ]);
@endphp

<footer class="border-t border-zinc-200 bg-zinc-50">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-8 md:grid-cols-3">
            <div class="space-y-3">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 text-base font-semibold tracking-tight text-zinc-950">
                    <img src="{{ asset('images/theocosma-mark.png') }}" alt="{{ $siteName }}" class="size-7 shrink-0 object-contain" />
                    <span>{{ $siteName }}</span>
                </a>
                @if ($companySettings->business_description)
                    <p class="text-sm leading-relaxed text-zinc-600">{{ $companySettings->business_description }}</p>
                @elseif ($siteTagline)
                    <p class="text-sm leading-relaxed text-zinc-600">{{ $siteTagline }}</p>
                @endif
            </div>

            <div>
                <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase">Navigation</p>
                <ul class="mt-3 space-y-2">
                    @foreach ($footerItems as $item)
                        <li>
                            <a
                                href="{{ $item->resolvedUrl() }}"
                                target="{{ $item->target->value }}"
                                @if ($item->target->value === '_blank') rel="noopener noreferrer" @endif
                                class="text-sm text-zinc-600 transition-colors hover:text-zinc-950"
                            >
                                {{ $item->label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="space-y-2 text-sm text-zinc-600">
                <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase">Contact</p>
                @if ($companySettings->company_email)
                    <p><a href="mailto:{{ $companySettings->company_email }}" class="hover:text-zinc-950">{{ $companySettings->company_email }}</a></p>
                @endif
                @if ($companySettings->company_phone)
                    <p>{{ $companySettings->company_phone }}</p>
                @endif
                @if ($companySettings->company_address)
                    <p>{{ $companySettings->company_address }}</p>
                @endif
                @if (count($socials) > 0)
                    <div class="flex flex-wrap gap-3 pt-2">
                        @foreach ($socials as $label => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-zinc-600 hover:text-zinc-950">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-10 border-t border-zinc-200 pt-6 text-xs text-zinc-500">
            &copy; {{ date('Y') }} {{ $companySettings->company_legal_name ?: $siteName }}. All rights reserved.
        </div>
    </div>
</footer>
