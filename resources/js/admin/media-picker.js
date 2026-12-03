export default function mediaPicker(config) {
    return {
        open: false,
        loading: false,
        uploading: false,
        search: '',
        error: null,
        items: [],
        selected: config.initial || null,
        page: 1,
        lastPage: 1,

        openModal() {
            this.open = true;
            this.error = null;
            this.fetchMedia(1);
        },

        async fetchMedia(page = 1) {
            this.loading = true;
            this.error = null;
            try {
                const params = new URLSearchParams({
                    page: String(page),
                    q: this.search,
                    images_only: config.imagesOnly ? '1' : '0',
                });
                const response = await fetch(`${config.pickerUrl}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) {
                    throw new Error('Failed to load media library.');
                }
                const payload = await response.json();
                this.items = payload.data || [];
                this.page = payload.meta?.current_page || 1;
                this.lastPage = payload.meta?.last_page || 1;
            } catch (err) {
                this.error = err.message || 'Unable to load media.';
            } finally {
                this.loading = false;
            }
        },

        async uploadFile(event) {
            const file = event.target.files?.[0];
            if (!file) {
                return;
            }

            this.uploading = true;
            this.error = null;

            try {
                const formData = new FormData();
                formData.append('file', file);

                const response = await fetch(config.uploadUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                    },
                    body: formData,
                });

                const payload = await response.json();
                if (!response.ok) {
                    const firstError = payload.errors ? Object.values(payload.errors)[0]?.[0] : null;
                    throw new Error(firstError || payload.message || 'Upload failed.');
                }

                if (payload.data) {
                    this.items.unshift(payload.data);
                    this.choose(payload.data);
                }
            } catch (err) {
                this.error = err.message || 'Upload failed.';
            } finally {
                this.uploading = false;
                event.target.value = '';
            }
        },

        choose(item) {
            this.selected = item;
            this.open = false;
            this.$dispatch('media-selected', item);
        },

        clear() {
            this.selected = null;
            this.$dispatch('media-selected', null);
        },
    };
}
