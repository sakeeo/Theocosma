import Sortable from 'sortablejs';

export default function pageEditor(config) {
    let sortable = null;

    return {
        sections: (config.initialSections || []).map((section, idx) => ({
            _uid: `sec_${Date.now()}_${idx}_${Math.random().toString(36).slice(2, 7)}`,
            id: section.id || null,
            type: section.type,
            title: section.title || '',
            is_active: section.is_active !== false && section.is_active !== '0' && section.is_active !== 0,
            expanded: true,
            content: {
                ...(config.sectionTypes[section.type]?.defaults || {}),
                ...(section.content || {}),
            },
        })),
        sectionTypes: config.sectionTypes || {},
        pickerOpen: false,
        dirty: false,
        previewUrl: null,
        previewLoading: false,

        init() {
            this.$nextTick(() => {
                if (this.$refs.sectionList) {
                    sortable = Sortable.create(this.$refs.sectionList, {
                        handle: '.drag-handle',
                        animation: 150,
                        onEnd: (evt) => {
                            if (evt.oldIndex === evt.newIndex) {
                                return;
                            }
                            const moved = this.sections.splice(evt.oldIndex, 1)[0];
                            this.sections.splice(evt.newIndex, 0, moved);
                            this.dirty = true;
                        },
                    });
                }
            });

            window.addEventListener('beforeunload', (event) => {
                if (this.dirty) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
        },

        destroy() {
            if (sortable) {
                sortable.destroy();
                sortable = null;
            }
        },

        markClean() {
            this.dirty = false;
        },

        addSection(type) {
            const meta = this.sectionTypes[type];
            if (!meta) {
                return;
            }

            this.sections.push({
                _uid: `sec_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`,
                id: null,
                type,
                title: meta.label,
                is_active: true,
                expanded: true,
                content: JSON.parse(JSON.stringify(meta.defaults || {})),
            });

            this.pickerOpen = false;
            this.dirty = true;
        },

        duplicateSection(index) {
            const source = this.sections[index];
            if (!source) {
                return;
            }

            const clone = JSON.parse(JSON.stringify(source));
            clone._uid = `sec_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
            clone.id = null;
            clone.title = source.title ? `${source.title} (Copy)` : '';
            this.sections.splice(index + 1, 0, clone);
            this.dirty = true;
        },

        removeSection(index) {
            this.sections.splice(index, 1);
            this.dirty = true;
        },

        addItem(section, template) {
            if (!Array.isArray(section.content.items)) {
                section.content.items = [];
            }
            section.content.items.push(JSON.parse(JSON.stringify(template)));
            this.dirty = true;
        },

        removeItem(section, itemIndex) {
            if (Array.isArray(section.content.items)) {
                section.content.items.splice(itemIndex, 1);
                this.dirty = true;
            }
        },

        async generatePreview(url, csrfToken) {
            this.previewLoading = true;
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                if (response.ok) {
                    const data = await response.json();
                    this.previewUrl = data.preview_url;
                }
            } finally {
                this.previewLoading = false;
            }
        },
    };
}
