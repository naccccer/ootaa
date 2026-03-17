(function () {
    'use strict';

    const APP = window.OOTAA_APP;
    if (!APP) return;

    const { API, RENDER, PAGE_SIZE, state, el, byId } = APP;

    function setAuthStatus(msg, isError) {
        el.authStatus.textContent = msg || '';
        el.authStatus.style.color = isError ? '#b42318' : '#667085';
    }

    function setScreen(authVisible) {
        el.authScreen.classList.toggle('hidden', !authVisible);
        el.appScreen.classList.toggle('hidden', authVisible);
        if (authVisible) document.body.classList.remove('in-chat');
    }

    function showToast(msg, isError) {
        if (!msg) return;
        el.toast.textContent = msg;
        el.toast.classList.remove('hidden', 'error');
        if (isError) el.toast.classList.add('error');
        clearTimeout(state.toastTimer);
        state.toastTimer = setTimeout(() => el.toast.classList.add('hidden'), 2600);
    }

    function applyCsrf(res) {
        if (res?.data?.csrf_token) state.csrf = String(res.data.csrf_token);
    }

    async function api(payload, withCsrf) {
        const res = await API.post(payload, { csrf: state.csrf, withCsrf: withCsrf !== false });
        applyCsrf(res);
        return res;
    }

    async function apiForm(fd, withCsrf) {
        const res = await API.postForm(fd, { csrf: state.csrf, withCsrf: withCsrf !== false });
        applyCsrf(res);
        return res;
    }

    function unauthorized(res) {
        return res?.status === 'error' && res?.error_code === 'unauthorized';
    }

    function closeMenus() {
        el.menuMessage.classList.add('hidden');
    }

    function openModal(id) {
        byId(id)?.classList.remove('hidden');
    }

    function closeModal(id) {
        byId(id)?.classList.add('hidden');
    }

    function closeAllModals() {
        document.querySelectorAll('.modal-wrap').forEach((n) => n.classList.add('hidden'));
    }

    function openLightbox(src) {
        if (!src) return;
        el.lightboxImage.src = src;
        openModal('modal-lightbox');
    }

    function isNearBottom() {
        return el.messages.scrollHeight - el.messages.scrollTop - el.messages.clientHeight < 120;
    }

    function scrollToBottom() {
        el.messages.scrollTop = el.messages.scrollHeight;
        state.userNearBottom = true;
    }

    function resetChatPanel(text) {
        el.chatTitle.textContent = 'یک گفتگو انتخاب کنید';
        el.chatSubtitle.textContent = '';
        el.chatAvatar.src = RENDER.avatarUrl('');
        el.typingIndicator.classList.add('hidden');
        el.btnRoomInfo.classList.add('hidden');
        el.messages.innerHTML = '<div class="empty-note">' + RENDER.escapeHtml(text || 'برای شروع، یک گفتگو را انتخاب کنید.') + '</div>';
        state.lastMsgId = 0;
        state.offset = 0;
        state.hasOlder = true;
        state.renderedMessageIds.clear();
        state.messageMap.clear();
        cancelReplyEdit();
        clearPendingFiles();
    }

    function playTone() {
        if (!state.soundEnabled) return;
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(720, ctx.currentTime);
            gain.gain.setValueAtTime(0.0001, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.06, ctx.currentTime + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.16);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.17);
        } catch (e) {}
    }

    function getConversation(type, id) {
        const targetId = Number(id || 0);
        if (type === 'dm') {
            const dm = state.dms.find((x) => Number(x.id) === targetId);
            if (dm) return { id: targetId, type: 'dm', name: dm.username || ('کاربر ' + targetId), avatar: dm.avatar || '' };
        } else {
            const group = state.groups.find((x) => Number(x.id) === targetId);
            if (group) return { id: targetId, type: 'room', name: group.name || ('گروه ' + targetId), avatar: group.avatar || '' };
        }
        return null;
    }

    function ensureDmConversation(dmId, name, avatar, lastMessageId) {
        const targetId = Number(dmId || 0);
        if (!targetId) return false;

        let changed = false;
        let dm = state.dms.find((x) => Number(x.id) === targetId);
        if (!dm) {
            dm = {
                id: targetId,
                username: name || ('Ú©Ø§Ø±Ø¨Ø± ' + targetId),
                avatar: avatar || '',
                last_message_id: Number(lastMessageId || 0),
                is_online: 0,
                is_typing: 0,
            };
            state.dms.push(dm);
            changed = true;
        }

        if ((!dm.username || String(dm.username).trim() === '') && name) {
            dm.username = name;
            changed = true;
        }
        if ((!dm.avatar || String(dm.avatar).trim() === '') && avatar) {
            dm.avatar = avatar;
            changed = true;
        }

        const nextLastMessageId = Number(lastMessageId || 0);
        if (nextLastMessageId > Number(dm.last_message_id || 0)) {
            dm.last_message_id = nextLastMessageId;
            changed = true;
        }

        return changed;
    }

    function markConversationRecent(type, id, lastMessageId, name, avatar) {
        const targetId = Number(id || 0);
        if (!targetId) return;

        let changed = false;
        if (type === 'room') {
            const room = state.groups.find((x) => Number(x.id) === targetId);
            if (!room) return;

            const nextLastMessageId = Number(lastMessageId || 0);
            if (nextLastMessageId > Number(room.last_message_id || 0)) {
                room.last_message_id = nextLastMessageId;
                changed = true;
            }
        } else {
            changed = ensureDmConversation(targetId, name, avatar, lastMessageId);
        }

        if (changed) renderConversations();
    }

    function getNewestMessageId(rows) {
        let maxId = 0;
        (Array.isArray(rows) ? rows : []).forEach((row) => {
            const id = Number(row.id || 0);
            if (id > maxId) maxId = id;
        });
        return maxId;
    }

    function updateMeBox() {
        const me = state.me || {};
        el.meAvatar.src = RENDER.avatarUrl(me.avatar);
        el.meName.textContent = me.username || '-';
        el.meRole.textContent = state.isAdmin ? 'ادمین' : 'کاربر';
    }

    function updateTypingIndicator() {
        if (!state.current || state.current.type !== 'dm') {
            el.typingIndicator.classList.add('hidden');
            return;
        }
        const dm = state.dms.find((x) => Number(x.id) === Number(state.current.id));
        el.typingIndicator.classList.toggle('hidden', !(dm && Number(dm.is_typing || 0) === 1));
    }

    function updateChatHead() {
        if (!state.current) {
            resetChatPanel();
            return;
        }
        el.chatTitle.textContent = state.current.name || '-';
        el.chatAvatar.src = RENDER.avatarUrl(state.current.avatar);
        if (state.current.type === 'room') {
            el.chatSubtitle.textContent = 'گروه';
            el.btnRoomInfo.classList.remove('hidden');
            el.typingIndicator.classList.add('hidden');
        } else {
            const dm = state.dms.find((x) => Number(x.id) === Number(state.current.id));
            el.chatSubtitle.textContent = dm && Number(dm.is_online || 0) === 1 ? 'آنلاین' : 'آفلاین';
            el.btnRoomInfo.classList.add('hidden');
            updateTypingIndicator();
        }
    }

    function renderConversations() {
        el.convList.innerHTML = RENDER.renderConversationList(state.dms, state.groups, state.current, state.searchQuery);
        updateTypingIndicator();
    }

    async function loadInitData(keepCurrent, silent) {
        if (state.loadingInit) return;
        state.loadingInit = true;
        const res = await api({ action: 'init_data' });
        state.loadingInit = false;
        if (res.status !== 'success') {
            if (unauthorized(res)) {
                setScreen(true);
                stopTimers();
                state.current = null;
                resetChatPanel();
            } else if (!silent) {
                showToast('خطا در دریافت اطلاعات اولیه', true);
            }
            return;
        }

        state.myId = Number(res.data.my_id || 0);
        state.isAdmin = Boolean(res.data.is_admin);
        state.me = res.data.me || null;
        state.dms = Array.isArray(res.data.dms) ? res.data.dms : [];
        state.groups = Array.isArray(res.data.rooms) ? res.data.rooms : [];
        updateMeBox();

        if (state.current && keepCurrent) {
            const refreshed = getConversation(state.current.type, state.current.id);
            if (refreshed) {
                state.current = refreshed;
            } else {
                state.current = null;
                resetChatPanel('گفتگوی انتخاب‌شده دیگر در دسترس نیست.');
            }
        }

        renderConversations();
        updateChatHead();
    }

    function clearMessageState() {
        state.lastMsgId = 0;
        state.offset = 0;
        state.hasOlder = true;
        state.renderedMessageIds.clear();
        state.messageMap.clear();
        el.messages.innerHTML = '<div class="empty-note">در حال بارگذاری پیام‌ها...</div>';
    }

    function appendRenderedRows(rows, prepend) {
        const html = [];
        rows.slice().sort((a, b) => Number(a.id || 0) - Number(b.id || 0)).forEach((row) => {
            const id = Number(row.id || 0);
            if (!id || state.renderedMessageIds.has(id)) return;
            state.renderedMessageIds.add(id);
            state.messageMap.set(id, row);
            state.lastMsgId = Math.max(state.lastMsgId, id);
            html.push(RENDER.renderMessage(row, { myId: state.myId, chatType: state.current ? state.current.type : 'dm' }));
        });
        if (!html.length) return 0;
        el.messages.querySelector('.empty-note')?.remove();
        if (prepend) {
            const oldH = el.messages.scrollHeight;
            const oldTop = el.messages.scrollTop;
            el.messages.insertAdjacentHTML('afterbegin', html.join(''));
            el.messages.scrollTop = oldTop + (el.messages.scrollHeight - oldH);
        } else {
            const shouldStick = state.forceScrollBottom || state.userNearBottom || isNearBottom();
            el.messages.insertAdjacentHTML('beforeend', html.join(''));
            if (shouldStick) scrollToBottom();
            else state.userNearBottom = false;
            state.forceScrollBottom = false;
        }
        return html.length;
    }

    async function fetchMessages(older) {
        if (!state.current) return;
        if (older && (state.loadingOlder || !state.hasOlder)) return;
        if (!older && state.loadingNew) return;
        if (older) state.loadingOlder = true;
        else state.loadingNew = true;

        const prevLast = state.lastMsgId;
        const res = await api({
            action: 'get_messages',
            target_id: state.current.id,
            type: state.current.type,
            last_id: older ? 0 : state.lastMsgId,
            offset: older ? state.offset : 0,
        });
        if (older) state.loadingOlder = false;
        else state.loadingNew = false;

        if (res.status !== 'success') {
            if (unauthorized(res)) {
                setScreen(true);
                stopTimers();
            }
            return;
        }

        const rows = Array.isArray(res.data) ? res.data : [];
        if (!rows.length) {
            if (older) state.hasOlder = false;
            if (!state.renderedMessageIds.size) el.messages.innerHTML = '<div class="empty-note">پیامی وجود ندارد.</div>';
            return;
        }

        const count = appendRenderedRows(rows, older);
        if (older) {
            state.offset += rows.length;
            if (rows.length < PAGE_SIZE) state.hasOlder = false;
        } else {
            if (state.offset === 0 && state.renderedMessageIds.size > 0) state.offset = state.renderedMessageIds.size;
            if (count > 0 && rows.some((r) => Number(r.id || 0) > prevLast && Number(r.user_id || 0) !== state.myId)) playTone();
        }
    }

    async function openConversation(conv) {
        if (!conv) return;
        state.current = {
            id: Number(conv.id || 0),
            type: conv.type === 'room' ? 'room' : 'dm',
            name: conv.name || '-',
            avatar: conv.avatar || '',
        };
        updateChatHead();
        renderConversations();
        clearMessageState();
        state.forceScrollBottom = true;
        await fetchMessages(false);
        scrollToBottom();
        if (window.innerWidth <= 940) document.body.classList.add('in-chat');
    }

    function startTimers() {
        stopTimers();
        state.pollTimer = setInterval(() => fetchMessages(false), 2000);
        state.presenceTimer = setInterval(() => loadInitData(true, true), 8000);
    }

    function stopTimers() {
        clearInterval(state.pollTimer);
        clearInterval(state.presenceTimer);
        state.pollTimer = null;
        state.presenceTimer = null;
    }

    function renderPendingFiles() {
        if (!state.pendingFiles.length) {
            el.filePreview.classList.add('hidden');
            el.filePreview.innerHTML = '';
            return;
        }
        el.filePreview.classList.remove('hidden');
        el.filePreview.innerHTML = state.pendingFiles
            .map((file, i) => '<div class="file-chip"><span>' + RENDER.escapeHtml(file.name) + '</span><button type="button" data-file-remove="' + i + '">&times;</button></div>')
            .join('');
    }

    function clearPendingFiles() {
        state.pendingFiles = [];
        el.inputFiles.value = '';
        renderPendingFiles();
    }

    function setReplyBar(title, text) {
        el.replyTitle.textContent = title;
        el.replyText.textContent = text;
        el.replyBar.classList.remove('hidden');
    }

    function cancelReplyEdit() {
        state.replyTo = null;
        state.editId = 0;
        el.replyBar.classList.add('hidden');
        el.replyText.textContent = '';
        el.inputMessage.placeholder = 'پیام بنویسید...';
    }

    function setReply(msgId) {
        const m = state.messageMap.get(Number(msgId || 0));
        if (!m) return;
        state.editId = 0;
        state.replyTo = {
            id: Number(m.id || 0),
            user: m.username || 'کاربر',
            text: RENDER.shortText(m.message || '', 90) || (RENDER.normalizeKind(m) === 'image' ? 'تصویر' : 'فایل'),
        };
        setReplyBar('پاسخ به ' + state.replyTo.user, state.replyTo.text);
        el.inputMessage.focus();
    }

    function setEdit(msgId) {
        const m = state.messageMap.get(Number(msgId || 0));
        if (!m) return;
        if (Number(m.user_id || 0) !== state.myId) {
            showToast('فقط پیام‌های خودتان قابل ویرایش هستند.', true);
            return;
        }
        state.replyTo = null;
        state.editId = Number(m.id || 0);
        setReplyBar('ویرایش پیام', 'بعد از اصلاح متن، ارسال را بزنید.');
        el.inputMessage.value = String(m.message || '');
        el.inputMessage.placeholder = 'متن جدید را وارد کنید';
        el.inputMessage.focus();
    }

    async function deleteMessage(msgId) {
        const m = state.messageMap.get(Number(msgId || 0));
        if (!m) return;
        const owner = Number(m.user_id || 0);
        if (owner !== state.myId && !state.isAdmin) {
            showToast('اجازه حذف این پیام را ندارید.', true);
            return;
        }
        if (!window.confirm('این پیام حذف شود؟')) return;

        const res = await api({ action: 'delete_message', id: Number(msgId || 0) });
        if (res.status !== 'success') {
            showToast('حذف پیام انجام نشد.', true);
            return;
        }

        byId('msg-' + Number(msgId || 0))?.remove();
        state.renderedMessageIds.delete(Number(msgId || 0));
        state.messageMap.delete(Number(msgId || 0));
        showToast('پیام حذف شد.');
    }

    async function sendMessage() {
        if (!state.current) {
            showToast('ابتدا یک گفتگو را انتخاب کنید.', true);
            return;
        }
        if (state.sending) return;

        const text = el.inputMessage.value.trim();
        if (state.editId > 0) {
            if (!text) {
                showToast('متن پیام برای ویرایش نمی‌تواند خالی باشد.', true);
                return;
            }
            state.sending = true;
            el.btnSend.disabled = true;
            const resEdit = await api({ action: 'edit_message', id: state.editId, text });
            state.sending = false;
            el.btnSend.disabled = false;
            if (resEdit.status !== 'success') {
                showToast('ویرایش پیام ناموفق بود.', true);
                return;
            }
            el.inputMessage.value = '';
            cancelReplyEdit();
            state.forceScrollBottom = true;
            await fetchMessages(false);
            return;
        }

        if (!text && !state.pendingFiles.length) return;

        state.sending = true;
        el.btnSend.disabled = true;

        if (text) {
            const fd = new FormData();
            fd.append('action', 'send_message');
            fd.append('target_id', String(state.current.id));
            fd.append('type', state.current.type);
            fd.append('message', text);
            if (state.replyTo?.id) fd.append('reply_id', String(state.replyTo.id));
            const r = await apiForm(fd);
            if (r.status !== 'success') {
                state.sending = false;
                el.btnSend.disabled = false;
                showToast('ارسال پیام متنی ناموفق بود.', true);
                return;
            }
        }

        for (const file of state.pendingFiles) {
            const fd = new FormData();
            fd.append('action', 'send_message');
            fd.append('target_id', String(state.current.id));
            fd.append('type', state.current.type);
            fd.append('message', '');
            if (state.replyTo?.id) fd.append('reply_id', String(state.replyTo.id));
            if (String(file.type || '').startsWith('audio/')) fd.append('message_kind', 'voice');
            fd.append('file', file);
            const r = await apiForm(fd);
            if (r.status !== 'success') {
                state.sending = false;
                el.btnSend.disabled = false;
                showToast('ارسال فایل ناموفق بود.', true);
                return;
            }
        }

        state.sending = false;
        el.btnSend.disabled = false;
        el.inputMessage.value = '';
        cancelReplyEdit();
        clearPendingFiles();
        state.forceScrollBottom = true;
        await fetchMessages(false);
    }

    async function doAuth(action) {
        const username = el.authUsername.value.trim();
        const password = el.authPassword.value;
        if (!username || !password) {
            setAuthStatus('نام کاربری و رمز عبور الزامی است.', true);
            return;
        }
        setAuthStatus('در حال ارسال...', false);
        const res = await api({ action, username, password }, false);
        if (res.status !== 'success') {
            setAuthStatus('خطا در ورود/ثبت‌نام', true);
            return;
        }
        setAuthStatus('', false);
        setScreen(false);
        await loadInitData(false, false);
        startTimers();
    }

    function pickPreset(container, selectedPath, previewNode, onSelect) {
        container.innerHTML = RENDER.renderPresetGrid(selectedPath);
        if (previewNode) previewNode.src = RENDER.avatarUrl(selectedPath);
        container.querySelectorAll('[data-preset]').forEach((node) =>
            node.addEventListener('click', () => {
                const path = String(node.getAttribute('data-preset') || '');
                if (!path) return;
                if (previewNode) previewNode.src = path;
                onSelect(path);
                pickPreset(container, path, previewNode, onSelect);
            })
        );
    }

    function openPresetPicker(selectedPath, onSelect) {
        if (!el.avatarPresetGrid || typeof onSelect !== 'function') return;
        const selected = String(selectedPath || 'uploads/avatars/1.webp');
        state.presetPicker.selected = selected;
        pickPreset(el.avatarPresetGrid, selected, null, (path) => {
            state.presetPicker.selected = path;
            onSelect(path);
            closeModal('modal-avatar-presets');
        });
        openModal('modal-avatar-presets');
    }

    async function searchUsers(query) {
        const r = await api({ action: 'search_users', q: query });
        return r.status === 'success' && Array.isArray(r.data) ? r.data : [];
    }

    function renderSearchBoxResults(box, users, attr) {
        box.innerHTML = users.length
            ? users
                  .map(
                      (u) =>
                          '<div class="search-item" ' +
                          attr +
                          '="' +
                          Number(u.id || 0) +
                          '">' +
                          RENDER.escapeHtml(u.username || ('کاربر ' + Number(u.id || 0))) +
                          '</div>'
                  )
                  .join('')
            : '<div class="search-item">نتیجه‌ای پیدا نشد.</div>';
        box.classList.remove('hidden');
    }

    function renderCreateGroupMembers() {
        el.roomMemberChips.innerHTML = state.groupCreate.members
            .map(
                (m) =>
                    '<div class="chip"><span>' +
                    RENDER.escapeHtml(m.username) +
                    '</span><button type="button" data-group-member-remove="' +
                    Number(m.id || 0) +
                    '">&times;</button></div>'
            )
            .join('');
    }

    async function bootstrap() {
        const r = await api({ action: 'init_data' });
        if (r.status !== 'success') {
            setScreen(true);
            resetChatPanel();
            return;
        }
        applyCsrf(r);
        setScreen(false);
        state.myId = Number(r.data.my_id || 0);
        state.isAdmin = Boolean(r.data.is_admin);
        state.me = r.data.me || null;
        state.dms = Array.isArray(r.data.dms) ? r.data.dms : [];
        state.groups = Array.isArray(r.data.rooms) ? r.data.rooms : [];
        updateMeBox();
        renderConversations();
        startTimers();
    }

    function handleMessageContextMenu(e) {
        const row = e.target.closest('.msg-row');
        if (!row) {
            closeMenus();
            return;
        }
        e.preventDefault();
        const msgId = Number(row.getAttribute('data-msg-id') || 0);
        const ownerId = Number(row.getAttribute('data-owner-id') || 0);
        if (!msgId) return;
        state.contextMsgId = msgId;
        const canEdit = ownerId === state.myId;
        const canDelete = canEdit || state.isAdmin;
        el.menuEdit.classList.toggle('hidden', !canEdit);
        el.menuDelete.classList.toggle('hidden', !canDelete);
        el.menuMessage.classList.remove('hidden');
        let left = e.clientX;
        let top = e.clientY;
        left = Math.max(8, Math.min(left, window.innerWidth - el.menuMessage.offsetWidth - 8));
        top = Math.max(8, Math.min(top, window.innerHeight - el.menuMessage.offsetHeight - 8));
        el.menuMessage.style.left = left + 'px';
        el.menuMessage.style.top = top + 'px';
    }

    Object.assign(APP, {
        setAuthStatus,
        setScreen,
        showToast,
        applyCsrf,
        api,
        apiForm,
        unauthorized,
        closeMenus,
        openModal,
        closeModal,
        closeAllModals,
        openLightbox,
        isNearBottom,
        scrollToBottom,
        resetChatPanel,
        playTone,
        getConversation,
        updateMeBox,
        updateTypingIndicator,
        updateChatHead,
        renderConversations,
        loadInitData,
        clearMessageState,
        appendRenderedRows,
        fetchMessages,
        openConversation,
        startTimers,
        stopTimers,
        renderPendingFiles,
        clearPendingFiles,
        setReplyBar,
        cancelReplyEdit,
        setReply,
        setEdit,
        deleteMessage,
        sendMessage,
        doAuth,
        pickPreset,
        openPresetPicker,
        searchUsers,
        renderSearchBoxResults,
        renderCreateGroupMembers,
        bootstrap,
        handleMessageContextMenu,
    });
})();
