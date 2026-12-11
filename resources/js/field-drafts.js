/**
 * REMP Offline Field Drafts Manager (localStorage + Server Sync).
 * Draft key format: remp-draft-{tenant_slug}-{user_id}-{draft_uuid}
 */
function buildPrefix(tenantSlug, userId) {
    return `remp-draft-${tenantSlug}-${userId}-`;
}

export function generateDraftUuid() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }
    return 'draft-' + Date.now() + '-' + Math.random().toString(16).slice(2, 10);
}

export function saveLocalDraft(tenantSlug, userId, draftUuid, record) {
    const key = buildPrefix(tenantSlug, userId) + draftUuid;
    const envelope = {
        draft_key: draftUuid,
        tenant_slug: tenantSlug,
        tenant_id: record.tenant_id ?? null,
        state_id: record.state_id ?? null,
        community_id: record.community_id ?? null,
        public_report_id: record.public_report_id ?? null,
        payload: record.payload ?? {},
        updated_at: new Date().toISOString(),
    };

    try {
        localStorage.setItem(key, JSON.stringify(envelope));
    } catch {
        // Ignore storage quota errors cleanly
    }

    return envelope;
}

export function listLocalDrafts(tenantSlug, userId) {
    const prefix = buildPrefix(tenantSlug, userId);
    const drafts = [];

    for (let i = 0; i < localStorage.length; i++) {
        const key = localStorage.key(i);
        if (key && key.startsWith(prefix)) {
            try {
                const parsed = JSON.parse(localStorage.getItem(key) || '{}');
                if (parsed && parsed.draft_key) {
                    drafts.push(parsed);
                }
            } catch {
                // Skip malformed local entry
            }
        }
    }

    return drafts.sort((a, b) => (b.updated_at || '').localeCompare(a.updated_at || ''));
}

export function removeLocalDraft(tenantSlug, userId, draftUuid) {
    localStorage.removeItem(buildPrefix(tenantSlug, userId) + draftUuid);
}

export async function syncAllLocalDrafts(tenantSlug, userId, csrfToken) {
    const drafts = listLocalDrafts(tenantSlug, userId);
    if (drafts.length === 0) {
        return { synced: 0, conflicts: [] };
    }

    const response = await fetch('/api/v1/field/drafts/sync', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken || '',
        },
        credentials: 'same-origin',
        body: JSON.stringify({
            drafts: drafts.map((d) => ({
                draft_key: d.draft_key,
                community_id: d.community_id,
                public_report_id: d.public_report_id,
                payload: d.payload,
            })),
        }),
    });

    if (!response.ok) {
        throw new Error('Failed to sync drafts with server.');
    }

    const result = await response.json();

    // Remove cleanly synced drafts from localStorage; retain conflicted drafts for user decision
    const conflictKeys = new Set((result.conflicts || []).map((c) => c.draft_key));
    for (const draft of drafts) {
        if (!conflictKeys.has(draft.draft_key)) {
            removeLocalDraft(tenantSlug, userId, draft.draft_key);
        }
    }

    return result;
}

window.rempFieldDrafts = {
    generateDraftUuid,
    saveLocalDraft,
    listLocalDrafts,
    removeLocalDraft,
    syncAllLocalDrafts,
};
