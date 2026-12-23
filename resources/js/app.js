import './bootstrap';
import './editor';

document.querySelectorAll('input[type=file][data-total-limit]').forEach(input => {
    input.addEventListener('change', () => {
        const size = Array.from(input.files).reduce((total, file) => total + file.size, 0);
        input.setCustomValidity(size > 4 * 1024 * 1024 ? input.dataset.totalLimit : '');
        if (!input.validity.valid) input.reportValidity();
    });
});

const root = document.documentElement;
const main = document.querySelector('main');
const system = matchMedia('(prefers-color-scheme: dark)');
const read = key => { try { return localStorage.getItem('student-qa-' + key); } catch { return null; } };
const save = (key, value) => { try { localStorage.setItem('student-qa-' + key, value); } catch { /* tab only */ } };
const modes = document.querySelectorAll('[data-mode]');
const density = document.querySelector('button[data-density]');
const collapse = document.querySelector('[data-collapse]');
const podiumMotion = document.querySelector('[data-podium-motion]');
function setPodiumPaused(paused) {
    if (!podiumMotion) return;
    main.classList.toggle('podium-running', !paused);
    if (paused) main.classList.remove('podium-intro');
    const label = paused ? podiumMotion.dataset.resume : podiumMotion.dataset.pause;
    podiumMotion.title = label;
    podiumMotion.setAttribute('aria-label', label);
}
function theme(mode) {
    root.dataset.theme = ['light', 'dark'].includes(mode) ? mode : system.matches ? 'dark' : 'light';
    modes.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.mode === mode)));
}
function preferences() {
    theme(read('theme') || 'system');
    root.dataset.density = read('density') || 'comfortable';
    density?.setAttribute('aria-pressed', String(root.dataset.density === 'compact'));
    root.classList.toggle('collapsed', read('rail') === 'closed');
    collapse?.setAttribute('aria-expanded', String(!root.classList.contains('collapsed')));
    setPodiumPaused(read('podium-paused') === 'true');
}
preferences();
if (podiumMotion) {
    if (main.classList.contains('podium-running')) main.classList.add('podium-intro');
    podiumMotion.hidden = false;
    podiumMotion.onclick = () => {
        const paused = main.classList.contains('podium-running');
        setPodiumPaused(paused);
        save('podium-paused', String(paused));
    };
}
window.addEventListener('storage', preferences);
system.addEventListener('change', preferences);
document.querySelector('[data-appearance]')?.removeAttribute('hidden');
modes.forEach(button => button.onclick = () => {
    save('theme', button.dataset.mode);
    theme(button.dataset.mode);
});
if (density) density.onclick = () => {
    const compact = root.dataset.density !== 'compact';
    root.dataset.density = compact ? 'compact' : 'comfortable';
    save('density', root.dataset.density);
    density.setAttribute('aria-pressed', String(compact));
};
if (collapse) {
    collapse.hidden = false;
    collapse.onclick = () => {
        const closed = root.classList.toggle('collapsed');
        save('rail', closed ? 'closed' : 'open');
        collapse.setAttribute('aria-expanded', String(!closed));
    };
}
const closeMenus = (target) => document.querySelectorAll('.study-header details[open]').forEach(menu => {
    if (target && menu.contains(target)) return;
    menu.open = false;
    if (!target) menu.querySelector('summary').focus();
});
document.addEventListener('click', e => closeMenus(e.target));
const palette = document.querySelector('[data-palette]');
const command = document.querySelector('[data-command]');
if (palette && command) {
    const field = palette.querySelector('input');
    const list = palette.querySelector('nav');
    const destinations = new Map();
    document.querySelectorAll('.study-header nav a, .study-header > div > a, .study-header details.study-desktop a').forEach(link => {
        destinations.set(link.href, link.getAttribute('aria-label') || link.textContent.trim());
    });
    const filter = () => {
        list.replaceChildren();
        for (const [href, label] of destinations) {
            if (!label.toLocaleLowerCase().includes(field.value.trim().toLocaleLowerCase())) continue;
            const link = document.createElement('a');
            link.href = href;
            link.textContent = label;
            list.append(link);
        }
    };
    field.oninput = filter;
    command.hidden = false;
    command.onclick = () => {
        closeMenus();
        field.value = '';
        filter();
        palette.showModal();
        field.focus();
    };
    palette.querySelector('[data-close]').onclick = () => palette.close();
    palette.onclick = e => { if (e.target === palette) palette.close(); };
    palette.onkeydown = e => {
        if (!['ArrowUp', 'ArrowDown'].includes(e.key)) return;
        e.preventDefault();
        const links = [field, ...list.children];
        const step = e.key === 'ArrowDown' ? 1 : -1;
        links[(links.indexOf(document.activeElement) + step + links.length) % links.length].focus();
    };
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !palette.open) closeMenus();
        if (!palette.open && (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k'
            && !e.target.closest('textarea, input, select, [contenteditable]')) {
            e.preventDefault();
            command.click();
        }
    });
}
const reading = document.querySelector('[data-reading]');
if (reading) {
    reading.hidden = false;
    reading.onclick = () => reading.setAttribute('aria-pressed', String(root.classList.toggle('reading')));
}
document.querySelectorAll('input[type=password]').forEach(input => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'study-link';
    button.textContent = main.dataset.showPassword;
    button.onclick = () => {
        input.type = input.type === 'password' ? 'text' : 'password';
        button.textContent = input.type === 'password' ? main.dataset.showPassword : main.dataset.hidePassword;
    };
    input.closest('label').after(button);
});
document.querySelectorAll('form[data-confirm]').forEach(form => form.onsubmit = () => confirm(form.dataset.confirm));
if (navigator.clipboard) {
    const copy = async (button, text) => {
        const label = button.textContent;
        try {
            await navigator.clipboard.writeText(text);
            button.textContent = main.dataset.copied;
        } catch { button.textContent = main.dataset.error; }
        setTimeout(() => button.textContent = label, 2000);
    };
    document.querySelectorAll('.post-text pre, [data-permalink]').forEach(node => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'study-link';
        button.textContent = main.dataset.copy;
        button.setAttribute('aria-live', 'polite');
        button.onclick = () => copy(button, node.href || node.textContent);
        node.after(button);
    });
}
