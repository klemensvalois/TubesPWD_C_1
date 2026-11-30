<?php
require 'config.php';
if (empty($_SESSION['u'])) {
    go('index.xhtml');
}
require 'includes/layout.php';

$u       = $_SESSION['u'];
$my_role = $u['role'] ?? 'mahasiswa';
$my_id   = (int) ($u['id'] ?? 0);
$my_key  = $my_role . ':' . $my_id;

$contacts = [];

$dosen_rows = q("SELECT id, nama, npp AS kode FROM lms_dosen.dosen ORDER BY nama ASC")->fetchAll();
foreach ($dosen_rows as $d) {
    $key = 'dosen:' . (int) $d['id'];
    if ($key !== $my_key) {
        $contacts[] = [
            'key'  => $key,
            'nama' => $d['nama'],
            'role' => 'dosen',
            'kode' => $d['kode'] ?? '',
        ];
    }
}

$mhs_rows = q("SELECT id, nama, npm AS kode FROM lms_mahasiswa.mahasiswa ORDER BY nama ASC")->fetchAll();
foreach ($mhs_rows as $m) {
    $key = 'mahasiswa:' . (int) $m['id'];
    if ($key !== $my_key) {
        $contacts[] = [
            'key'  => $key,
            'nama' => $m['nama'],
            'role' => 'mahasiswa',
            'kode' => $m['kode'] ?? '',
        ];
    }
}

top('Social', 'social.php');
?>

<div class="box">
    <style>
        .social-chat-wrap {
            display: flex;
            height: 62vh;
            min-height: 420px;
            border: 1px solid var(--border, #dcdcdc);
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
        }
        .social-sidebar {
            width: 34%;
            border-right: 1px solid var(--border, #e5e5e5);
            display: flex;
            flex-direction: column;
            background: #fafafa;
        }
        .social-sidebar-top {
            padding: 12px;
            border-bottom: 1px solid var(--border, #e5e5e5);
            background: #fff;
        }
        .social-search {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 13px;
            box-sizing: border-box;
        }
        .social-filter-tabs {
            display: flex;
            gap: 6px;
            margin-top: 8px;
        }
        .social-filter-btn {
            flex: 1;
            padding: 5px 6px;
            font-size: 12px;
            border: 1px solid #ddd;
            background: #f5f5f5;
            border-radius: 5px;
            cursor: pointer;
        }
        .social-filter-btn.active {
            background: var(--primary, #1f4e79);
            color: #fff;
            border-color: var(--primary, #1f4e79);
        }
        .social-user-list {
            flex: 1;
            overflow-y: auto;
        }
        .social-user-item {
            padding: 10px 12px;
            border-bottom: 1px solid #efefef;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .social-user-item:hover, .social-user-item.active {
            background: #eef4ff;
        }
        .social-user-name {
            font-size: 13px;
            font-weight: 600;
            color: #222;
            display: block;
        }
        .social-user-sub {
            font-size: 11px;
            color: #666;
        }
        .social-badge {
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 10px;
            font-weight: 600;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .badge-dosen { background: #fff3cd; color: #7a5800; }
        .badge-mahasiswa { background: #d1e7dd; color: #0f5132; }

        .social-main {
            width: 66%;
            display: flex;
            flex-direction: column;
            background: #f4f6f9;
        }
        .social-chat-header {
            padding: 12px 16px;
            background: #fff;
            border-bottom: 1px solid var(--border, #e5e5e5);
            font-weight: 600;
            font-size: 14px;
        }
        .social-messages {
            flex: 1;
            padding: 16px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .social-load-more {
            align-self: center;
            font-size: 11.5px;
            color: #555;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 999px;
            padding: 4px 12px;
            margin-bottom: 4px;
        }
        .msg-bubble {
            max-width: 72%;
            padding: 9px 13px;
            border-radius: 10px;
            font-size: 13.5px;
            line-height: 1.4;
            word-wrap: break-word;
        }
        .msg-sent {
            align-self: flex-end;
            background: var(--primary, #1f4e79);
            color: #fff;
        }
        .msg-received {
            align-self: flex-start;
            background: #fff;
            color: #222;
            border: 1px solid #e2e2e2;
        }
        .msg-meta {
            display: block;
            font-size: 10px;
            margin-top: 3px;
            text-align: right;
            opacity: 0.75;
        }
        .social-form {
            display: none;
            padding: 10px 12px;
            background: #fff;
            border-top: 1px solid var(--border, #e5e5e5);
            gap: 8px;
        }
        .social-form input {
            flex: 1;
            padding: 9px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 13.5px;
        }
        .social-form button {
            padding: 9px 16px;
            background: var(--primary, #1f4e79);
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        .social-empty {
            margin: auto;
            color: #666;
            font-size: 13.5px;
            text-align: center;
        }

        .social-user-right {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .social-unread-badge {
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: #dc3545;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
        }
    </style>

    <div class="social-chat-wrap">
        <div class="social-sidebar">
            <div class="social-sidebar-top">
                <input type="text" id="socialSearch" class="social-search" placeholder="Cari nama, NPM, atau NPP...">
                <div class="social-filter-tabs">
                    <button type="button" class="social-filter-btn active" data-role="all">Semua</button>
                    <button type="button" class="social-filter-btn" data-role="dosen">Dosen</button>
                    <button type="button" class="social-filter-btn" data-role="mahasiswa">Mahasiswa</button>
                </div>
            </div>
            <div class="social-user-list" id="socialUserList">
                <?php foreach ($contacts as $c): ?>
                    <div class="social-user-item"
                         data-role="<?= e($c['role']) ?>"
                         data-search="<?= e(strtolower($c['nama'] . ' ' . $c['kode'])) ?>"
                         onclick="openChat('<?= e($c['key']) ?>', '<?= e($c['nama']) ?>', '<?= e($c['role']) ?>', this)">
                        <div>
                            <span class="social-user-name"><?= e($c['nama']) ?></span>
                            <?php if (!empty($c['kode'])): ?>
                                <span class="social-user-sub"><?= e($c['kode']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="social-user-right">
                            <span class="social-unread-badge" id="unread-<?= e($c['key']) ?>" style="display:none;">0</span>
                            <span class="social-badge <?= $c['role'] === 'dosen' ? 'badge-dosen' : 'badge-mahasiswa' ?>">
                                <?= e($c['role']) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="social-main">
            <div class="social-chat-header" id="socialChatHeader">Pilih kontak untuk mulai chat</div>
            <div class="social-messages" id="socialMessages">
                <div class="social-empty">Pilih kontak untuk mulai chat</div>
            </div>
            <form class="social-form" id="socialChatForm">
                <input type="text" id="socialMsgInput" placeholder="Tulis pesan..." autocomplete="off" required>
                <button type="submit">Kirim</button>
            </form>
        </div>
    </div>

    <script>
        const currentUserKey = <?= json_encode($my_key) ?>;
        const PAGE_LIMIT = 20;

        let activePartnerKey = null;
        let activeRoleFilter = 'all';
        let pollTimer = null;
        let isLoadingOlder = false;

        // Simpan state riwayat per kontak: { map: { [id]: row }, hasMore: bool, initialized: bool }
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
    </script>
</div>

<?php
bottom();
?>