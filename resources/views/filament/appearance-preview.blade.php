{{-- Umanjeni pregled pozivnice; prati nespremljeni odabir u obrascu. --}}
<style>@font-face{font-family:'Great Vibes';src:url('{{ Vite::asset('resources/fonts/great-vibes-latin-400-normal.woff2') }}') format('woff2')}</style>
<div x-data="{
        palettes: @js(collect($palettes)->map(fn ($p) => $p['colors'])), flowers: @js($flowers),
        get c() { return $wire.data.palette === 'custom' ? ($wire.data.palette_custom ?? {}) : (this.palettes[$wire.data.palette] ?? {}) },
        flower(tone) { const all = this.flowers[$wire.data.flower] ?? {}; return all[tone] ?? Object.values(all)[0] },
     }" style="max-width:34rem">
    <p style="font-size:.875rem;font-weight:500;margin-bottom:.5rem">Pregled</p>
    <div style="display:grid;grid-template-columns:1.35fr 1fr;border-radius:6px;overflow:hidden;box-shadow:0 0 0 1px rgb(0 0 0 / .08)" aria-hidden="true">
        <div style="padding:12px" x-bind:style="{ background: c.background, color: c.text }">
            <div style="position:relative;height:270px;overflow:hidden;border:3px solid;outline:1px solid;outline-offset:-9px;text-align:center;padding-top:28px"
                 x-bind:style="{ borderColor: c.accent, outlineColor: c.accent }">
                <div style="font:400 clamp(1.45rem,5.6vw,2rem)/1.2 'Great Vibes',cursive;white-space:nowrap" x-bind:style="{ color: c.primary }">{{ $names }}</div>
                <div style="margin-top:2px">{{ $date }}</div>
                <span style="display:inline-block;margin-top:12px;padding:6px 14px;border-radius:2px;font-size:.8125rem" x-bind:style="{ background: c.primary, color: c.background }">{{ $button }}</span>
                <img alt="" x-bind:src="flower($wire.data.flower_tone)" style="position:absolute;right:4px;bottom:-12px;height:122px;width:auto;max-width:none">
            </div>
        </div>
        <div style="display:grid;grid-template-rows:1fr 1fr">
            <div style="position:relative;overflow:hidden" x-bind:style="{ background: c.primary }">
                <img alt="" x-bind:src="flower('bijela')" style="position:absolute;left:50%;top:14px;height:175px;width:auto;max-width:none;transform:translateX(-50%)">
            </div>
            <div style="display:grid;place-items:center;padding:12px;text-align:center;font-size:.875rem" x-bind:style="{ background: c.dark, color: c.background }">{{ $closing }}</div>
        </div>
    </div>
</div>
