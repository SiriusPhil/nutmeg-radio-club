// The home page of widgets: customize mode lets people add, remove, drag to
// rearrange, resize and set up widgets. Each change is saved right away.
import Sortable from 'sortablejs';

const headers = () => ({
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
});

export default ({ urls, widgets }) => ({
    editing: false,
    adding: false,
    widgets, // [{ id, widget, name, size, grid, fields, values }]
    settingsFor: null, // a widget whose settings are open
    form: {},
    busy: false,
    sortable: null,

    init() {
        this.sortable = Sortable.create(this.$refs.grid, {
            animation: 180,
            handle: '[data-drag]',
            draggable: '[data-widget]',
            ghostClass: 'widget-ghost',
            disabled: true,
            onEnd: () => this.saveOrder(),
        });
        this.$watch('editing', (on) => this.sortable.option('disabled', !on));
    },

    url(name, id = null) {
        return urls[name].replace('__ID__', id);
    },

    find(id) {
        return this.widgets.find((w) => w.id === id);
    },

    async add(key) {
        this.busy = true;
        const res = await fetch(urls.store, { method: 'POST', headers: headers(), body: JSON.stringify({ widget: key }) });
        this.busy = false;
        if (!res.ok) return alert((await res.json()).message || "Couldn't add that widget.");
        const w = await res.json();
        this.widgets.push(w);
        this.$refs.grid.insertAdjacentHTML('beforeend', this.shell(w));
        this.adding = false;
        this.$nextTick(() => this.$refs.grid.lastElementChild?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
    },

    // Same markup as resources/views/dashboard.blade.php's widget shell.
    shell(w) {
        const tpl = document.getElementById('widget-shell').innerHTML;
        return tpl.replaceAll('__ID__', w.id).replace('__GRID__', w.grid).replace('__BODY__', w.html);
    },

    async remove(id) {
        const w = this.find(id);
        if (!confirm(`Remove "${w?.name}" from your home page?`)) return;
        const res = await fetch(this.url('item', id), { method: 'DELETE', headers: headers() });
        if (!res.ok) return;
        this.widgets = this.widgets.filter((x) => x.id !== id);
        document.querySelector(`[data-widget="${id}"]`)?.remove();
    },

    async resize(id, size) {
        const res = await fetch(this.url('item', id), { method: 'PATCH', headers: headers(), body: JSON.stringify({ size }) });
        if (!res.ok) return;
        this.replace(await res.json());
    },

    openSettings(id) {
        this.settingsFor = this.find(id);
        this.form = JSON.parse(JSON.stringify(this.settingsFor.values));
    },

    async saveSettings() {
        const id = this.settingsFor.id;
        this.busy = true;
        const res = await fetch(this.url('item', id), { method: 'PATCH', headers: headers(), body: JSON.stringify({ settings: this.form }) });
        this.busy = false;
        if (!res.ok) return alert("Couldn't save those settings.");
        this.replace(await res.json());
        this.settingsFor = null;
    },

    replace(w) {
        const i = this.widgets.findIndex((x) => x.id === w.id);
        if (i !== -1) this.widgets[i] = w;
        const el = document.querySelector(`[data-widget="${w.id}"]`);
        if (el) {
            const wrap = document.createElement('div');
            wrap.innerHTML = this.shell(w);
            el.replaceWith(wrap.firstElementChild);
        }
    },

    async saveOrder() {
        const order = [...this.$refs.grid.querySelectorAll('[data-widget]')].map((el) => Number(el.dataset.widget));
        await fetch(urls.order, { method: 'PUT', headers: headers(), body: JSON.stringify({ order }) });
    },

    hasSettings(id) {
        const w = this.find(id);
        return w && Object.keys(w.fields || {}).length > 0;
    },

    sizeOf(id) {
        return this.find(id)?.size;
    },
});
