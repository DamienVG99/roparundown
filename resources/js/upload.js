// Hervatbaar uploaden voor verslaggevers. Eigen code, geen extra pakketten.
// Elk bestand gaat in stukjes van 1 MB; na een fout of verbroken verbinding vraagt de pagina
// aan de server hoeveel er al binnen is en gaat daar verder (met oplopende wachttijd).

const CHUNK_BYTES = 1024 * 1024;
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

const wait = (ms) => new Promise((r) => setTimeout(r, ms));

async function api(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', ...(options.headers || {}) },
        credentials: 'same-origin',
    });
    return response;
}

// Duur van audio/video uitlezen (voor de regie); mislukt dat, dan blijft het leeg.
function readDuration(file) {
    return new Promise((resolve) => {
        if (!/^(audio|video)\//.test(file.type)) return resolve(null);
        const el = document.createElement(file.type.startsWith('video') ? 'video' : 'audio');
        const url = URL.createObjectURL(file);
        const done = (value) => { URL.revokeObjectURL(url); resolve(value); };
        el.preload = 'metadata';
        el.onloadedmetadata = () => done(Number.isFinite(el.duration) ? Math.round(el.duration) : null);
        el.onerror = () => done(null);
        setTimeout(() => done(null), 4000);
        el.src = url;
    });
}

export function uploader(config) {
    return {
        title: '', context: '', location: '',
        files: [],        // {id, file, name, size, sent, state: 'wacht'|'bezig'|'klaar'|'fout', key}
        sending: false, finished: false, error: null, online: navigator.onLine, retryIn: 0,

        init() {
            window.addEventListener('online', () => { this.online = true; });
            window.addEventListener('offline', () => { this.online = false; });
            window.addEventListener('beforeunload', (e) => {
                if (this.sending) { e.preventDefault(); e.returnValue = ''; }
            });
        },

        pick(event) {
            for (const file of event.target.files) {
                this.files.push({ id: crypto.randomUUID(), file, name: file.name, size: file.size, sent: 0, state: 'wacht', key: null });
            }
            event.target.value = '';
        },

        remove(id) { this.files = this.files.filter((f) => f.id !== id); },

        get totalBytes() { return this.files.reduce((n, f) => n + f.size, 0); },
        get sentBytes() { return this.files.reduce((n, f) => n + f.sent, 0); },
        get percent() { return this.totalBytes ? Math.round((this.sentBytes / this.totalBytes) * 100) : 0; },
        get canSend() { return !this.sending && this.title.trim() !== '' && this.files.length > 0; },

        size(bytes) {
            return bytes > 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' kB';
        },

        async send() {
            this.error = null;
            this.sending = true;
            try {
                if (!this.submissionId) await this.createSubmission();
                for (const f of this.files) {
                    if (f.state !== 'klaar') await this.uploadFile(f);
                }
                this.finished = true;
                window.dispatchEvent(new CustomEvent('item-ingestuurd'));
            } catch (e) {
                this.error = e.message || 'Er ging iets mis. Houd deze pagina open en probeer opnieuw.';
            } finally {
                this.sending = false;
            }
        },

        async createSubmission() {
            const durations = await Promise.all(this.files.map((f) => readDuration(f.file)));
            const response = await this.retrying(() => api(config.storeUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    title: this.title, context: this.context, location: this.location,
                    files: this.files.map((f, i) => ({ name: f.name, size: f.size, type: f.file.type || 'application/octet-stream', duration: durations[i] })),
                }),
            }), [422]);
            if (response.status === 422) {
                const body = await response.json();
                throw new Error(Object.values(body.errors || {}).flat()[0] || 'Controleer de gegevens.');
            }
            const body = await response.json();
            this.submissionId = body.submission;
            body.files.forEach((k, i) => { this.files[i].key = k.key; });
        },

        async uploadFile(f) {
            f.state = 'bezig';
            let offset = await this.serverOffset(f);
            while (offset < f.size) {
                const end = Math.min(offset + CHUNK_BYTES, f.size);
                const response = await this.retrying(() => api(config.uploadUrl.replace('KEY', f.key), {
                    method: 'PATCH',
                    headers: { 'X-Offset': String(offset), 'Content-Type': 'application/octet-stream' },
                    body: f.file.slice(offset, end),
                }), [409]);
                const body = await response.json();
                // 409: server heeft een andere stand; daar gaan we verder.
                offset = body.received;
                f.sent = offset;
            }
            f.sent = f.size;
            f.state = 'klaar';
        },

        async serverOffset(f) {
            const response = await this.retrying(() => api(config.statusUrl.replace('KEY', f.key)));
            const body = await response.json();
            f.sent = body.received;
            return body.received;
        },

        // Blijft het opnieuw proberen bij netwerkfouten en serverfouten; wacht tot er weer verbinding is.
        async retrying(call, acceptStatuses = []) {
            let delay = 1000;
            for (;;) {
                try {
                    if (!navigator.onLine) await this.untilOnline();
                    const response = await call();
                    if (response.ok || acceptStatuses.includes(response.status)) return response;
                    if (response.status === 401 || response.status === 419 || response.status === 403) {
                        throw new Error('Je bent uitgelogd. Open je persoonlijke link opnieuw; wat al binnen is blijft staan.');
                    }
                    if (response.status < 500 && response.status !== 429) {
                        throw new Error('De server weigerde het bestand (' + response.status + ').');
                    }
                } catch (e) {
                    if (e instanceof TypeError === false) throw e; // geen netwerkfout
                }
                for (this.retryIn = Math.round(delay / 1000); this.retryIn > 0; this.retryIn--) await wait(1000);
                delay = Math.min(delay * 2, 15000);
            }
        },

        untilOnline() {
            return new Promise((resolve) => window.addEventListener('online', resolve, { once: true }));
        },

        submissionId: null,
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('uploader', uploader);
});
