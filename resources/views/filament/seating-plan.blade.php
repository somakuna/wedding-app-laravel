<x-filament-panels::page>
    @vite(['resources/css/seating.css', 'resources/js/seating.js'])

    <div wire:ignore x-data="seatingPlan(@js([
        'api' => url('/admin/plan-stolova/api'),
        'csrf' => csrf_token(),
        'hall' => config('wedding.hall'),
        'maxCapacity' => config('wedding.max_table_capacity'),
    ]))" class="sp" x-bind:class="{ 'is-dragging': drag, 'drawer-open': drawerOpen && !drag }"
        x-on:keydown.window="shortcut($event)">

        <header class="sp-bar">
            <h1>Plan stolova</h1>
            <p class="sp-status" role="status" x-text="statusText()"></p>
            <div class="sp-tools">
                <button type="button" class="sp-btn" x-on:click="undo()" x-bind:disabled="!history.length || undoing"
                        x-bind:title="history.length ? `Poništi: ${history.at(-1).label}` : 'Nema radnje za poništavanje'">Poništi</button>
                <button type="button" class="sp-btn" x-on:click="addTable()">Dodaj stol</button>
                <label class="sp-check"><input type="checkbox" x-model="snap"> Mreža</label>
                <span class="sp-zoom" role="group" aria-label="Zumiranje">
                    <button type="button" class="sp-btn sp-icon" x-on:click="zoomBy(1 / 1.25)" aria-label="Umanji">−</button>
                    <button type="button" class="sp-btn" x-on:click="fit()" title="Prikaži cijelu dvoranu"><span x-text="`${Math.round(view.k * 100)} %`"></span></button>
                    <button type="button" class="sp-btn sp-icon" x-on:click="zoomBy(1.25)" aria-label="Uvećaj">+</button>
                </span>
            </div>
        </header>

        <div class="sp-main">
            {{-- Dvorana --}}
            <div class="sp-viewport" x-ref="viewport" x-on:pointerdown="viewportDown($event)">
                <div class="sp-hall" x-bind:class="{ 'has-grid': snap }"
                     x-bind:style="`width:${hall.width}px;height:${hall.height}px;transform:translate(${view.x}px,${view.y}px) scale(${view.k});--k:${view.k}`">
                    <template x-for="table in tables" x-bind:key="table.id">
                        <button type="button" class="sp-table" x-bind:data-table-id="table.id" x-bind:style="tableStyle(table)"
                                x-bind:class="{ 'is-round': table.shape === 'round', 'is-full': seated(table) === table.capacity, 'is-over': seated(table) > table.capacity, 'is-selected': selectedId === table.id, 'is-target': drag?.overTable === table.id, 'is-moving': movingId === table.id }"
                                x-bind:aria-label="tableLabel(table)"
                                x-on:keydown.arrow-up.prevent="nudge(table, 0, -1)" x-on:keydown.arrow-down.prevent="nudge(table, 0, 1)"
                                x-on:keydown.arrow-left.prevent="nudge(table, -1, 0)" x-on:keydown.arrow-right.prevent="nudge(table, 1, 0)"
                                x-on:keydown.enter.prevent="select(table.id)" x-on:keydown.space.prevent="select(table.id)">
                            <template x-for="(seat, i) in seats(table)" x-bind:key="i">
                                <span class="sp-seat" x-bind:class="{ 'is-taken': seat.taken }" x-bind:style="`left:${seat.x}px;top:${seat.y}px`"></span>
                            </template>
                            <span class="sp-table-text" x-bind:style="`transform:rotate(${-table.rotation}deg)`">
                                <strong x-text="table.number"></strong>
                                <span x-text="`${seated(table)}/${table.capacity}`"></span>
                                <em x-show="seated(table) >= table.capacity" x-text="seated(table) > table.capacity ? 'Previše' : 'Pun'"></em>
                            </span>
                            <span class="sp-table-name" x-show="table.name" x-text="table.name" x-bind:style="`transform:translateX(-50%) rotate(${-table.rotation}deg)`"></span>
                        </button>
                    </template>
                </div>
                <div class="sp-empty" x-show="loaded && !tables.length" x-cloak>
                    <p>Dvorana je prazna. Dodajte stol ovdje ili odredite broj stolova u Postavkama.</p>
                    <button type="button" class="sp-btn sp-btn-main" x-on:click="addTable()">Dodaj stol</button>
                </div>
            </div>

            {{-- Neraspoređeni gosti ili odabrani stol; na mobitelu izvlačiva ploča --}}
            <aside class="sp-panel" x-ref="panel" x-bind:class="{ 'is-target': drag?.overList }" data-unassign aria-label="Gosti i stolovi">
                <button type="button" class="sp-grip" x-on:pointerdown="drawerDown($event)" x-on:click="drawerClick($event)" x-bind:aria-expanded="drawerOpen">
                    <span class="sp-grip-line" aria-hidden="true"></span>
                    <span x-text="drag?.guest?.table_id ? 'Ispustite ovdje za neraspoređene' : (selected() ? `Stol ${selected().number}` : `Neraspoređeni gosti (${unassigned().length})`)"></span>
                </button>

                <section x-show="!selected()" class="sp-list-pane">
                    <h2 class="sp-desktop">Neraspoređeni gosti (<span x-text="unassigned().length"></span>)</h2>
                    <label class="sp-search"><span class="sp-sr">Pretraži neraspoređene goste</span>
                        <input type="search" placeholder="Pretraži goste" x-model="query" autocomplete="off">
                    </label>
                    <ul class="sp-guests">
                        <template x-for="guest in filteredGuests()" x-bind:key="guest.id">
                            <li class="sp-guest" x-on:pointerdown="guestDown($event, guest)" x-bind:class="{ 'is-ghosted': drag?.guest?.id === guest.id }">
                                <button type="button" class="sp-guest-name" x-on:click="chooseTable(guest)" x-text="`${guest.last_name} ${guest.first_name}`" title="Dodirnite za odabir stola"></button>
                                <span class="sp-handle" aria-hidden="true" title="Povucite na stol"></span>
                            </li>
                        </template>
                    </ul>
                    <p class="sp-note" x-show="loaded && !unassigned().length">Svi gosti koji dolaze imaju svoje mjesto.</p>
                    <p class="sp-note" x-show="unassigned().length && !filteredGuests().length">Nema neraspoređenog gosta s tim imenom.</p>
                </section>

                <template x-if="selected()">
                    <section class="sp-detail-pane">
                        <div class="sp-detail-head">
                            <h2 x-text="`Stol ${selected().number}`"></h2>
                            <button type="button" class="sp-btn" x-on:click="select(null)">Natrag na goste</button>
                        </div>
                        <p class="sp-over" x-show="seated(selected()) > selected().capacity" x-text="`Za stolom je ${seated(selected()) - selected().capacity} previše.`"></p>
                        <ul class="sp-guests">
                            <template x-for="guest in guestsAt(selected().id)" x-bind:key="guest.id">
                                <li class="sp-guest" x-on:pointerdown="guestDown($event, guest)" x-bind:class="{ 'is-ghosted': drag?.guest?.id === guest.id }">
                                    <button type="button" class="sp-guest-name" x-on:click="chooseTable(guest)" x-text="`${guest.last_name} ${guest.first_name}`" title="Dodirnite za premještanje"></button>
                                    <button type="button" class="sp-remove" x-on:click="assign(guest, null)" x-bind:aria-label="`Makni sa stola: ${guest.first_name} ${guest.last_name}`">×</button>
                                    <span class="sp-handle" aria-hidden="true" title="Povucite na drugi stol"></span>
                                </li>
                            </template>
                        </ul>
                        <p class="sp-note" x-show="!guestsAt(selected().id).length">Za ovim stolom još nema gostiju.</p>
                        <button type="button" class="sp-btn sp-wide" x-on:click="chooseGuest(selected())" x-show="unassigned().length">Dodaj gosta za stol</button>

                        <div class="sp-form" x-bind:key="selected().id">
                            <label>Broj stola <input type="number" inputmode="numeric" min="1" max="999" x-bind:value="selected().number" x-on:change="edit($event, 'number')"></label>
                            <label>Kapacitet <input type="number" inputmode="numeric" min="1" x-bind:max="maxCapacity" x-bind:value="selected().capacity" x-on:change="edit($event, 'capacity')"></label>
                            <label class="sp-wide">Naziv <input type="text" maxlength="100" x-bind:value="selected().name ?? ''" x-on:change="edit($event, 'name')"></label>
                            <label>Oblik
                                <select x-on:change="edit($event, 'shape')">
                                    <option value="round" x-bind:selected="selected().shape === 'round'">Okrugli</option>
                                    <option value="rectangular" x-bind:selected="selected().shape === 'rectangular'">Pravokutni</option>
                                </select>
                            </label>
                            <div class="sp-field"><span id="sp-rotation">Rotacija</span>
                                <span class="sp-zoom" role="group" aria-labelledby="sp-rotation">
                                    <button type="button" class="sp-btn sp-icon" x-on:click="rotate(-15)" aria-label="Zakreni ulijevo">↺</button>
                                    <output x-text="`${selected().rotation}°`"></output>
                                    <button type="button" class="sp-btn sp-icon" x-on:click="rotate(15)" aria-label="Zakreni udesno">↻</button>
                                </span>
                            </div>
                        </div>
                        <button type="button" class="sp-btn sp-danger sp-wide" x-on:click="removeTable(selected())">Obriši stol</button>
                    </section>
                </template>
            </aside>
        </div>

        {{-- Gost koji se povlači --}}
        <div class="sp-ghost" x-show="drag" x-cloak x-ref="ghost" x-text="drag ? `${drag.guest.last_name} ${drag.guest.first_name}` : ''"></div>

        {{-- Izbornik stola ili gosta (alternativa povlačenju) --}}
        <dialog class="sp-dialog" x-ref="picker" x-on:close="picker = null" x-on:click.self="$el.close()" aria-labelledby="sp-picker-title">
            <template x-if="picker?.guest">
                <div>
                    <h2 id="sp-picker-title" x-text="`Odaberite stol: ${picker.guest.first_name} ${picker.guest.last_name}`"></h2>
                    <ul>
                        <li x-show="picker.guest.table_id"><button type="button" x-on:click="pick(null)"><span>Neraspoređeni</span></button></li>
                        <template x-for="table in tables" x-bind:key="table.id">
                            <li x-show="table.id !== picker.guest.table_id"><button type="button" x-on:click="pick(table.id)">
                                <span x-text="tableName(table)"></span>
                                <span x-bind:class="{ 'sp-over': seated(table) >= table.capacity }" x-text="`${seated(table)}/${table.capacity}${seated(table) >= table.capacity ? ' pun' : ''}`"></span>
                            </button></li>
                        </template>
                    </ul>
                    <p class="sp-note" x-show="!tables.length">Još nema stolova.</p>
                </div>
            </template>
            <template x-if="picker?.table">
                <div>
                    <h2 id="sp-picker-title" x-text="`Dodaj za stol ${picker.table.number} (${seated(picker.table)}/${picker.table.capacity})`"></h2>
                    <label class="sp-search"><span class="sp-sr">Pretraži goste</span><input type="search" placeholder="Pretraži goste" x-model="query" autocomplete="off"></label>
                    <ul>
                        <template x-for="guest in filteredGuests()" x-bind:key="guest.id">
                            <li><button type="button" x-on:click="assign(guest, picker.table.id)"><span x-text="`${guest.last_name} ${guest.first_name}`"></span></button></li>
                        </template>
                    </ul>
                    <p class="sp-note" x-show="!filteredGuests().length">Nema neraspoređenih gostiju za prikaz.</p>
                </div>
            </template>
            <button type="button" class="sp-btn sp-wide" x-on:click="$refs.picker.close()">Zatvori</button>
        </dialog>

        {{-- Potvrda --}}
        <dialog class="sp-dialog" x-ref="confirm" x-on:close="answer(false)" role="alertdialog" aria-labelledby="sp-confirm-text">
            <p id="sp-confirm-text" x-text="question?.text"></p>
            <div class="sp-dialog-actions">
                <button type="button" class="sp-btn" x-on:click="answer(false)">Odustani</button>
                <button type="button" class="sp-btn sp-btn-main" x-on:click="answer(true)" x-text="question?.yes"></button>
            </div>
        </dialog>
    </div>
</x-filament-panels::page>
