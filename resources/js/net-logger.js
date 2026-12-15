/**
 * Live net check-in logger.
 *
 * Type a callsign, press Tab (or Enter): the check-in is saved and the
 * operator's name appears straight away, while focus stays in the box for
 * the next station. Names come from the local cache, then QRZ / callook.
 */
const CALL_RE = /^[A-Z0-9]{1,3}[0-9][A-Z0-9]{0,4}[A-Z]$/;

function baseCall(value) {
    const parts = value.split('/').filter((p) => CALL_RE.test(p));
    if (!parts.length) return value;
    return parts.sort((a, b) => b.length - a.length)[0];
}

export default function netLogger(config) {
    return {
        urls: config.urls,
        canEdit: config.canEdit,
        canLog: config.canLog,
        canManageMembers: config.canManageMembers,
        isOpen: config.isOpen,
        checkIns: config.checkIns.map((c) => ({ ...c, state: 'saved' })),
        call: '',
        preview: { status: 'idle' },
        previewCache: new Map(),
        previewController: null,
        previewTimer: null,
        notice: null,
        noticeTimer: null,
        highlightId: null,
        editing: null, // { id, callsign, name, location, remarks }
        tempId: 0,

        init() {
            this.$nextTick(() => this.$refs.call?.focus());
        },

        get pending() {
            return this.checkIns.filter((c) => !c.acknowledged && c.state !== 'error');
        },

        get lastEntry() {
            const list = this.checkIns.filter((c) => c.state !== 'error');
            return list[list.length - 1] ?? null;
        },

        get validCall() {
            return CALL_RE.test(baseCall(this.call));
        },

        // ---- typing / preview -------------------------------------------------
        onInput() {
            this.call = this.call.toUpperCase().replace(/[^A-Z0-9/]/g, '');
            clearTimeout(this.previewTimer);
            if (!this.call) {
                this.preview = { status: 'idle' };
                return;
            }
            if (!this.validCall) {
                this.preview = { status: 'typing' };
                return;
            }
            const key = baseCall(this.call);
            if (this.previewCache.has(key)) {
                this.preview = this.previewCache.get(key);
                return;
            }
            this.preview = { status: 'loading' };
            this.previewTimer = setTimeout(() => this.fetchPreview(key), 220);
        },

        async fetchPreview(key) {
            this.previewController?.abort();
            this.previewController = new AbortController();
            try {
                const res = await fetch(this.urls.lookup.replace('__CALL__', encodeURIComponent(key)), {
                    headers: { Accept: 'application/json' },
                    signal: this.previewController.signal,
                });
                if (!res.ok) throw new Error();
                const data = await res.json();
                const preview = data.found
                    ? { status: 'found', ...data }
                    : { status: 'notfound', ...data };
                this.previewCache.set(key, preview);
                if (baseCall(this.call) === key) this.preview = preview;
            } catch (e) {
                if (e.name !== 'AbortError' && baseCall(this.call) === key) {
                    this.preview = { status: 'error' };
                }
            }
        },

        // ---- logging ----------------------------------------------------------
        onKeydown(event) {
            const submitKey = (event.key === 'Tab' && !event.shiftKey) || event.key === 'Enter';
            if (submitKey && this.call) {
                event.preventDefault();
                this.submit();
            } else if (event.key === 'Escape') {
                this.call = '';
                this.onInput();
            }
        },

        async submit() {
            const call = this.call.trim();
            if (!call) return;
            if (!CALL_RE.test(baseCall(call))) {
                this.flash(`"${call}" doesn't look like a callsign.`, 'error');
                return;
            }

            const already = this.checkIns.find((c) => c.callsign === call && c.state !== 'error');
            if (already) {
                this.call = '';
                this.preview = { status: 'idle' };
                this.flash(`${call} is already checked in (#${this.position(already)}).`, 'warn');
                this.highlight(already.id);
                return;
            }

            const cached = this.previewCache.get(baseCall(call));
            const temp = {
                id: `tmp-${++this.tempId}`,
                callsign: call,
                name: cached?.name ?? null,
                full_name: cached?.full_name ?? null,
                location: cached?.location ?? null,
                acknowledged: false,
                time: new Date().toTimeString().slice(0, 5),
                state: 'saving',
                prior_check_ins: null,
            };
            this.checkIns.push(temp);
            this.call = '';
            this.preview = { status: 'idle' };
            this.$refs.call.focus();
            this.scrollLog();

            try {
                const res = await this.send('POST', this.urls.store, { callsign: call });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Could not save that check-in.');

                const idx = this.checkIns.indexOf(temp);
                if (data.duplicate) {
                    this.checkIns.splice(idx, 1);
                    if (!this.checkIns.find((c) => c.id === data.id)) {
                        this.checkIns.push({ ...data, state: 'saved' });
                    }
                    this.flash(`${call} was already checked in.`, 'warn');
                    this.highlight(data.id);
                } else {
                    this.checkIns.splice(idx, 1, { ...data, state: 'saved' });
                    this.highlight(data.id);
                }
            } catch (e) {
                temp.state = 'error';
                temp.error = e.message;
                this.flash(e.message, 'error');
            }
        },

        retry(entry) {
            this.checkIns.splice(this.checkIns.indexOf(entry), 1);
            this.call = entry.callsign;
            this.submit();
        },

        async toggleAck(entry) {
            if (!this.canEdit || entry.state !== 'saved') return;
            entry.acknowledged = !entry.acknowledged;
            await this.patch(entry, { acknowledged: entry.acknowledged });
        },

        async acknowledgeAll() {
            const list = this.pending.filter((c) => c.state === 'saved');
            list.forEach((c) => (c.acknowledged = true));
            await Promise.all(list.map((c) => this.patch(c, { acknowledged: true }, false)));
            this.$refs.call?.focus();
        },

        startEdit(entry, field = 'callsign') {
            if (!this.canEdit || entry.state !== 'saved') return;
            this.editing = {
                id: entry.id,
                callsign: entry.callsign,
                name: entry.name ?? '',
                location: entry.location ?? '',
                remarks: entry.remarks ?? '',
                saving: false,
                error: null,
            };
            this.$nextTick(() => document.getElementById(`edit-${entry.id}-${field}`)?.select());
        },

        cancelEdit() {
            this.editing = null;
            if (this.canLog) this.$refs.call?.focus();
        },

        async saveEdit(entry) {
            const e = this.editing;
            if (!e || e.id !== entry.id || e.saving) return;
            const body = {};
            const call = e.callsign.toUpperCase().replace(/[^A-Z0-9/]/g, '');
            if (call !== entry.callsign) body.callsign = call;
            for (const f of ['name', 'location', 'remarks']) {
                if ((entry[f] ?? '') !== e[f]) body[f] = e[f];
            }
            if (!Object.keys(body).length) return this.cancelEdit();

            e.saving = true;
            const res = await this.send('PATCH', this.urls.item.replace('__ID__', entry.id), body);
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                e.saving = false;
                e.error = data.message || 'Could not save that change.';
                return;
            }
            Object.assign(entry, data, { state: 'saved' });
            this.previewCache.clear();
            this.highlight(entry.id);
            this.cancelEdit();
        },

        async refreshLookup(entry) {
            if (!this.canEdit || entry.refreshing) return;
            entry.refreshing = true;
            const res = await this.send('POST', this.urls.refresh.replace('__ID__', entry.id));
            const data = await res.json().catch(() => ({}));
            entry.refreshing = false;
            if (!res.ok) {
                this.flash(data.message || 'Could not look that call up again.', 'error');
                return;
            }
            Object.assign(entry, data, { state: 'saved' });
            this.previewCache.clear();
            this.highlight(entry.id);
            this.flash(data.found ? `${entry.callsign} looked up again.` : `${entry.callsign} wasn't found in QRZ or callook.`, data.found ? 'info' : 'error');
        },

        async addMember(entry) {
            const res = await this.send('POST', this.urls.memberQuick, { callsign: entry.callsign });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                this.flash(data.message || 'Could not add that member.', 'error');
                return;
            }
            // Every row for this station (e.g. W1ABC and W1ABC/M) gets the badge.
            const base = baseCall(entry.callsign);
            this.checkIns.filter((c) => baseCall(c.callsign) === base).forEach((c) => (c.member = data.member));
            this.flash(data.message, 'info');
        },

        async remove(entry) {
            if (entry.state === 'error') {
                this.checkIns.splice(this.checkIns.indexOf(entry), 1);
                return;
            }
            if (!confirm(`Remove ${entry.callsign} from this net?`)) return;
            const res = await this.send('DELETE', this.urls.item.replace('__ID__', entry.id));
            if (res.ok) {
                this.checkIns.splice(this.checkIns.indexOf(entry), 1);
            } else {
                this.flash('Could not remove that check-in.', 'error');
            }
        },

        async patch(entry, body, refresh = true) {
            const res = await this.send('PATCH', this.urls.item.replace('__ID__', entry.id), body);
            if (!res.ok) {
                this.flash('Could not save that change.', 'error');
                return;
            }
            if (refresh) Object.assign(entry, await res.json(), { state: 'saved' });
        },

        send(method, url, body) {
            return fetch(url, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: body ? JSON.stringify(body) : undefined,
            });
        },

        // ---- helpers ----------------------------------------------------------
        position(entry) {
            return this.checkIns.indexOf(entry) + 1;
        },

        flash(message, type = 'info') {
            clearTimeout(this.noticeTimer);
            this.notice = { message, type };
            this.noticeTimer = setTimeout(() => (this.notice = null), 4000);
        },

        highlight(id) {
            this.highlightId = id;
            setTimeout(() => {
                if (this.highlightId === id) this.highlightId = null;
            }, 2500);
        },

        scrollLog() {
            this.$nextTick(() => {
                const log = this.$refs.log;
                if (log) log.scrollTop = log.scrollHeight;
            });
        },
    };
}
