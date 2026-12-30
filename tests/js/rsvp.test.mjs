import assert from 'node:assert/strict';
import test from 'node:test';
import rsvpForm from '../../resources/js/rsvp.js';

/** Obrazac čiji prvi zahtjev stigne do poslužitelja, ali se odgovor izgubi. */
function formWithLostResponse(t) {
    const sent = [];
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        sent.push(JSON.parse(options.body));
        if (sent.length === 1) throw new TypeError('Veza je prekinuta');
        return { ok: true, status: 201, json: async () => ({ message: 'Hvala' }) };
    });

    const form = Object.assign(rsvpForm({ url: '/', tokenUrl: '/', csrf: 'x', maxGuests: 15 }), { $nextTick() {}, $refs: {} });
    form.reset();
    Object.assign(form, { attending: 'da', contact: { first: 'Ana', last: 'Anić' }, needsRoom: 'ne' });
    form.syncContact();

    return { form, sent };
}

test('ponovno slanje nepromijenjenog odgovora zadržava token', async (t) => {
    const { form, sent } = formWithLostResponse(t);
    await form.send();
    assert.equal(form.step, 'form');
    await form.send();
    assert.equal(form.step, 'done');
    assert.equal(sent[1].submission_token, sent[0].submission_token);
});

test('ispravljen odgovor nakon prekida šalje se kao novi', async (t) => {
    const { form, sent } = formWithLostResponse(t);
    await form.send();
    form.guests.push({ id: 99, first: 'Ivo', last: 'Anić', linked: false });
    await form.send();
    assert.equal(sent[1].guests.length, 2);
    assert.notEqual(sent[1].submission_token, sent[0].submission_token);
});
