<dialog x-ref="dialog" aria-labelledby="rsvp-title"
        class="m-0 h-dvh overflow-hidden max-h-none w-screen max-w-none flex-col bg-krem text-tekst open:flex sm:m-auto sm:h-auto sm:max-h-[min(92dvh,56rem)] sm:w-[min(42rem,92vw)] sm:rounded-xs">
    <div class="flex shrink-0 items-center justify-between border-b border-zelena/50 py-2 pr-2 pl-5 sm:pl-8">
        <p id="rsvp-title" class="text-2xl text-bordo">Potvrda dolaska</p>
        <button type="button" class="flex size-12 cursor-pointer items-center justify-center text-bordo" x-on:click="close()" aria-label="Zatvori obrazac">
            <svg viewBox="0 0 24 24" class="size-7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>
        </button>
    </div>

    <div x-ref="scroll" class="relative min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pt-6 pb-[max(2rem,env(safe-area-inset-bottom))] sm:px-8">
        {{-- 1. Unos --}}
        <form x-show="step === 'form'" x-on:submit.prevent="review()" novalidate class="space-y-8">
            <h3 x-ref="formTitle" tabindex="-1" class="sr-only">Unos podataka</h3>
            <p x-show="formError" x-text="formError" x-cloak role="alert" class="field-error"></p>

            <fieldset>
                <legend class="mb-3 text-xl font-medium">Dolazite li na vjenčanje?</legend>
                <div class="grid grid-cols-2 gap-3">
                    <label class="choice"><input type="radio" name="attending" value="da" x-model="attending" x-on:change="delete errors.attending" x-bind:aria-invalid="!!errors.attending" aria-describedby="error-attending"> Da</label>
                    <label class="choice"><input type="radio" name="attending" value="ne" x-model="attending" x-on:change="delete errors.attending" aria-describedby="error-attending"> Ne</label>
                </div>
                <p id="error-attending" x-show="errors.attending" x-text="errors.attending" class="field-error" x-cloak></p>
            </fieldset>

            <fieldset>
                <legend class="mb-3 text-xl font-medium">Vaše ime i prezime</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['first' => ['Ime', 'given-name', 'contact_first_name'], 'last' => ['Prezime', 'family-name', 'contact_last_name']] as $part => [$label, $autocomplete, $key])
                        <div>
                            <label class="field-label" for="{{ $key }}">{{ $label }}</label>
                            <input id="{{ $key }}" class="field" type="text" autocomplete="{{ $autocomplete }}" maxlength="80" required
                                   x-model="contact.{{ $part }}" x-on:input="delete errors.{{ $key }}"
                                   x-bind:aria-invalid="!!errors.{{ $key }}" aria-describedby="error-{{ $key }}">
                            <p id="error-{{ $key }}" x-show="errors.{{ $key }}" x-text="errors.{{ $key }}" class="field-error" x-cloak></p>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <p x-show="attending === 'ne'" x-cloak role="status" class="border-l-2 border-zelena py-1 pl-4 text-xl">{{ $settings->get('decline_text') }}</p>

            <div x-show="attending === 'da'" x-cloak class="space-y-8">
                <fieldset>
                    <legend class="mb-3 text-xl font-medium">Tko dolazi?</legend>
                    <ul class="space-y-5">
                        <template x-for="(guest, index) in guests" x-bind:key="guest.id">
                            <li class="border-t border-zelena/50 pt-3">
                                <div class="flex min-h-11 items-center justify-between">
                                    <span class="font-medium text-zelena-dark" x-text="`${index + 1}. osoba`"></span>
                                    <button type="button" class="link min-h-11 cursor-pointer px-2" x-on:click="removeGuest(guest.id)"
                                            x-bind:aria-label="`Ukloni osobu: ${guest.first} ${guest.last}`.trim()">Ukloni</button>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    @foreach (['first' => 'Ime', 'last' => 'Prezime'] as $part => $label)
                                        <div>
                                            <label class="field-label" x-bind:for="`guest-${guest.id}-{{ $part }}`">{{ $label }}</label>
                                            <input class="field" type="text" autocomplete="off" maxlength="80" required
                                                   x-bind:id="`guest-${guest.id}-{{ $part }}`" x-model="guest.{{ $part }}"
                                                   x-on:input="guest.linked = false; delete errors[`guest-${guest.id}-{{ $part }}`]"
                                                   x-bind:aria-invalid="!!errors[`guest-${guest.id}-{{ $part }}`]"
                                                   x-bind:aria-describedby="`error-guest-${guest.id}-{{ $part }}`">
                                            <p class="field-error" x-bind:id="`error-guest-${guest.id}-{{ $part }}`"
                                               x-show="errors[`guest-${guest.id}-{{ $part }}`]" x-text="errors[`guest-${guest.id}-{{ $part }}`]"></p>
                                        </div>
                                    @endforeach
                                </div>
                            </li>
                        </template>
                    </ul>
                    <button type="button" x-ref="addGuest" class="btn-line mt-5 w-full" x-on:click="addGuest()" x-show="guests.length < maxGuests"
                            x-bind:aria-invalid="!!errors.guests" aria-describedby="error-guests">+ Dodaj osobu</button>
                    <p id="error-guests" x-show="errors.guests" x-text="errors.guests" class="field-error" x-cloak></p>
                </fieldset>

                <fieldset>
                    <legend class="mb-3 text-xl font-medium">{{ $settings->get('room_question') }}</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="choice"><input type="radio" name="needs_room" value="da" x-model="needsRoom" x-on:change="chooseRoom()" x-bind:aria-invalid="!!errors.needs_room" aria-describedby="error-needs_room"> Da</label>
                        <label class="choice"><input type="radio" name="needs_room" value="ne" x-model="needsRoom" x-on:change="delete errors.needs_room" aria-describedby="error-needs_room"> Ne</label>
                    </div>
                    <p id="error-needs_room" x-show="errors.needs_room" x-text="errors.needs_room" class="field-error" x-cloak></p>

                    <div x-show="needsRoom === 'da'" x-cloak class="mt-5">
                        <label class="field-label" for="room_guests">Za koliko osoba?</label>
                        <input id="room_guests" class="field max-w-32" type="number" inputmode="numeric" min="1" x-bind:max="guests.length" step="1"
                               x-model="roomGuests" x-on:input="delete errors.room_guests"
                               x-bind:aria-invalid="!!errors.room_guests" aria-describedby="error-room_guests">
                        <p id="error-room_guests" x-show="errors.room_guests" x-text="errors.room_guests" class="field-error" x-cloak></p>
                    </div>
                </fieldset>
            </div>

            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="web_adresa">Ovo polje ostavite prazno</label>
                <input id="web_adresa" type="text" tabindex="-1" autocomplete="off" x-model="trap">
            </div>

            <button type="submit" class="btn-bordo w-full">Pregledaj odgovor</button>
            <p class="text-base">{{ $settings->get('privacy_text') }}</p>
        </form>

        {{-- 2. Sažetak --}}
        <div x-show="step === 'summary'" x-cloak>
            <h3 x-ref="summaryTitle" tabindex="-1" class="text-3xl text-bordo outline-none">Je li sve točno?</h3>
            <dl class="mt-6 divide-y divide-zelena/40 border-y border-zelena/40 [&_dd]:text-xl [&_div]:py-4 [&_dt]:text-base [&_dt]:text-zelena-dark">
                <div><dt>Odgovor</dt><dd x-text="attending === 'da' ? 'Dolazimo na vjenčanje' : 'Ne dolazimo na vjenčanje'"></dd></div>
                <div><dt>Obrazac ispunjava</dt><dd class="break-words" x-text="`${contact.first} ${contact.last}`"></dd></div>
                <template x-if="attending === 'da'">
                    <div>
                        <dt x-text="`Gosti (${guests.length})`"></dt>
                        <dd><ol class="list-inside list-decimal break-words"><template x-for="guest in guests" x-bind:key="guest.id"><li x-text="`${guest.first} ${guest.last}`"></li></template></ol></dd>
                    </div>
                </template>
                <template x-if="attending === 'da'">
                    <div><dt>Soba u hotelu</dt><dd x-text="needsRoom === 'da' ? `Da, broj osoba: ${roomGuests}` : 'Nije potrebna'"></dd></div>
                </template>
            </dl>
            <p x-show="formError" x-text="formError" role="alert" class="field-error mt-5"></p>
            <div class="mt-7 grid gap-3 sm:grid-cols-2">
                <button type="button" class="btn-line" x-on:click="showStep('form')" x-bind:disabled="sending">Ispravi</button>
                <button type="button" class="btn-bordo sm:order-last" x-on:click="send()" x-bind:disabled="sending" x-text="sending ? 'Slanje…' : 'Pošalji odgovor'">Pošalji odgovor</button>
            </div>
        </div>

        {{-- 3. Potvrda --}}
        <div x-show="step === 'done'" x-cloak class="py-6 text-center">
            <x-flowers shape="sprig" class="mx-auto w-64" />
            <h3 x-ref="doneTitle" tabindex="-1" class="mt-8 text-3xl text-bordo outline-none">Odgovor je poslan</h3>
            <p class="mx-auto mt-4 max-w-md text-xl text-balance" x-text="message"></p>
            <button type="button" class="btn-bordo mt-8" x-on:click="close()">Zatvori</button>
            <p class="mt-5"><button type="button" class="link min-h-11 cursor-pointer" x-on:click="reset()">Ispuni još jedan odgovor</button></p>
        </div>

        {{-- Rok je istekao dok je obrazac bio otvoren --}}
        <div x-show="step === 'closed'" x-cloak class="py-6 text-center">
            <h3 x-ref="closedTitle" tabindex="-1" class="text-3xl text-bordo outline-none">Prijave su zatvorene</h3>
            <p class="mx-auto mt-4 max-w-md text-xl text-balance" x-text="message"></p>
            <ul class="mt-8 space-y-3">
                @foreach ($contacts as $contact)
                    <li><a class="btn-line" href="{{ \App\Support\Settings::telUrl($contact['phone']) }}">{{ $contact['name'] }}: {{ $contact['phone'] }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
</dialog>
