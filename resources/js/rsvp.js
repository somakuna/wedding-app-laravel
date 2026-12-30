const NAME = /^[\p{L}\p{M}][\p{L}\p{M} .'’-]*$/u;
const NAME_MESSAGE = 'Ime i prezime mogu sadržavati samo slova, razmak, crticu i apostrof.';

// crypto.randomUUID postoji samo na HTTPS-u, a stranica se testira i preko lokalne mreže.
function uuid() {
    const b = crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const h = Array.from(b, (x) => x.toString(16).padStart(2, '0')).join('');
    return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
}

const clean = (value) => String(value ?? '').trim().replace(/\s+/g, ' ');

export default (config) => ({
    maxGuests: config.maxGuests,
    csrf: config.csrf,
    step: 'form', // form | summary | done | closed
    sending: false,
    message: '',
    formError: '',
    errors: {},
    nextId: 1,

    init() {
        this.reset();
        this.$watch('contact', () => this.syncContact());
        this.$watch('guests.length', () => {
            if (this.roomGuests > this.guests.length) this.roomGuests = this.guests.length || 1;
        });
    },

    reset() {
        this.token = uuid();
        this.attempted = null;
        this.step = 'form';
        this.errors = {};
        this.formError = '';
        this.message = '';
        this.attending = null;
        this.contact = { first: '', last: '' };
        this.guests = [this.newGuest(true)];
        this.needsRoom = null;
        this.roomGuests = 1;
        this.trap = '';
    },

    open() {
        this.$refs.dialog.showModal();
        this.$refs.scroll.scrollTop = 0;
    },

    close() {
        this.$refs.dialog.close();
    },

    newGuest(linked = false) {
        return { id: this.nextId++, first: '', last: '', linked };
    },

    /** Prvi gost prati ime osobe koja ispunjava dok ga se ručno ne promijeni. */
    syncContact() {
        const guest = this.guests.find((g) => g.linked);
        if (guest) {
            guest.first = this.contact.first;
            guest.last = this.contact.last;
        }
    },

    addGuest() {
        if (this.guests.length >= this.maxGuests) return;
        const guest = this.newGuest();
        this.guests.push(guest);
        delete this.errors.guests;
        this.$nextTick(() => document.getElementById(`guest-${guest.id}-first`)?.focus());
    },

    removeGuest(id) {
        this.guests = this.guests.filter((g) => g.id !== id);
        this.errors = Object.fromEntries(Object.entries(this.errors).filter(([key]) => !key.startsWith('guest')));
        this.$nextTick(() => this.$refs.addGuest?.focus());
    },

    chooseRoom() {
        this.roomGuests = Math.max(1, this.guests.length);
        delete this.errors.needs_room;
    },

    nameError(value, emptyMessage) {
        const name = clean(value);
        if (!name) return emptyMessage;
        if (name.length > 80) return 'Unos je predugačak.';
        return NAME.test(name) ? null : NAME_MESSAGE;
    },

    validate() {
        const errors = {};
        const check = (key, error) => error && (errors[key] = error);

        if (this.attending === null) errors.attending = 'Odaberite dolazite li na vjenčanje.';
        check('contact_first_name', this.nameError(this.contact.first, 'Upišite svoje ime.'));
        check('contact_last_name', this.nameError(this.contact.last, 'Upišite svoje prezime.'));

        if (this.attending === 'da') {
            if (!this.guests.length) errors.guests = 'Dodajte barem jednu osobu.';
            this.guests.forEach((guest) => {
                check(`guest-${guest.id}-first`, this.nameError(guest.first, 'Upišite ime osobe.'));
                check(`guest-${guest.id}-last`, this.nameError(guest.last, 'Upišite prezime osobe.'));
            });

            if (this.needsRoom === null) errors.needs_room = 'Odaberite trebate li sobu.';
            if (this.needsRoom === 'da') {
                const count = Number(this.roomGuests);
                if (!Number.isInteger(count) || count < 1) errors.room_guests = 'Upišite za koliko osoba trebate sobu.';
                else if (count > this.guests.length) {
                    errors.room_guests = `Broj osoba za sobu ne može biti veći od broja prijavljenih gostiju (${this.guests.length}).`;
                }
            }
        }

        this.errors = errors;
        return !Object.keys(errors).length;
    },

    focusFirstError() {
        this.$nextTick(() => {
            const field = this.$refs.dialog.querySelector('[aria-invalid="true"]');
            field?.focus({ preventScroll: true });
            field?.scrollIntoView({ block: 'center' });
        });
    },

    showStep(step) {
        this.step = step;
        this.$nextTick(() => {
            this.$refs.scroll.scrollTop = 0;
            this.$refs[`${step}Title`]?.focus({ preventScroll: true });
        });
    },

    review() {
        this.formError = '';
        this.validate() ? this.showStep('summary') : this.focusFirstError();
    },

    payload() {
        const attending = this.attending === 'da';
        const data = {
            submission_token: this.token,
            attending,
            contact_first_name: clean(this.contact.first),
            contact_last_name: clean(this.contact.last),
            web_adresa: this.trap,
        };

        if (attending) {
            data.guests = this.guests.map((g) => ({ first_name: clean(g.first), last_name: clean(g.last) }));
            data.needs_room = this.needsRoom === 'da';
            if (data.needs_room) data.room_guests = Number(this.roomGuests);
        }

        return data;
    },

    post() {
        return fetch(config.url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf },
            body: JSON.stringify(this.payload()),
        });
    },

    async send() {
        if (this.sending) return;
        this.sending = true;
        this.formError = '';

        // Ako je prvi pokušaj zapeo pa je odgovor ispravljen, to je novi odgovor: sa starim bi se
        // tokenom ispravak tiho izgubio. Nepromijenjen odgovor zadržava token i ne sprema se dvaput.
        const content = JSON.stringify({ ...this.payload(), submission_token: null });
        if (this.attempted !== null && this.attempted !== content) this.token = uuid();
        this.attempted = content;

        try {
            let response = await this.post();

            if (response.status === 419) {
                const fresh = await fetch(config.tokenUrl, { credentials: 'same-origin', cache: 'no-store' });
                this.csrf = (await fresh.json()).token;
                response = await this.post();
            }

            const body = await response.json().catch(() => ({}));

            if (response.ok) {
                this.message = body.message;
                this.showStep('done');
            } else if (response.status === 403 && body.code === 'closed') {
                this.message = body.message;
                this.showStep('closed');
            } else if (response.status === 422) {
                this.serverErrors(body.errors ?? {});
            } else {
                this.formError = response.status === 429 && body.message ? body.message : 'Slanje trenutačno nije uspjelo. Pokušajte ponovno za koji trenutak.';
            }
        } catch {
            this.formError = 'Nema veze s poslužiteljem. Provjerite internet i pokušajte ponovno. Odgovor se neće poslati dvaput.';
        } finally {
            this.sending = false;
        }
    },

    serverErrors(errors) {
        this.errors = Object.fromEntries(
            Object.entries(errors).map(([key, messages]) => {
                const match = key.match(/^guests\.(\d+)\.(first|last)_name$/);
                return [match ? `guest-${this.guests[match[1]]?.id}-${match[2]}` : key, messages[0]];
            }),
        );
        this.showStep('form');
        this.formError = 'Provjerite označena polja.';
        this.focusFirstError();
    },
});
