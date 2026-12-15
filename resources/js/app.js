import './bootstrap';

import Alpine from 'alpinejs';

/**
 * Dropdown wilayah berjenjang: Kecamatan > Desa > RT/TPS.
 * Data desa & RT diambil dari server dan sudah dibatasi cakupan wilayah user.
 */
Alpine.data('wilayahSelect', (config) => ({
    kecamatan: config.kecamatan,
    desa: config.desa,
    rt: config.rt,
    desas: [],
    rts: [],
    loadingDesa: false,
    loadingRt: false,

    async init() {
        if (this.kecamatan && config.withDesa) {
            await this.loadDesa(this.desa);
        }
        if (this.desa && config.withRt) {
            await this.loadRt(this.rt);
        }
    },

    async fetchJson(url) {
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        return res.ok ? res.json() : [];
    },

    async loadDesa(keep = '') {
        this.loadingDesa = true;
        this.desas = await this.fetchJson(`${config.urlDesa}?kecamatan_id=${this.kecamatan}`);
        this.loadingDesa = false;
        if (config.autoSelect !== false && this.desas.length === 1) keep = String(this.desas[0].id);
        await this.$nextTick();
        this.desa = keep;
    },

    async loadRt(keep = '') {
        this.loadingRt = true;
        this.rts = await this.fetchJson(`${config.urlRt}?desa_id=${this.desa}`);
        this.loadingRt = false;
        if (config.autoSelect !== false && this.rts.length === 1) keep = String(this.rts[0].id);
        await this.$nextTick();
        this.rt = keep;
    },

    async pilihKecamatan() {
        this.desa = '';
        this.rt = '';
        this.desas = [];
        this.rts = [];
        if (this.kecamatan && config.withDesa) {
            await this.loadDesa();
            if (this.desa && config.withRt) await this.loadRt();
        }
    },

    async pilihDesa() {
        this.rt = '';
        this.rts = [];
        if (this.desa && config.withRt) await this.loadRt();
    },
}));

/** Salin teks ke clipboard dengan umpan balik singkat. */
Alpine.data('copyText', (text) => ({
    copied: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(text);
        } catch (e) {
            const el = document.createElement('textarea');
            el.value = text;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            el.remove();
        }
        this.copied = true;
        setTimeout(() => (this.copied = false), 2000);
    },
}));

window.Alpine = Alpine;

Alpine.start();
