// Live updates via Supabase Realtime Postgres Changes (database changes).
//
// The browser subscribes to INSERT/UPDATE/DELETE on the scholarships and saved_scholarships
// tables. Supabase checks each change against RLS using a short-lived token that Laravel issues
// (GET /realtime/token, see app/Services/SupabaseRealtimeToken.php), so a student only receives
// their own saved_scholarships rows. A change is still only a hint: on a change, this page
// re-fetches itself from our own Laravel route and swaps in the fresh <main>.

const OWN_SAVE_WINDOW_MS = 5000;
const OWN_SAVE_KEY = 'qualora:lastOwnSave';

function meta(name) {
    return document.querySelector(`meta[name="${name}"]`)?.content || null;
}

// --- Notice ------------------------------------------------------------------

const notice = document.getElementById('live-notice');
let hideTimer = null;

function showNotice(messageKey, { withRefresh = false, sticky = false } = {}) {
    if (!notice) return;
    notice.querySelector('[data-live-text]').textContent = notice.dataset[messageKey] || '';
    notice.querySelector('[data-live-refresh]').hidden = !withRefresh;
    notice.hidden = false;
    clearTimeout(hideTimer);
    if (!sticky) hideTimer = setTimeout(() => (notice.hidden = true), 6000);
}

notice?.querySelector('[data-live-close]')?.addEventListener('click', () => (notice.hidden = true));
notice?.querySelector('[data-live-refresh]')?.addEventListener('click', () => window.location.reload());

// --- Refreshing the page in place --------------------------------------------

// Do not swap the page under the student while they are in the middle of something:
// typing, an open dialog, or controls they changed (e.g. ticked document checklist).
function userIsBusy(main) {
    const active = document.activeElement;
    if (active && main.contains(active) && active.matches('input, textarea, select, [contenteditable="true"]')) {
        return true;
    }

    const openDialog = [...main.querySelectorAll('[role="dialog"], [aria-modal="true"]')]
        .some((el) => el.getClientRects().length > 0);
    if (openDialog) return true;

    // Only fields the student really changed count. Comparing value with defaultValue misfires on
    // selects with no `selected` option and on fields Alpine fills in, which made every page "busy".
    return main.querySelector('[data-live-dirty]') !== null;
}

// Mark fields the student changed by hand (trusted events only, not Alpine or scripts).
for (const type of ['input', 'change']) {
    document.addEventListener(type, (event) => {
        if (event.isTrusted && event.target instanceof Element && event.target.matches('input, textarea, select')) {
            event.target.dataset.liveDirty = '1';
        }
    }, true);
}

async function refreshMain() {
    const current = document.querySelector('main');
    if (!current) return false;

    const response = await fetch(window.location.href, {
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
    });

    // Logged out, removed, or redirected elsewhere: leave the page alone.
    if (!response.ok || new URL(response.url).pathname !== window.location.pathname) return false;

    const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('main');
    if (!fresh) return false;

    // Alpine's MutationObserver tears down the old tree and initialises the new one.
    current.replaceWith(document.adoptNode(fresh));
    return true;
}

let pending = null;
let refreshing = false;

// Several hints often arrive together (e.g. an import of many scholarships): handle once.
function scheduleRefresh(messageKey) {
    pending = messageKey;
    setTimeout(async () => {
        if (refreshing || pending === null) return;
        const key = pending;
        pending = null;

        const main = document.querySelector('main');
        if (!main) return;

        if (document.hidden || userIsBusy(main)) {
            showNotice(key === 'msgSaved' ? 'msgSaved' : 'msgStale', { withRefresh: true, sticky: true });
            return;
        }

        refreshing = true;
        try {
            const ok = await refreshMain();
            showNotice(ok ? key : 'msgStale', { withRefresh: !ok, sticky: !ok });
        } catch {
            showNotice('msgStale', { withRefresh: true, sticky: true });
        } finally {
            refreshing = false;
        }
    }, 400);
}

// --- Subscriptions -----------------------------------------------------------

// Columns students never see as a catalog change (AI cache written on a student's click).
const IGNORED_COLUMNS = new Set(['ai_explanation', 'ai_checklist', 'updated_at']);

// Turn a Postgres Changes payload into { id, action }, or null if nothing visible changed.
function scholarshipChange(change) {
    if (change.eventType === 'DELETE') return { id: change.old?.id, action: 'deleted' };
    if (change.eventType === 'INSERT') return { id: change.new?.id, action: 'created' };

    // UPDATE: the table has replica identity FULL, so the old row is there to compare.
    const before = change.old || {};
    const after = change.new || {};
    if (Object.keys(before).length > 1) {
        const changed = Object.keys(after).some((column) =>
            !IGNORED_COLUMNS.has(column) && JSON.stringify(after[column]) !== JSON.stringify(before[column]));
        if (!changed) return null;
    }
    return { id: after.id, action: 'updated' };
}

function currentPage() {
    const marker = document.querySelector('main [data-live-page]');
    if (!marker) return null;
    return { type: marker.dataset.livePage, scholarshipId: marker.dataset.scholarshipId || null };
}

function onScholarshipChanged(payload) {
    const page = currentPage();
    if (!page) return;

    const id = String(payload?.id ?? '');

    if (page.type === 'catalog') {
        scheduleRefresh('msgRefreshed');
        return;
    }

    if (page.type === 'scholarship' && id === page.scholarshipId) {
        if (payload?.action === 'deleted') {
            showNotice('msgRemoved', { sticky: true });
            return;
        }
        scheduleRefresh('msgRefreshed');
    }
}

function onSavedChanged() {
    if (!currentPage()) return;

    // The tab that just saved already shows the result after its own redirect.
    const lastOwnSave = Number(sessionStorage.getItem(OWN_SAVE_KEY) || 0);
    if (Date.now() - lastOwnSave < OWN_SAVE_WINDOW_MS) return;

    scheduleRefresh('msgSaved');
}

// Remember saves made in this tab, so it does not refresh itself a second time.
document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement && event.target.action.includes('/bookmark')) {
        sessionStorage.setItem(OWN_SAVE_KEY, String(Date.now()));
    }
}, true);

// Fetch a short-lived Supabase token from Laravel, and reuse it until shortly before it expires.
function tokenProvider(tokenUrl) {
    let cached = null;
    return async () => {
        if (cached && cached.expires_at * 1000 - Date.now() > 60_000) return cached.token;
        const response = await fetch(tokenUrl, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) throw new Error(`Realtime token request failed (${response.status})`);
        cached = await response.json();
        return cached.token;
    };
}

export async function startRealtime() {
    const url = meta('supabase-url');
    const key = meta('supabase-publishable-key');
    const tokenUrl = meta('realtime-token-url');
    const userId = meta('realtime-user-id');

    // Not configured, or this page shows nothing that can change live.
    if (!url || !key || !tokenUrl || !currentPage()) return;

    // Loaded only on pages that need it, so other pages stay light.
    const { createClient } = await import('@supabase/supabase-js');
    const supabase = createClient(url, key, {
        // Login is Laravel's, not Supabase Auth: Realtime uses the token Laravel issues.
        accessToken: tokenProvider(tokenUrl),
    });

    // supabase-js loads the token asynchronously; without waiting, the channel joins as "anon"
    // and RLS then hides every change. Wait for Laravel's token before subscribing.
    await supabase.realtime.setAuth();

    const channel = supabase
        .channel('qualora-live')
        .on('postgres_changes', { event: '*', schema: 'public', table: 'scholarships' }, (change) => {
            const update = scholarshipChange(change);
            if (update) onScholarshipChanged(update);
        });

    if (userId && /^\d+$/.test(userId)) {
        // RLS already limits inserts/updates to the student's own rows; the filter also
        // narrows DELETE events, which RLS cannot check.
        channel.on(
            'postgres_changes',
            { event: '*', schema: 'public', table: 'saved_scholarships', filter: `user_id=eq.${userId}` },
            () => onSavedChanged(),
        );
    }

    channel.subscribe();
}
