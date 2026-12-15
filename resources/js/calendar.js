// The events calendar (FullCalendar): month, week and list views, filtered
// by club and kind of event. Filters are remembered in this browser.
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';

export default ({ feedUrl, createUrl = null, scopes = [], categories = [] }) => ({
    calendar: null,
    title: '',
    view: localStorage.getItem('cal.view') || 'dayGridMonth',
    scopes: JSON.parse(localStorage.getItem('cal.scopes') || 'null') || scopes,
    categories: JSON.parse(localStorage.getItem('cal.categories') || 'null') || categories,
    allScopes: scopes,
    allCategories: categories,
    loading: false,

    init() {
        const wide = window.matchMedia('(min-width: 768px)').matches;
        this.calendar = new Calendar(this.$refs.calendar, {
            plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
            initialView: wide ? this.view : 'listMonth',
            timeZone: 'local',
            slotMinTime: '06:00:00',
            scrollTime: '17:00:00',
            headerToolbar: false,
            height: 'auto',
            dayMaxEvents: 4,
            nowIndicator: true,
            fixedWeekCount: false,
            eventTimeFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' },
            events: (info, ok, fail) => this.fetchEvents(info).then(ok, fail),
            loading: (on) => (this.loading = on),
            datesSet: (info) => (this.title = info.view.title),
            dateClick: createUrl ? (info) => {
                if (info.view.type.startsWith('dayGrid')) window.location = `${createUrl}?date=${info.dateStr}`;
            } : undefined,
            eventDidMount: ({ event, el }) => {
                const p = event.extendedProps;
                el.title = [event.title, p.when, p.club, p.location].filter(Boolean).join('\n');
            },
        });
        this.calendar.render();
    },

    async fetchEvents(info) {
        const day = (d) => d.toISOString().slice(0, 10);
        const params = new URLSearchParams({ start: day(info.start), end: day(info.end) });
        this.scopes.forEach((s) => params.append('scopes[]', s));
        this.categories.forEach((c) => params.append('categories[]', c));
        if (!this.scopes.length || !this.categories.length) return [];
        const res = await fetch(`${feedUrl}?${params}`, { headers: { Accept: 'application/json' } });
        return res.json();
    },

    setView(view) {
        this.view = view;
        localStorage.setItem('cal.view', view);
        this.calendar.changeView(view);
    },

    prev() { this.calendar.prev(); },
    next() { this.calendar.next(); },
    today() { this.calendar.today(); },

    toggle(list, value) {
        const i = this[list].indexOf(value);
        i === -1 ? this[list].push(value) : this[list].splice(i, 1);
        this.saveFilters();
    },

    only(list, value) {
        this[list] = [value];
        this.saveFilters();
    },

    all(list) {
        this[list] = [...(list === 'scopes' ? this.allScopes : this.allCategories)];
        this.saveFilters();
    },

    saveFilters() {
        localStorage.setItem('cal.scopes', JSON.stringify(this.scopes));
        localStorage.setItem('cal.categories', JSON.stringify(this.categories));
        this.calendar.refetchEvents();
    },
});
