const submitted = document.querySelector('[data-clear-draft]')?.dataset.clearDraft;
if (submitted) {
    try { sessionStorage.removeItem('student-qa-draft-' + submitted); } catch { /* Disabled storage. */ }
}
for (const editor of document.querySelectorAll('[data-editor]')) {
    const form = editor.closest('form');
    const title = form.querySelector('[data-similar-title]');
    const body = editor.querySelector('textarea');
    const preview = editor.querySelector('[data-result]');
    const toggle = editor.querySelector('[data-toggle-preview]');
    const opt = editor.querySelector('[data-opt-in]');
    const restore = editor.querySelector('[data-restore]');
    const discard = editor.querySelector('[data-discard]');
    const key = 'student-qa-draft-' + editor.dataset.draftKey;
    editor.querySelector('[data-tools]').hidden = false;
    let dirty = false;
    let submitting = false;
    const markDirty = () => {
        dirty = true;
        if (opt.checked) {
            try {
                sessionStorage.setItem(key, JSON.stringify({title: title?.value, body: body.value}));
                discard.hidden = false;
            } catch { opt.checked = false; }
        }
    };
    try {
        restore.hidden = discard.hidden = !sessionStorage.getItem(key);
        editor.querySelector('[data-drafts]').hidden = false;
    } catch { /* Draft storage unavailable. */ }
    discard.onclick = () => {
        sessionStorage.removeItem(key);
        opt.checked = false;
        restore.hidden = discard.hidden = true;
    };
    opt.onchange = () => opt.checked ? markDirty() : discard.click();
    restore.onclick = () => {
        const draft = JSON.parse(sessionStorage.getItem(key));
        if (!draft) return;
        if (title) title.value = draft.title ?? '';
        body.value = draft.body;
        if (body.hidden) toggle.click();
        opt.checked = true;
        restore.hidden = true;
        body.dispatchEvent(new Event('input', {bubbles:true}));
        body.focus();
    };
    form.addEventListener('input', e => {
        if (e.target === title || e.target === body) markDirty();
    });
    form.addEventListener('submit', e => {
        if (submitting) { e.preventDefault(); return; }
        submitting = true;
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        form.removeAttribute('aria-busy');
    });
    window.addEventListener('beforeunload', e => {
        if (dirty && !submitting) { e.preventDefault(); e.returnValue = true; }
    });
    editor.querySelectorAll('[data-format]').forEach(button => button.onclick = () => {
        if (body.hidden) toggle.click();
        const fence = String.fromCharCode(96).repeat(3);
        const [start, end] = button.dataset.format === 'bold' ? ['**', '**'] : ['\n' + fence + '\n', '\n' + fence + '\n'];
        const from = body.selectionStart;
        const selection = body.value.slice(from, body.selectionEnd);
        body.setRangeText(start + selection + end);
        body.setSelectionRange(from + start.length, from + start.length + selection.length);
        body.focus();
        body.dispatchEvent(new Event('input', {bubbles:true}));
    });
    body.onkeydown = e => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
            e.preventDefault();
            editor.querySelector('[data-format=bold]').click();
        }
    };
    body.oninvalid = () => { if (body.hidden) toggle.click(); };
    toggle.onclick = async () => {
        if (body.hidden) {
            preview.replaceChildren();
            preview.hidden = true;
            body.hidden = false;
            toggle.textContent = toggle.dataset.read;
            body.focus();
            return;
        }
        if (!body.reportValidity()) return;
        toggle.disabled = true;
        const source = body.value;
        try {
            const response = await fetch(editor.dataset.preview, {
                method:'POST', headers:{'X-CSRF-TOKEN':form.elements._token.value,'Content-Type':'application/json',Accept:'application/json'},
                body:JSON.stringify({body:source}),
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (body.value !== source) return;
            // Only the server's restricted CommonMark renderer supplies HTML.
            preview.innerHTML = data.html;
            body.hidden = true;
            toggle.textContent = toggle.dataset.write;
        } catch { preview.textContent = editor.dataset.error; }
        finally { preview.hidden = false; toggle.disabled = false; }
    };
    const results = form.querySelector('[data-similar-results]');
    if (!title || !results) continue;
    let timer, pending;
    const suggest = () => {
        clearTimeout(timer);
        pending?.abort();
        results.replaceChildren();
        results.removeAttribute('aria-busy');
        const query = title.value.trim();
        if (query.length < 8) return;
        timer = setTimeout(async () => {
            const controller = pending = new AbortController();
            const endpoint = new URL(results.dataset.endpoint);
            endpoint.searchParams.set('q', query);
            results.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(endpoint, {signal:controller.signal, headers:{Accept:'application/json'}});
                if (!response.ok) return;
                const {data} = await response.json();
                if (controller.signal.aborted || !data.length) return;
                results.textContent = results.dataset.label;
                for (const item of data) {
                    const link = document.createElement('a');
                    link.className = 'study-source';
                    link.href = item.url;
                    link.textContent = item.title;
                    results.append(link);
                }
            } catch { /* Suggestions never block posting. */ }
            finally { if (pending === controller) results.removeAttribute('aria-busy'); }
        }, 350);
    };
    title.addEventListener('input', suggest);
}
document.querySelectorAll('form[action$="/logout"]').forEach(form => form.addEventListener('submit', () => {
    try {
        Object.keys(sessionStorage).filter(key => key.startsWith('student-qa-draft-')).forEach(key => sessionStorage.removeItem(key));
    } catch { /* Storage disabled. */ }
}));
