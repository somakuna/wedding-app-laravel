<?php

/*
| Zadane vrijednosti pozivnice. Sve se može promijeniti u administraciji
| (Postavke); vrijednosti iz baze imaju prednost pred ovima.
*/

return [
    'defaults' => [
        'person_one' => 'Lara',
        'person_two' => 'Antonio',
        'wedding_date' => '2027-05-15',

        'photo' => null,
        'photo_side' => 'left',
        'photo_focus_x' => 60,
        'photo_focus_y' => 45,
        'og_image' => null,

        'palette' => 'bordo',
        'palette_custom' => ['primary' => '#6b1f2e', 'dark' => '#45121d', 'background' => '#faf5ec', 'accent' => '#7c8769', 'text' => '#3a2a2a'],
        'flower' => 'kale',
        'flower_tone' => 'bordo',

        'hero_button' => 'Potvrdi dolazak',
        'rsvp_deadline' => '2027-04-20',
        'rsvp_text' => 'Molimo potvrdite dolazak do {rok}',
        'room_question' => 'Trebate li sobu u Hotelu Kalnik?',
        'decline_text' => 'Žao nam je što nećete moći doći. Hvala vam što ste nam javili!',
        'success_text' => 'Hvala vam! Vaš je odgovor zaprimljen i radujemo se zajedničkom slavlju.',
        'closed_text' => 'Rok za potvrdu dolaska je prošao. Za sve dogovore slobodno nas nazovite.',
        'privacy_text' => 'Podatke koje unesete koristimo samo za organizaciju vjenčanja: popis gostiju, raspored sjedenja i smještaj. Za ispravak ili brisanje podataka javite nam se telefonom.',
        'closing_text' => 'Jedva čekamo da zajedno nazdravimo ljubavi!',

        'schedule' => [
            ['time' => '15:30', 'title' => 'Okupljanje', 'location' => 'Atrij Likovne galerije, Nemčićev trg 6, Križevci', 'map_url' => null],
            ['time' => '17:00', 'title' => 'Obred vjenčanja', 'location' => 'Atrij Likovne galerije, Nemčićev trg 6, Križevci', 'map_url' => null],
            ['time' => '19:30', 'title' => 'Proslava i večera', 'location' => 'Hotel Kalnik, Trg sv. Florijana 15, Križevci', 'map_url' => null],
        ],
        'contacts' => [
            ['name' => 'Lara', 'phone' => '091 970 1107'],
            ['name' => 'Antonio', 'phone' => '098 197 1153'],
        ],

        'default_table_capacity' => 8,
    ],

    'palettes' => [
        'bordo' => ['label' => 'Bordo i krem', 'colors' => ['primary' => '#6b1f2e', 'dark' => '#45121d', 'background' => '#faf5ec', 'background_dark' => '#efe5d5', 'accent' => '#7c8769', 'accent_dark' => '#566043', 'text' => '#3a2a2a']],
        'ruzicasta' => ['label' => 'Prašnjavo ružičasta', 'colors' => ['primary' => '#8c4a57', 'dark' => '#57303a', 'background' => '#fbf5f2', 'accent' => '#b08d86', 'text' => '#3f2e30']],
        'kadulja' => ['label' => 'Maslinasto zelena', 'colors' => ['primary' => '#4c5b3d', 'dark' => '#2e3926', 'background' => '#faf7ef', 'accent' => '#a78f63', 'text' => '#30332a']],
        'plava' => ['label' => 'Ponoćno plava', 'colors' => ['primary' => '#27405f', 'dark' => '#17273d', 'background' => '#f8f6f1', 'accent' => '#8b97a5', 'text' => '#2a313a']],
        'terakota' => ['label' => 'Terakota', 'colors' => ['primary' => '#92442a', 'dark' => '#5a2818', 'background' => '#fbf5ec', 'accent' => '#8b8c67', 'text' => '#3c2b25']],
        'sljiva' => ['label' => 'Šljiva', 'colors' => ['primary' => '#5b2f56', 'dark' => '#391c37', 'background' => '#f9f5f4', 'accent' => '#948aa0', 'text' => '#352a35']],
    ],

    // Datoteke su u public/cvijece; izrađuje ih tools/flowers/build.mjs.
    'flowers' => [
        'kale' => ['label' => 'Kale', 'tones' => ['bordo', 'ruzicasta', 'breskva', 'bijela']],
        'ruze' => ['label' => 'Ruže', 'tones' => ['bordo', 'ruzicasta', 'breskva', 'bijela']],
        'bozuri' => ['label' => 'Božuri', 'tones' => ['bordo', 'ruzicasta', 'breskva', 'bijela']],
        'ljiljani' => ['label' => 'Ljiljani', 'tones' => ['bordo', 'ruzicasta', 'breskva', 'bijela']],
        'jasmin' => ['label' => 'Jasmin', 'tones' => ['bijela']],
    ],
    'flower_tones' => ['bordo' => 'Bordo', 'ruzicasta' => 'Ružičasta', 'breskva' => 'Breskva', 'bijela' => 'Bijela'],

    'max_guests_per_rsvp' => 15,
    'max_tables' => 60,
    'max_table_capacity' => 30,

    // Logičke dimenzije dvorane; pozicije stolova spremaju se kao udio (0-1).
    'hall' => ['width' => 1600, 'height' => 1000],
];
