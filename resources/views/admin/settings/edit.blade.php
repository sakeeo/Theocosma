<x-layouts.admin
    title="Website Settings"
    :breadcrumbs="[['label' => 'System'], ['label' => 'Website Settings']]"
>
    <div class="flex flex-col gap-1">
        <h1 class="text-[20px] leading-[28px] font-semibold tracking-[-0.02em] text-[#09090B]">
            Website Settings
        </h1>
        <p class="text-[13px] leading-[20px] text-[#71717A]">
            Manage global website configuration, company profile details, social links, and default SEO metadata.
        </p>
    </div>

    <div class="border-b border-[#E4E4E7]">
        <nav class="-mb-px flex flex-wrap gap-6" aria-label="Settings Groups">
            @foreach ($groups as $groupKey => $groupMeta)
                <a
                    href="{{ route('admin.settings.index', ['group' => $groupKey]) }}"
                    class="border-b-2 pb-3 text-[13px] leading-[20px] font-medium transition-colors {{ $activeGroup === $groupKey ? 'border-[#4F46E5] text-[#09090B]' : 'border-transparent text-[#71717A] hover:border-[#D4D4D8] hover:text-[#09090B]' }}"
                >
                    {{ $groupMeta['label'] }}
                </a>
            @endforeach
        </nav>
    </div>

    <form
        method="POST"
        action="{{ route('admin.settings.update', ['group' => $activeGroup]) }}"
        class="rounded-[12px] border border-[#E4E4E7] bg-white p-6"
    >
        @csrf
        @method('PUT')

        <div class="space-y-5">
            @if ($activeGroup === 'general')
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="site_name" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Site Name <span class="text-[#DC2626]">*</span>
                        </label>
                        <input
                            id="site_name"
                            name="site_name"
                            type="text"
                            required
                            value="{{ old('site_name', $settings->site_name) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('site_name')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="site_tagline" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Site Tagline
                        </label>
                        <input
                            id="site_tagline"
                            name="site_tagline"
                            type="text"
                            value="{{ old('site_tagline', $settings->site_tagline) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('site_tagline')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="default_locale" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Default Locale <span class="text-[#DC2626]">*</span>
                        </label>
                        <input
                            id="default_locale"
                            name="default_locale"
                            type="text"
                            required
                            value="{{ old('default_locale', $settings->default_locale) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('default_locale')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="timezone" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Timezone <span class="text-[#DC2626]">*</span>
                        </label>
                        <input
                            id="timezone"
                            name="timezone"
                            type="text"
                            required
                            value="{{ old('timezone', $settings->timezone) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('timezone')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="logo_media_id" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Logo Media ID
                        </label>
                        <input
                            id="logo_media_id"
                            name="logo_media_id"
                            type="number"
                            min="1"
                            value="{{ old('logo_media_id', $settings->logo_media_id) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('logo_media_id')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="logo_dark_media_id" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Dark Logo Media ID
                        </label>
                        <input
                            id="logo_dark_media_id"
                            name="logo_dark_media_id"
                            type="number"
                            min="1"
                            value="{{ old('logo_dark_media_id', $settings->logo_dark_media_id) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('logo_dark_media_id')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="favicon_media_id" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Favicon Media ID
                        </label>
                        <input
                            id="favicon_media_id"
                            name="favicon_media_id"
                            type="number"
                            min="1"
                            value="{{ old('favicon_media_id', $settings->favicon_media_id) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('favicon_media_id')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @elseif ($activeGroup === 'company')
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="company_legal_name" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Company Legal Name
                        </label>
                        <input
                            id="company_legal_name"
                            name="company_legal_name"
                            type="text"
                            value="{{ old('company_legal_name', $settings->company_legal_name) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('company_legal_name')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="company_email" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Company Email
                        </label>
                        <input
                            id="company_email"
                            name="company_email"
                            type="email"
                            value="{{ old('company_email', $settings->company_email) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('company_email')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="company_phone" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Company Phone
                        </label>
                        <input
                            id="company_phone"
                            name="company_phone"
                            type="text"
                            value="{{ old('company_phone', $settings->company_phone) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('company_phone')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="company_whatsapp" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Company WhatsApp
                        </label>
                        <input
                            id="company_whatsapp"
                            name="company_whatsapp"
                            type="text"
                            value="{{ old('company_whatsapp', $settings->company_whatsapp) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('company_whatsapp')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="operating_hours" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Operating Hours
                        </label>
                        <input
                            id="operating_hours"
                            name="operating_hours"
                            type="text"
                            value="{{ old('operating_hours', $settings->operating_hours) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('operating_hours')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="company_address" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Company Address
                        </label>
                        <textarea
                            id="company_address"
                            name="company_address"
                            rows="3"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >{{ old('company_address', $settings->company_address) }}</textarea>
                        @error('company_address')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="business_description" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Business Description
                        </label>
                        <textarea
                            id="business_description"
                            name="business_description"
                            rows="4"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >{{ old('business_description', $settings->business_description) }}</textarea>
                        @error('business_description')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @elseif ($activeGroup === 'social')
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ([
                        'instagram_url' => 'Instagram URL',
                        'linkedin_url' => 'LinkedIn URL',
                        'facebook_url' => 'Facebook URL',
                        'youtube_url' => 'YouTube URL',
                        'x_url' => 'X (Twitter) URL',
                        'tiktok_url' => 'TikTok URL',
                    ] as $field => $label)
                        <div>
                            <label for="{{ $field }}" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                                {{ $label }}
                            </label>
                            <input
                                id="{{ $field }}"
                                name="{{ $field }}"
                                type="url"
                                placeholder="https://..."
                                value="{{ old($field, $settings->{$field}) }}"
                                class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                            >
                            @error($field)
                                <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            @elseif ($activeGroup === 'seo')
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="default_meta_title_suffix" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Default Meta Title Suffix
                        </label>
                        <input
                            id="default_meta_title_suffix"
                            name="default_meta_title_suffix"
                            type="text"
                            value="{{ old('default_meta_title_suffix', $settings->default_meta_title_suffix) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('default_meta_title_suffix')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="default_og_media_id" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Default OG Media ID
                        </label>
                        <input
                            id="default_og_media_id"
                            name="default_og_media_id"
                            type="number"
                            min="1"
                            value="{{ old('default_og_media_id', $settings->default_og_media_id) }}"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >
                        @error('default_og_media_id')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="default_meta_description" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Default Meta Description
                        </label>
                        <textarea
                            id="default_meta_description"
                            name="default_meta_description"
                            rows="3"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >{{ old('default_meta_description', $settings->default_meta_description) }}</textarea>
                        @error('default_meta_description')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="robots_txt_custom_rules" class="mb-1.5 block text-[13px] font-medium text-[#09090B]">
                            Custom robots.txt Rules
                        </label>
                        <textarea
                            id="robots_txt_custom_rules"
                            name="robots_txt_custom_rules"
                            rows="5"
                            class="w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-2 font-mono text-[12px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                        >{{ old('robots_txt_custom_rules', $settings->robots_txt_custom_rules) }}</textarea>
                        @error('robots_txt_custom_rules')
                            <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @endif
        </div>

        <div class="mt-6 flex justify-end border-t border-[#E4E4E7] pt-4">
            <button
                type="submit"
                class="rounded-[8px] bg-[#18181B] px-4 py-2 text-[13px] font-medium text-white transition-colors hover:bg-[#27272A]"
            >
                Save {{ $groups[$activeGroup]['label'] }} Settings
            </button>
        </div>
    </form>
</x-layouts.admin>
