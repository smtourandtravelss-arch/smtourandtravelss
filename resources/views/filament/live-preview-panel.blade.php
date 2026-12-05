{{-- Live preview next to the page / blog editor (wide screens). Updates while you type. --}}
<div
    wire:ignore
    class="hc-lp"
    x-data="{
        open: localStorage.getItem('hcLivePreview') !== '0',
        auto: localStorage.getItem('hcLivePreviewAuto') !== '0',
        mode: 'desktop',
        scale: 1,
        busy: false,
        again: false,
        failed: false,
        timer: null,
        init() {
            const form = this.$root.closest('form');
            const onEdit = (e) => { if (! this.$root.contains(e.target)) this.schedule(); };
            if (form) {
                form.addEventListener('input', onEdit);
                form.addEventListener('change', onEdit);
            }
            // sections added / moved / removed, photos uploaded, fields that update on blur
            if (window.Livewire && Livewire.hook) {
                Livewire.hook('commit', ({ component, commit, succeed }) => {
                    if (component.id !== this.$wire.$id) return;
                    if ((commit.calls || []).some((c) => c.method === 'livePreviewHtml')) return;
                    succeed(() => this.schedule(400));
                });
            }
            new ResizeObserver(() => this.fit()).observe(this.$refs.box);
            this.$watch('mode', () => this.$nextTick(() => this.fit()));
            this.$watch('open', (v) => {
                localStorage.setItem('hcLivePreview', v ? '1' : '0');
                if (v) this.$nextTick(() => { this.fit(); this.refresh(); });
            });
            this.$watch('auto', (v) => localStorage.setItem('hcLivePreviewAuto', v ? '1' : '0'));
            if (this.open) setTimeout(() => this.refresh(), 300);
        },
        fit() {
            const box = this.$refs.box;
            if (! box || ! box.clientWidth) return;
            const w = this.mode === 'desktop' ? 1280 : 390;
            this.scale = Math.max(0.2, Math.min(1, (box.clientWidth - 16) / w));
        },
        schedule(wait = 900) {
            if (! this.open || ! this.auto) return;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.refresh(), wait);
        },
        async refresh() {
            if (! this.open) return;
            if (this.busy) { this.again = true; return; }
            this.busy = true;
            try {
                const html = await this.$wire.livePreviewHtml();
                const frame = this.$refs.frame;
                let y = 0;
                try { y = frame.contentWindow ? frame.contentWindow.scrollY : 0; } catch (e) {}
                frame.onload = () => { try { frame.contentWindow.scrollTo(0, y); } catch (e) {} };
                frame.srcdoc = html;
                this.failed = false;
            } catch (e) {
                this.failed = true;
            } finally {
                this.busy = false;
                if (this.again) { this.again = false; this.schedule(300); }
            }
        },
    }"
    x-bind:class="{ 'is-closed': ! open }"
>
    <style>
        .fi-sc-flex.hc-split { align-items: stretch !important; }
        .hc-split > .fi-growable { min-width: 0; }
        .hc-lp { display: none; height: 100%; }
        @media (min-width: 1280px) { .hc-lp { display: block; } }
        .hc-lp-in { position: sticky; top: 5rem; width: clamp(440px, 40vw, 780px); height: calc(100vh - 6.5rem); display: flex; flex-direction: column; gap: 8px; }
        .hc-lp.is-closed .hc-lp-in { width: 44px; }
        .hc-lp-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .hc-lp-btn { border: 0; cursor: pointer; border-radius: 8px; padding: 6px 12px; font-size: 13px; font-weight: 700; background: #e5e7eb; color: #374151; }
        .hc-lp-btn.on { background: #1D74C9; color: #fff; }
        .hc-lp-note { font-size: 12px; color: #6b7280; display: inline-flex; align-items: center; gap: 4px; }
        .hc-lp-box { flex: 1; min-height: 0; display: flex; justify-content: center; background: #d1d5db; border-radius: 12px; padding: 8px; overflow: hidden; }
        .hc-lp-open { writing-mode: vertical-rl; border: 0; cursor: pointer; border-radius: 10px; padding: 14px 10px; font-size: 13px; font-weight: 700; background: #1D74C9; color: #fff; }
    </style>

    <div class="hc-lp-in">
        <template x-if="! open">
            <button type="button" class="hc-lp-open" x-on:click="open = true" title="Show live preview">👁 Show preview</button>
        </template>

        <div class="hc-lp-bar" x-show="open">
            <button type="button" class="hc-lp-btn" x-on:click="open = false" title="Hide preview">Hide »</button>
            <button type="button" class="hc-lp-btn" x-bind:class="{ on: mode === 'desktop' }" x-on:click="mode = 'desktop'">🖥️ Desktop</button>
            <button type="button" class="hc-lp-btn" x-bind:class="{ on: mode === 'mobile' }" x-on:click="mode = 'mobile'">📱 Mobile</button>
            <button type="button" class="hc-lp-btn" x-on:click="refresh()">🔄 Refresh</button>
            <label class="hc-lp-note"><input type="checkbox" x-model="auto"> Auto update</label>
            <span class="hc-lp-note" x-show="busy">Updating…</span>
            <span class="hc-lp-note" x-show="failed" style="color:#b91c1c">Preview could not load — click Refresh.</span>
        </div>

        <div class="hc-lp-box" x-ref="box" x-show="open">
            <div x-bind:style="mode === 'desktop'
                    ? 'width:' + (1280 * scale) + 'px;height:100%;overflow:hidden;background:#fff;border-radius:6px'
                    : 'width:' + (390 * scale) + 'px;height:100%;overflow:hidden;background:#fff;border:6px solid #111;border-radius:22px'">
                <iframe
                    x-ref="frame"
                    title="Live preview"
                    sandbox="allow-scripts allow-same-origin allow-popups"
                    x-bind:style="'display:block;border:0;width:' + (mode === 'desktop' ? 1280 : 378) + 'px;height:calc(100% / ' + scale + ');transform:scale(' + scale + ');transform-origin:0 0'"
                ></iframe>
            </div>
        </div>
    </div>
</div>
