/**
 * Sends the contact form. Before that it solves the site's challenge, a small
 * calculation that keeps bulk spam out. See src/Form/SpamGuard.php.
 */
(() => {
    // The browser's own SHA-256 is asynchronous, so far too slow for many tiny hashes.
    const K = [];
    const START = [];

    for (let n = 2; K.length < 64; n++) {
        let prime = true;

        for (let d = 2; d * d <= n; d++) {
            prime = prime && n % d !== 0;
        }

        if (prime) {
            const fraction = (value) => ((value - Math.floor(value)) * 0x100000000) | 0;

            if (START.length < 8) {
                START.push(fraction(Math.sqrt(n)));
            }

            K.push(fraction(Math.cbrt(n)));
        }
    }

    const W = new Int32Array(64);
    const rotate = (x, n) => (x >>> n) | (x << (32 - n));

    /** The first 32 bits of the SHA-256 of a plain ASCII text. */
    const firstBits = (text) => {
        const blocks = ((text.length + 8) >> 6) + 1;
        const words = new Int32Array(blocks * 16);
        const hash = START.slice();

        for (let i = 0; i < text.length; i++) {
            words[i >> 2] |= text.charCodeAt(i) << (24 - (i % 4) * 8);
        }

        words[text.length >> 2] |= 0x80 << (24 - (text.length % 4) * 8);
        words[words.length - 1] = text.length * 8;

        for (let block = 0; block < words.length; block += 16) {
            let [a, b, c, d, e, f, g, h] = hash;

            for (let i = 0; i < 64; i++) {
                if (i < 16) {
                    W[i] = words[block + i];
                } else {
                    const x = W[i - 15];
                    const y = W[i - 2];
                    const s0 = rotate(x, 7) ^ rotate(x, 18) ^ (x >>> 3);
                    const s1 = rotate(y, 17) ^ rotate(y, 19) ^ (y >>> 10);
                    W[i] = (W[i - 16] + s0 + W[i - 7] + s1) | 0;
                }

                const t1 = (h + (rotate(e, 6) ^ rotate(e, 11) ^ rotate(e, 25)) + ((e & f) ^ (~e & g)) + K[i] + W[i]) | 0;
                const t2 = ((rotate(a, 2) ^ rotate(a, 13) ^ rotate(a, 22)) + ((a & b) ^ (a & c) ^ (b & c))) | 0;
                [h, g, f, e, d, c, b, a] = [g, f, e, (d + t1) | 0, c, b, a, (t1 + t2) | 0];
            }

            [a, b, c, d, e, f, g, h].forEach((value, i) => {
                hash[i] = (hash[i] + value) | 0;
            });
        }

        return hash[0] >>> 0;
    };

    const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    /** Works in short bursts, so the page never freezes. */
    const solve = async ({ challenge, difficulty }) => {
        const limit = 2 ** (32 - difficulty);

        for (let number = 0; ; number++) {
            if (firstBits(`${challenge}:${number}`) < limit) {
                return number;
            }

            if (number % 2000 === 1999) {
                await pause(0);
            }
        }
    };

    const post = async (fields) => {
        const response = await fetch(skinnyCF.ajax_url, { method: 'POST', body: new URLSearchParams(fields) });

        return response.json();
    };

    const prepare = async () => {
        const { data } = await post({ action: 'skinny_cf_challenge' });

        return { ...data, received: Date.now(), solution: await solve(data) };
    };

    document.querySelectorAll('.skinny-contact-form').forEach((form) => {
        const button = form.querySelector('.skinny-cf-submit');
        const status = form.querySelector('.skinny-cf-message');
        const label = button.textContent;
        let ready = null;

        const getReady = () => {
            ready ??= prepare().catch(() => null);

            return ready;
        };

        const say = (message, type) => {
            status.textContent = message;
            status.className = `skinny-cf-message ${type}`;
        };

        const send = async () => {
            let proof = await getReady();

            // Left open for hours, or the first try failed: start again with a new challenge.
            if (!proof || Date.now() - proof.received > (proof.expires - 60) * 1000) {
                ready = null;
                proof = await getReady();
            }

            if (!proof) {
                throw new Error('No challenge');
            }

            await pause(Math.max(0, (proof.wait + 1) * 1000 - (Date.now() - proof.received)));

            return post({
                ...Object.fromEntries(new FormData(form)),
                action: 'skinny_cf_submit',
                form: form.dataset.form,
                challenge: proof.challenge,
                signature: proof.signature,
                solution: proof.solution,
            });
        };

        form.addEventListener('focusin', getReady, { once: true });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            // aria-disabled, not disabled: a disabled button would drop keyboard focus.
            if (button.getAttribute('aria-disabled') === 'true') {
                return;
            }

            button.setAttribute('aria-disabled', 'true');
            button.textContent = 'Invio in corso…';
            say('', '');

            try {
                const { success, data } = await send();
                say(data.message, success ? 'success' : 'error');

                if (success) {
                    form.reset();
                }
            } catch {
                say('Si è verificato un errore. Riprova, oppure scrivici via email.', 'error');
            }

            // Each challenge works once.
            ready = null;
            button.removeAttribute('aria-disabled');
            button.textContent = label;
        });
    });
})();
