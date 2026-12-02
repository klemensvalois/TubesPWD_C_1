const PAGE_LIMIT = 20;
let activePartnerKey = null;
let activeRoleFilter = 'all';
let pollTimer = null;
let isLoadingOlder = false;
const chatStore = {};

function ensurePeerStore(peerKey) {
    if (!chatStore[peerKey]) {
        chatStore[peerKey] = {
            byId: {},
            hasMore: true,
            initialized: false
        };
    }
    return chatStore[peerKey];
}

function mergeRows(peerKey, rows, markAsOlderBatch) {
    const store = ensurePeerStore(peerKey);
    if (!Array.isArray(rows)) return 0;

    let added = 0;
    rows.forEach((r, idx) => {
        if (!r) return;
        const msgId = r.id !== undefined && r.id !== null
            ? Number(r.id)
            : `${r.sender_key || ''}_${r.waktu || ''}_${r.message || ''}_${idx}`;
        if (!Object.prototype.hasOwnProperty.call(store.byId, msgId)) {
            store.byId[msgId] = {
                ...r,
                _id: msgId
            };
            added++;
        }
    });

    if (markAsOlderBatch && rows.length < PAGE_LIMIT) {
        store.hasMore = false;
    }
    return added;
}

function getSortedMessages(peerKey) {
    const store = ensurePeerStore(peerKey);
    const list = Object.values(store.byId);
    list.sort((a, b) => {
        const na = Number(a._id);
        const nb = Number(b._id);
        if (!Number.isNaN(na) && !Number.isNaN(nb) && na !== nb) {
            return na - nb;
        }
        return String(a._id).localeCompare(String(b._id));
    });
    return list;
}

function getOldestNumericId(peerKey) {
    const list = getSortedMessages(peerKey);
    for (let i = 0; i < list.length; i++) {
        const n = Number(list[i]._id);
        if (!Number.isNaN(n) && n > 0) return n;
    }
    return 0;
}

function renderChatBox(peerKey, options = {}) {
    if (peerKey !== activePartnerKey) return;
    const box = document.getElementById('socialMessages');
    const store = ensurePeerStore(peerKey);
    const list = getSortedMessages(peerKey);

    const prevScrollHeight = box.scrollHeight;
    const prevScrollTop = box.scrollTop;
    const nearBottom = (box.scrollHeight - box.scrollTop) <= (box.clientHeight + 70);

    box.innerHTML = '';

    if (!list.length) {
        box.innerHTML = '<div class="social-empty">Belum ada riwayat pesan.</div>';
        return;
    }

    if (store.hasMore) {
        const hint = document.createElement('div');
        hint.className = 'social-load-more';
        hint.id = 'socialLoadMoreIndicator';
        hint.textContent = isLoadingOlder ? 'Memuat pesan sebelumnya...' : 'Scroll ke atas untuk memuat pesan sebelumnya';
        box.appendChild(hint);
    }

    list.forEach(r => {
        const mine = r.sender_key === currentUserKey;
        const bubble = document.createElement('div');
        bubble.className = `msg-bubble ${mine ? 'msg-sent' : 'msg-received'}`;
        if (r._id !== undefined) {
            bubble.setAttribute('data-msg-id', String(r._id));
        }
        bubble.innerHTML = `${escapeHtml(r.message || '')}<span class="msg-meta">${escapeHtml(r.waktu || '')}</span>`;
        box.appendChild(bubble);
    });

    if (options.preserveScroll) {
        const newScrollHeight = box.scrollHeight;
        box.scrollTop = Math.max(0, prevScrollTop + (newScrollHeight - prevScrollHeight));
    } else if (options.forceBottom || !store.initialized || nearBottom) {
        box.scrollTop = box.scrollHeight;
        store.initialized = true;
    }
}

function applyUserFilters() {
    const kw = document.getElementById('socialSearch').value.toLowerCase().trim();
    document.querySelectorAll('.social-user-item').forEach(el => {
        const hay = el.dataset.search || '';
        const role = el.dataset.role;
        const matchRole = activeRoleFilter === 'all' || role === activeRoleFilter;
        const matchText = hay.includes(kw);
        el.style.display = (matchRole && matchText) ? 'flex' : 'none';
    });
}

document.getElementById('socialSearch').addEventListener('keyup', applyUserFilters);

document.querySelectorAll('.social-filter-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.social-filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        activeRoleFilter = this.dataset.role;
        applyUserFilters();
    });
});

function updateUnreadBadge(userKey, count) {
    const badge = document.getElementById('unread-' + userKey);
    if (!badge) return;
    const num = Number(count) || 0;
    if (num > 0 && userKey !== activePartnerKey) {
        badge.textContent = num > 99 ? '99+' : String(num);
        badge.style.display = 'inline-flex';
    } else {
        badge.textContent = '0';
        badge.style.display = 'none';
    }
}

function refreshUnreadCounts() {
    fetch('social/get_unread_counts.php')
        .then(res => res.json())
        .then(map => {
            if (!map || typeof map !== 'object') return;
            document.querySelectorAll('.social-unread-badge').forEach(badge => {
                const key = badge.id.replace(/^unread-/, '');
                updateUnreadBadge(key, map[key] || 0);
            });
        })
        .catch(err => console.error('Unread count error:', err));
}

function markAsRead(partnerKey) {
    const fd = new FormData();
    fd.append('user_key', partnerKey);
    fetch('social/mark_read.php', { method: 'POST', body: fd })
        .then(() => updateUnreadBadge(partnerKey, 0))
        .catch(() => {});
}

function openChat(partnerKey, partnerName, partnerRole, el) {
    activePartnerKey = partnerKey;
    isLoadingOlder = false;
    ensurePeerStore(partnerKey).initialized = false;

    document.querySelectorAll('.social-user-item').forEach(item => item.classList.remove('active'));
    if (el) el.classList.add('active');
    updateUnreadBadge(partnerKey, 0);

    document.getElementById('socialChatHeader').textContent = `${partnerName} (${partnerRole})`;
    document.getElementById('socialChatForm').style.display = 'flex';

    markAsRead(partnerKey);
    fetchMessages({ forceBottom: true });
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(() => {
        fetchMessages();
        refreshUnreadCounts();
    }, 2500);
}

function fetchMessages(options = {}) {
    const targetKey = activePartnerKey;
    if (!targetKey) return Promise.resolve();

    const url = `social/get_messages.php?user_key=${encodeURIComponent(targetKey)}&limit=${PAGE_LIMIT}`;
    return fetch(url)
        .then(res => res.json())
        .then(data => {
            const rows = Array.isArray(data) ? data : (Array.isArray(data.messages) ? data.messages : []);
            mergeRows(targetKey, rows, false);
            renderChatBox(targetKey, options);
        })
        .catch(err => console.error('Fetch messages error:', err));
}

function loadOlderMessages() {
    const targetKey = activePartnerKey;
    if (!targetKey || isLoadingOlder) return;

    const store = ensurePeerStore(targetKey);
    if (!store.hasMore) return;

    const oldestId = getOldestNumericId(targetKey);
    if (!oldestId) {
        store.hasMore = false;
        renderChatBox(targetKey);
        return;
    }

    isLoadingOlder = true;
    const ind = document.getElementById('socialLoadMoreIndicator');
    if (ind) ind.textContent = 'Memuat pesan sebelumnya...';

    const url = `social/get_messages.php?user_key=${encodeURIComponent(targetKey)}&before_id=${encodeURIComponent(oldestId)}&limit=${PAGE_LIMIT}`;
    fetch(url)
        .then(res => res.json())
        .then(data => {
            const rows = Array.isArray(data) ? data : (Array.isArray(data.messages) ? data.messages : []);
            if (rows.length === 0) {
                store.hasMore = false;
            } else {
                mergeRows(targetKey, rows, true);
            }
            renderChatBox(targetKey, { preserveScroll: true });
        })
        .catch(err => {
            console.error('Load older messages error:', err);
        })
        .finally(() => {
            isLoadingOlder = false;
            const indAfter = document.getElementById('socialLoadMoreIndicator');
            if (indAfter && store.hasMore) {
                indAfter.textContent = 'Scroll ke atas untuk memuat pesan sebelumnya';
            }
        });
}

document.getElementById('socialMessages').addEventListener('scroll', function () {
    if (!activePartnerKey) return;
    if (this.scrollTop <= 40) {
        loadOlderMessages();
    }
});

document.getElementById('socialChatForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const input = document.getElementById('socialMsgInput');
    const text = input.value.trim();
    if (!text || !activePartnerKey) return;

    const fd = new FormData();
    fd.append('receiver_key', activePartnerKey);
    fd.append('message', text);

    fetch('social/send_message.php', { method: 'POST', body: fd })
        .then(async res => {
            const raw = await res.text();
            try {
                return JSON.parse(raw);
            } catch {
                throw new Error(raw || `HTTP ${res.status}`);
            }
        })
        .then(data => {
            if (data.status === 'success') {
                input.value = '';
                fetchMessages({ forceBottom: true });
                refreshUnreadCounts();
            } else {
                alert('Gagal kirim: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error('Send error:', err);
            alert('Terjadi error saat mengirim pesan. Cek Console/Network (F12).');
        });
});

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

refreshUnreadCounts();
setInterval(refreshUnreadCounts, 4000);