import { toCanvas } from 'html-to-image';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Flip and tilt ---------- */

function setUpFlip(card, flipButton) {
    flipButton?.setAttribute('aria-pressed', 'false');
    flipButton?.addEventListener('click', () => {
        card.classList.toggle('is-flipped');
        flipButton.setAttribute('aria-pressed', card.classList.contains('is-flipped'));
    });

    if (reducedMotion) {
        return;
    }

    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        card.addEventListener('pointermove', (event) => {
            const box = card.getBoundingClientRect();
            const x = (event.clientX - box.left) / box.width - 0.5;
            const y = (event.clientY - box.top) / box.height - 0.5;
            card.classList.add('is-tilting');
            card.style.setProperty('--tilt-x', `${(-y * 10).toFixed(2)}deg`);
            card.style.setProperty('--tilt-y', `${(x * 14).toFixed(2)}deg`);
        });
        card.addEventListener('pointerleave', () => {
            card.classList.remove('is-tilting');
            card.style.setProperty('--tilt-x', '0deg');
            card.style.setProperty('--tilt-y', '0deg');
        });
    }
}

/* ---------- Saved image: front (with the gate QR), then back ---------- */

const EXPORT_WIDTH = 960;
const EXPORT_HEIGHT = Math.round(EXPORT_WIDTH * 54 / 85.6);
const GAP = 80;
const BLANK_IMAGE = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';

/**
 * Snapshots one face of the on-screen card. It is cloned flat (no 3D) into a hidden box so the
 * back can be captured without turning the card over.
 */
async function captureFace(face) {
    const stage = document.createElement('div');
    stage.className = 'ms-flip';
    stage.style.cssText = `position:fixed;left:-10000px;top:0;width:${EXPORT_WIDTH}px;pointer-events:none;`;
    const frame = document.createElement('div');
    frame.style.cssText = 'position:relative;aspect-ratio:85.6/54;';
    const clone = face.cloneNode(true);
    clone.style.transform = 'none';
    clone.style.boxShadow = 'none';

    frame.appendChild(clone);
    stage.appendChild(frame);
    document.body.appendChild(stage);

    try {
        // A photo that fails to load (weak signal at the track) becomes blank instead of failing the whole save.
        const options = { pixelRatio: 2, cacheBust: true, width: EXPORT_WIDTH, height: EXPORT_HEIGHT, imagePlaceholder: BLANK_IMAGE };
        try {
            return await toCanvas(clone, options);
        } catch {
            // Web fonts can fail to embed on some browsers; the card still saves in system fonts.
            return await toCanvas(clone, { ...options, skipFonts: true });
        }
    } finally {
        stage.remove();
    }
}

/** The gate QR is on the front, so a racer offline at the track can still be scanned from the saved image. */
async function renderCard(card) {
    const [front, back] = await Promise.all(
        ['front', 'back'].map((side) => captureFace(card.querySelector(`[data-card-face="${side}"]`))),
    );

    const canvas = document.createElement('canvas');
    canvas.width = front.width + GAP * 2;
    canvas.height = front.height + back.height + GAP * 3;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#eef2f7';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(front, GAP, GAP);
    ctx.drawImage(back, GAP, front.height + GAP * 2);

    return canvas;
}

/* ---------- Page wiring ---------- */

function flash(element, text) {
    if (!element) {
        return;
    }
    const original = element.textContent;
    element.textContent = text;
    setTimeout(() => { element.textContent = original; }, 2000);
}

function init(root) {
    const data = root.dataset;

    const card = root.querySelector('[data-flip-card]');
    if (card) {
        setUpFlip(card, root.querySelector('[data-flip]'));
    }

    const save = root.querySelector('[data-save]');
    save?.addEventListener('click', async () => {
        save.disabled = true;
        try {
            const canvas = await renderCard(card);
            const link = document.createElement('a');
            link.download = `DayLicense-${data.licenseNo.replace(/[^A-Za-z0-9]+/g, '-')}.png`;
            link.href = canvas.toDataURL('image/png');
            link.click();
            flash(root.querySelector('[data-save-label]'), 'Saved');
        } finally {
            save.disabled = false;
        }
    });

    const copy = root.querySelector('[data-copy]');
    copy?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(window.location.href);
            flash(root.querySelector('[data-copy-label]'), 'Copied');
        } catch {
            window.prompt('Copy your license link:', window.location.href);
        }
    });
}

document.querySelectorAll('[data-license-card]').forEach(init);
