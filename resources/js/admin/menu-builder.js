export default function menuBuilder(config = {}) {
    let counter = 1;
    const nextUid = () => `menu_item_${Date.now()}_${counter++}`;

    const makeItem = () => ({
        uid: nextUid(),
        label: '',
        link_type: 'url',
        page_id: '',
        url: '/',
        target: '_self',
        is_active: true,
        children: [],
    });

    return {
        items: Array.isArray(config.items) ? config.items : [],
        pages: Array.isArray(config.pages) ? config.pages : [],

        addRootItem() {
            this.items.push(makeItem());
        },

        addChild(parent) {
            if (!Array.isArray(parent.children)) {
                parent.children = [];
            }
            parent.children.push(makeItem());
        },

        moveItem(list, index, delta) {
            const nextIndex = index + delta;
            if (nextIndex < 0 || nextIndex >= list.length) {
                return;
            }
            const [moved] = list.splice(index, 1);
            list.splice(nextIndex, 0, moved);
        },
    };
}
