/*
 * Vizualni plan stolova. Povlačenje, pomicanje i zumiranje rade na Pointer Eventsima,
 * pa isto rade miš, prst i olovka. Svaka promjena odmah je vidljiva, sprema se u pozadini,
 * a ako spremanje ne uspije, vraća se prethodno stanje.
 */
const GRID = 25;
const DRAG_THRESHOLD = 6;
const MIN_ZOOM = 0.15;
const MAX_ZOOM = 2.5;

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
const plain = (text) => text.toLowerCase().replace(/đ/g, 'd').normalize('NFD').replace(/\p{M}/gu, '');
const byName = (a, b) => a.last_name.localeCompare(b.last_name, 'hr') || a.first_name.localeCompare(b.first_name, 'hr');

class ApiError extends Error {
    constructor(status, code, message) {
        super(message);
        this.status = status;
        this.code = code;
    }
}

const seatingPlan = (config) => ({
    hall: config.hall,
    maxCapacity: config.maxCapacity,
    tables: [],
    guests: [],
    loaded: false,
    pending: 0,
    query: '',
    snap: localStorage.getItem('plan.mreza') !== 'ne',
    view: { x: 0, y: 0, k: 1 },
    selectedId: null,
    movingId: null,
    drag: null, // { guest, overTable, overList }
    drawerOpen: false,
    picker: null,
    question: null,
    history: [],
    undoing: false,

    async init() {
        this.queue = Promise.resolve();
        this.pointers = new Map();
        this.gesture = null;
        this.nudges = {};
        this.renewed = {};

        this.$watch('snap', (on) => localStorage.setItem('plan.mreza', on ? 'da' : 'ne'));
        this.$refs.viewport.addEventListener('wheel', (e) => this.wheel(e), { passive: false });
        window.addEventListener('pointermove', (e) => this.pointerMove(e));
        window.addEventListener('pointerup', (e) => this.pointerUp(e));
        window.addEventListener('pointercancel', (e) => this.pointerUp(e, true));

        // Drugi administrator možda je nešto promijenio dok je kartica bila u pozadini.
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !this.pending && !this.gesture) this.load().catch(() => {});
        });
        window.addEventListener('beforeunload', (e) => this.pending && e.preventDefault());

        // Dok korisnik sam ne pomakne prikaz, dvorana se prilagođava veličini prozora.
        this.viewTouched = false;
        new ResizeObserver(() => !this.viewTouched && this.fit(true)).observe(this.$refs.viewport);

        await this.load().catch((e) => this.notify(e.message));
        this.loaded = true;
    },

    // ---------- Podaci ----------

    async load() {
        const data = await this.request('GET', '');
        this.tables = data.tables;
        this.guests = data.guests;
        if (!this.tableById(this.selectedId)) this.selectedId = null;
    },

    async request(method, path, body) {
        let response;

        try {
            response = await fetch(config.api + path, {
                method,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                body: body ? JSON.stringify(body) : undefined,
            });
        } catch {
            throw new ApiError(0, 'offline', 'Nema veze s poslužiteljem.');
        }

        if (response.status === 204) return null;
        const data = await response.json().catch(() => ({}));
        if (response.ok) return data;

        if (response.status === 401 || response.status === 419) {
            throw new ApiError(response.status, 'session', 'Prijava je istekla. Osvježite stranicu i prijavite se ponovno.');
        }
        const first = Object.values(data.errors ?? {})[0]?.[0];
        throw new ApiError(response.status, data.code, first || (response.status < 500 && data.message) || 'Poslužitelj trenutačno ne odgovara.');
    },

    /** Zahtjevi idu redom, pa se brze uzastopne promjene ne mogu preteći. */
    save(method, path, body) {
        this.pending++;
        const result = this.queue.then(() => this.request(method, path, body)).finally(() => this.pending--);
        this.queue = result.catch(() => {});
        return result;
    },

    failed(error) {
        this.notify(`Promjena nije spremljena i vraćena je. ${error.message}`);
        // Nakon odbijene promjene uskladi se sa stvarnim stanjem u bazi.
        if (error.status >= 400 && error.code !== 'session') this.queue.then(() => this.load()).catch(() => {});
    },

    notify(message) {
        new window.FilamentNotification().title(message).danger().duration(7000).send();
    },

    tableById(id) {
        return this.tables.find((t) => t.id === id);
    },

    selected() {
        return this.tableById(this.selectedId);
    },

    guestsAt(tableId) {
        return this.guests.filter((g) => g.table_id === tableId).sort(byName);
    },

    seated(table) {
        let count = 0;
        for (const guest of this.guests) if (guest.table_id === table.id) count++;
        return count;
    },

    unassigned() {
        return this.guests.filter((g) => !g.table_id);
    },

    filteredGuests() {
        const words = plain(this.query).split(/\s+/).filter(Boolean);
        return this.unassigned()
            .filter((g) => words.every((w) => plain(`${g.first_name} ${g.last_name}`).includes(w)))
            .sort(byName);
    },

    statusText() {
        if (!this.loaded) return 'Učitavanje…';
        if (this.pending) return 'Spremanje…';
        const total = this.guests.length;
        return `Raspoređeno ${total - this.unassigned().length} od ${total}`;
    },

    tableName(table) {
        return `Stol ${table.number}${table.name ? ` – ${table.name}` : ''}`;
    },

    tableLabel(table) {
        const count = this.seated(table);
        const state = count > table.capacity ? ', previše gostiju' : count === table.capacity ? ', pun' : '';
        return `${this.tableName(table)}, zauzeto ${count} od ${table.capacity}${state}. Enter otvara stol, strelice ga pomiču.`;
    },

    // ---------- Izgled stolova ----------

    size(table) {
        if (table.shape === 'round') {
            const d = clamp(84 + table.capacity * 3.5, 100, 160);
            return { w: d, h: d };
        }
        return { w: clamp(80 + table.capacity * 11, 110, 300), h: 88 };
    },

    tableStyle(table) {
        const { w, h } = this.size(table);
        const x = table.position_x * this.hall.width - w / 2;
        const y = table.position_y * this.hall.height - h / 2;
        return `width:${w}px;height:${h}px;left:${x}px;top:${y}px;transform:rotate(${table.rotation}deg)`;
    },

    seats(table) {
        const { w, h } = this.size(table);
        const taken = this.seated(table);
        const border = 3;
        const n = table.capacity;

        return Array.from({ length: n }, (_, i) => {
            if (table.shape === 'round') {
                const angle = (i / n) * 2 * Math.PI - Math.PI / 2;
                const r = w / 2 + 13;
                return { x: w / 2 - border + r * Math.cos(angle), y: h / 2 - border + r * Math.sin(angle), taken: i < taken };
            }
            const top = Math.ceil(n / 2);
            const onTop = i < top;
            const count = onTop ? top : n - top;
            const index = onTop ? i : i - top;
            return { x: ((index + 0.5) / count) * w - border, y: (onTop ? -13 : h + 13) - border, taken: i < taken };
        });
    },

    /** Naziv uvijek stoji vodoravno ispod stola i točaka za mjesta, i kad je stol zakrenut. */
    nameStyle(table) {
        const { w, h } = this.size(table);
        const angle = (table.rotation * Math.PI) / 180;
        const [sin, cos] = [Math.sin(angle), Math.cos(angle)];
        const border = 3;
        const seats = 13; // udaljenost središta točke od ruba stola
        const reach = table.shape === 'round' ? h / 2 + seats : Math.abs(sin) * (w / 2) + Math.abs(cos) * (h / 2 + seats);
        const distance = reach + 30; // polumjer točke, razmak i pola visine teksta
        return `left:${w / 2 - border + distance * sin}px;top:${h / 2 - border + distance * cos}px;transform:translate(-50%,-50%) rotate(${-table.rotation}deg)`;
    },

    // ---------- Zumiranje i pomicanje prikaza ----------

    fit(initial = false) {
        const { clientWidth: w, clientHeight: h } = this.$refs.viewport;
        const whole = Math.min(w / this.hall.width, h / this.hall.height) * 0.96;
        // Na mobitelu bi cijela dvorana isprva bila nečitljivo mala.
        const k = initial && window.innerWidth < 1024 ? Math.max(whole, 0.45) : whole;
        this.view = {
            k,
            x: whole >= k ? (w - this.hall.width * k) / 2 : 10,
            // Na užem zaslonu ploča prekriva dno, pa dvorana stoji uz vrh.
            y: window.innerWidth >= 1024 && this.hall.height * k <= h ? (h - this.hall.height * k) / 2 : 10,
        };
    },

    zoomAt(clientX, clientY, k) {
        const rect = this.$refs.viewport.getBoundingClientRect();
        const next = clamp(k, MIN_ZOOM, MAX_ZOOM);
        const px = clientX - rect.left;
        const py = clientY - rect.top;
        const ratio = next / this.view.k;
        this.setView(px - (px - this.view.x) * ratio, py - (py - this.view.y) * ratio, next);
    },

    zoomBy(factor) {
        const rect = this.$refs.viewport.getBoundingClientRect();
        this.zoomAt(rect.left + rect.width / 2, rect.top + rect.height / 2, this.view.k * factor);
    },

    setView(x, y, k = this.view.k) {
        this.viewTouched = true;
        // Barem dio dvorane uvijek ostaje u vidljivom području.
        const { clientWidth: w, clientHeight: h } = this.$refs.viewport;
        const margin = 80;
        this.view = {
            k,
            x: clamp(x, margin - this.hall.width * k, w - margin),
            y: clamp(y, margin - this.hall.height * k, h - margin),
        };
    },

    wheel(event) {
        event.preventDefault();
        const step = event.deltaMode === 1 ? event.deltaY * 16 : event.deltaY;
        this.zoomAt(event.clientX, event.clientY, this.view.k * Math.exp(-clamp(step, -120, 120) * 0.0022));
    },

    // ---------- Geste ----------

    viewportDown(event) {
        if (event.button !== 0 || event.target.closest('.sp-empty')) return;
        this.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

        if (this.pointers.size === 2) {
            this.cancelGesture();
            this.startPinch();
            return;
        }
        if (this.gesture) return;

        const element = event.target.closest('[data-table-id]');
        const table = element && this.tableById(Number(element.dataset.tableId));
        const base = { id: event.pointerId, startX: event.clientX, startY: event.clientY, moved: false };

        this.gesture = table
            ? { ...base, type: 'table', table, from: { x: table.position_x, y: table.position_y } }
            : { ...base, type: 'pan', from: { x: this.view.x, y: this.view.y } };
    },

    startPinch() {
        const [a, b] = [...this.pointers.values()];
        this.gesture = {
            type: 'pinch',
            distance: Math.hypot(a.x - b.x, a.y - b.y) || 1,
            k: this.view.k,
            midX: (a.x + b.x) / 2,
            midY: (a.y + b.y) / 2,
        };
    },

    cancelGesture() {
        const g = this.gesture;
        if (g?.type === 'table') {
            g.table.position_x = g.from.x;
            g.table.position_y = g.from.y;
        }
        this.gesture = null;
        this.movingId = null;
        this.endGuestDrag();
    },

    guestDown(event, guest) {
        if (event.button !== 0 || this.gesture || event.target.closest('.sp-remove')) return;
        // Prstom se povlači za ručicu, da se popis i dalje može normalno skrolati.
        if (event.pointerType !== 'mouse' && !event.target.closest('.sp-handle')) return;
        this.gesture = { type: 'guest', id: event.pointerId, guest, startX: event.clientX, startY: event.clientY, moved: false };
    },

    drawerDown(event) {
        if (this.gesture) return;
        this.gesture = { type: 'drawer', id: event.pointerId, startX: event.clientX, startY: event.clientY, moved: false };
    },

    drawerClick(event) {
        if (this.drawerSwiped) {
            this.drawerSwiped = false;
            return;
        }
        this.drawerOpen = !this.drawerOpen;
    },

    pointerMove(event) {
        if (this.pointers.has(event.pointerId)) this.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        const g = this.gesture;
        if (!g) return;

        if (g.type === 'pinch') {
            if (this.pointers.size < 2) return;
            const [a, b] = [...this.pointers.values()];
            const midX = (a.x + b.x) / 2;
            const midY = (a.y + b.y) / 2;
            this.setView(this.view.x + midX - g.midX, this.view.y + midY - g.midY);
            this.zoomAt(midX, midY, (g.k * Math.hypot(a.x - b.x, a.y - b.y)) / g.distance);
            g.midX = midX;
            g.midY = midY;
            return;
        }

        if (g.id !== event.pointerId) return;
        const dx = event.clientX - g.startX;
        const dy = event.clientY - g.startY;
        if (!g.moved && Math.hypot(dx, dy) < DRAG_THRESHOLD) return;
        g.moved = true;

        if (g.type === 'pan') this.setView(g.from.x + dx, g.from.y + dy);
        if (g.type === 'table') {
            this.movingId = g.table.id;
            this.place(g.table, g.from.x * this.hall.width + dx / this.view.k, g.from.y * this.hall.height + dy / this.view.k);
        }
        if (g.type === 'guest') this.moveGuest(event);
    },

    pointerUp(event, cancelled = false) {
        this.pointers.delete(event.pointerId);
        const g = this.gesture;
        if (!g) return;

        if (g.type === 'pinch') {
            if (this.pointers.size < 2) this.gesture = null;
            return;
        }
        if (g.id !== event.pointerId) return;
        if (cancelled) return this.cancelGesture();

        this.gesture = null;
        this.movingId = null;

        if (g.type === 'table') {
            if (!g.moved) this.select(g.table.id);
            else this.savePosition(g.table, g.from);
        }
        if (g.type === 'pan' && !g.moved) this.select(null);
        if (g.type === 'drawer' && g.moved) {
            this.drawerOpen = event.clientY < g.startY;
            this.drawerSwiped = true;
            setTimeout(() => (this.drawerSwiped = false), 60);
        }
        if (g.type === 'guest' && g.moved) {
            const { overTable, overList } = this.drag ?? {};
            this.endGuestDrag();
            this.swallowClick();
            if (overTable) this.assign(g.guest, overTable);
            else if (overList && g.guest.table_id) this.assign(g.guest, null);
        }
    },

    /** Nakon povlačenja mišem preglednik šalje i klik, koji bi otvorio izbornik stola. */
    swallowClick() {
        const stop = (e) => {
            e.stopPropagation();
            e.preventDefault();
        };
        window.addEventListener('click', stop, { capture: true, once: true });
        setTimeout(() => window.removeEventListener('click', stop, { capture: true }), 50);
    },

    // ---------- Povlačenje gosta ----------

    moveGuest(event) {
        this.drag ??= { guest: this.gesture.guest, overTable: null, overList: false };
        this.$refs.ghost.style.transform = `translate(${event.clientX + 12}px, ${event.clientY - 46}px)`;
        this.dragPoint = { x: event.clientX, y: event.clientY };
        this.hitTest();
        this.edgePan ??= requestAnimationFrame(() => this.panAtEdge());
    },

    hitTest() {
        const target = document.elementFromPoint(this.dragPoint.x, this.dragPoint.y);
        const table = target?.closest('[data-table-id]');
        this.drag.overTable = table ? Number(table.dataset.tableId) : null;
        this.drag.overList = !table && !!target?.closest('[data-unassign]') && !!this.drag.guest.table_id;
    },

    /** Uz rub dvorane prikaz se sam pomiče, pa se može doći i do stola izvan ekrana. */
    panAtEdge() {
        this.edgePan = null;
        if (!this.drag) return;
        const rect = this.$refs.viewport.getBoundingClientRect();
        const { x, y } = this.dragPoint;

        if (x > rect.left && x < rect.right && y > rect.top && y < rect.bottom) {
            // Samo prema dijelu dvorane koji je skriven; iznad stola prikaz miruje.
            const speed = (near, far, start, end) => (near < 36 && start < 0 ? 8 : far < 36 && end > 0 ? -8 : 0);
            const { x: vx, y: vy, k } = this.view;
            const still = this.drag.overTable;
            const dx = still ? 0 : speed(x - rect.left, rect.right - x, vx, vx + this.hall.width * k - rect.width);
            const dy = still ? 0 : speed(y - rect.top, rect.bottom - y, vy, vy + this.hall.height * k - rect.height);
            if (dx || dy) {
                this.setView(this.view.x + dx, this.view.y + dy);
                this.$nextTick(() => this.drag && this.hitTest());
            }
        }
        this.edgePan = requestAnimationFrame(() => this.panAtEdge());
    },

    endGuestDrag() {
        this.drag = null;
        cancelAnimationFrame(this.edgePan);
        this.edgePan = null;
    },

    // ---------- Raspored gostiju ----------

    async assign(guest, tableId, { record = true, force = false } = {}) {
        // Popis se u međuvremenu mogao osvježiti s poslužitelja.
        const live = () => this.guests.find((g) => g.id === guest.id);
        const current = live();
        if (!current) return false;
        tableId = this.liveId(tableId);
        const previous = current.table_id;
        if (previous === tableId) return true;

        const table = this.tableById(tableId);
        if (table && !force && this.seated(table) >= table.capacity) {
            force = await this.ask(`Stol ${table.number} je pun (${this.seated(table)}/${table.capacity}). Želite li ipak dodati gosta?`, 'Dodaj gosta');
            if (!force) return false;
        }

        current.table_id = tableId;

        try {
            await this.save('PUT', `/guests/${guest.id}`, { table_id: tableId, allow_over_capacity: force });
        } catch (error) {
            if (live()) live().table_id = previous;

            if (error.code === 'over_capacity') {
                await this.load().catch(() => {});
                return (await this.ask(error.message, 'Dodaj gosta')) && this.assign(guest, tableId, { record, force: true });
            }
            this.failed(error);
            return false;
        }

        if (record) {
            const name = `${guest.first_name} ${guest.last_name}`;
            this.remember(tableId ? `${name} za stol ${table?.number}` : `${name} maknut sa stola`, () => this.assign(guest, previous, { record: false, force: true }));
        }
        return true;
    },

    chooseTable(guest) {
        this.picker = { guest };
        this.$refs.picker.showModal();
    },

    chooseGuest(table) {
        this.query = '';
        this.picker = { table };
        this.$refs.picker.showModal();
    },

    pick(tableId) {
        const { guest } = this.picker;
        this.$refs.picker.close();
        this.assign(guest, tableId);
    },

    // ---------- Stolovi ----------

    select(id) {
        this.selectedId = id;
        this.query = '';
        if (id) this.drawerOpen = true;
    },

    place(table, x, y) {
        const { w, h } = this.size(table);
        const snap = (v) => (this.snap ? Math.round(v / GRID) * GRID : v);
        const round = (v) => Math.round(v * 1e5) / 1e5;
        table.position_x = round(clamp(snap(x), w / 2, this.hall.width - w / 2) / this.hall.width);
        table.position_y = round(clamp(snap(y), h / 2, this.hall.height - h / 2) / this.hall.height);
    },

    savePosition(table, from) {
        if (table.position_x === from.x && table.position_y === from.y) return;
        this.update(table, { position_x: table.position_x, position_y: table.position_y }, { position_x: from.x, position_y: from.y }, `premještanje stola ${table.number}`);
    },

    /** Pomicanje strelicama: uzastopni pritisci spremaju se kao jedna radnja. */
    nudge(table, dx, dy) {
        const entry = (this.nudges[table.id] ??= { from: { x: table.position_x, y: table.position_y } });
        this.place(table, table.position_x * this.hall.width + dx * GRID, table.position_y * this.hall.height + dy * GRID);
        clearTimeout(entry.timer);
        entry.timer = setTimeout(() => {
            delete this.nudges[table.id];
            this.savePosition(table, entry.from);
        }, 500);
    },

    async update(table, changes, previous, label, { record = true, force = false } = {}) {
        const id = this.liveId(table.id);
        const apply = (values) => {
            const live = this.tableById(id);
            if (live) Object.assign(live, values);
        };
        apply(changes);

        try {
            await this.save('PATCH', `/tables/${id}`, { ...changes, allow_over_capacity: force });
        } catch (error) {
            apply(previous);
            if (error.code === 'over_capacity') {
                return (await this.ask(error.message, 'Spremi kapacitet')) && this.update(table, changes, previous, label, { record, force: true });
            }
            this.failed(error);
            return false;
        }

        if (record) this.remember(label, () => this.update(table, previous, changes, label, { record: false, force: true }));
        return true;
    },

    async edit(event, field) {
        const table = this.selected();
        const input = event.target;
        let value = input.value.trim();

        if (field === 'number' || field === 'capacity') {
            value = Number(value);
            const max = field === 'number' ? 999 : this.maxCapacity;
            if (!Number.isInteger(value) || value < 1 || value > max) {
                this.notify(`Upišite cijeli broj od 1 do ${max}.`);
                input.value = table[field];
                return;
            }
        }
        if (field === 'name') value = value || null;
        if (value === table[field]) return;

        const labels = { number: 'promjena broja stola', capacity: 'promjena kapaciteta', name: 'promjena naziva', shape: 'promjena oblika' };
        const saved = await this.update(table, { [field]: value }, { [field]: table[field] }, `${labels[field]} ${table.number}`);
        if (!saved && input.isConnected) input.value = this.tableById(table.id)?.[field] ?? '';
    },

    rotate(degrees) {
        const table = this.selected();
        const rotation = (table.rotation + degrees + 360) % 360;
        this.update(table, { rotation }, { rotation: table.rotation }, `rotacija stola ${table.number}`);
    },

    async addTable() {
        try {
            const { table } = await this.save('POST', '/tables', {});
            this.tables.push(table);
            this.select(table.id);
            this.remember(`dodavanje stola ${table.number}`, async () => {
                await this.save('DELETE', `/tables/${this.liveId(table.id)}`);
                await this.load();
            });
        } catch (error) {
            this.failed(error);
        }
    },

    async removeTable(table) {
        const guestIds = this.guestsAt(table.id).map((g) => g.id);
        const text = guestIds.length
            ? `Obrisati stol ${table.number}? Gosti (${guestIds.length}) vraćaju se među neraspoređene.`
            : `Obrisati stol ${table.number}?`;
        if (!(await this.ask(text, 'Obriši stol'))) return;

        const { id, ...copy } = { ...table };
        try {
            await this.save('DELETE', `/tables/${id}`);
        } catch (error) {
            return this.failed(error);
        }

        this.selectedId = null;
        this.tables = this.tables.filter((t) => t.id !== id);
        this.guests.forEach((g) => g.table_id === id && (g.table_id = null));
        this.remember(`brisanje stola ${table.number}`, async () => {
            const { table: restored } = await this.save('POST', '/tables', { ...copy, guest_ids: guestIds });
            this.renewed[id] = restored.id;
            await this.load();
        });
    },

    // ---------- Poništavanje i potvrde ----------

    remember(label, undo) {
        this.history.push({ label, undo });
        if (this.history.length > 50) this.history.shift();
    },

    /** Vraćeni stol dobiva novi ID; starije radnje iz povijesti moraju ga i dalje pronaći. */
    liveId(id) {
        while (id in this.renewed) id = this.renewed[id];
        return id;
    },

    async undo() {
        if (!this.history.length || this.undoing) return;
        this.undoing = true;
        const action = this.history.pop();

        try {
            await action.undo();
        } catch (error) {
            this.failed(error);
        } finally {
            this.undoing = false;
        }
    },

    shortcut(event) {
        if ((event.ctrlKey || event.metaKey) && !event.shiftKey && event.key.toLowerCase() === 'z' && !event.target.closest('input, select, textarea, dialog')) {
            event.preventDefault();
            this.undo();
        }
        if (event.key === 'Escape' && this.gesture) this.cancelGesture();
    },

    ask(text, yes) {
        return new Promise((resolve) => {
            this.question = { text, yes, resolve };
            this.$refs.confirm.showModal();
        });
    },

    answer(value) {
        const question = this.question;
        if (!question) return;
        this.question = null;
        this.$refs.confirm.close();
        question.resolve(value);
    },
});

const register = () => window.Alpine.data('seatingPlan', seatingPlan);
window.Alpine ? register() : document.addEventListener('alpine:init', register);
