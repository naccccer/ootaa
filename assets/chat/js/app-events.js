(function () {
    'use strict';

    const ctx = window.OOTAA_APP_CTX;
    if (!ctx) return;

    const { state, el } = ctx;

    function bindEvents() {
        function hasDraggedFiles(e) {
            const dt = e.dataTransfer;
            if (!dt || !dt.types) return false;
            try {
                return Array.from(dt.types).indexOf('Files') !== -1;
            } catch (err) {
                return false;
            }
        }

        function appendPendingFiles(files) {
            const picked = Array.isArray(files) ? files.filter(Boolean) : [];
            if (!picked.length) return;
            state.pendingFiles = state.pendingFiles.concat(picked);
            ctx.renderPendingFiles();
        }

        function clearDropState() {
            state.dragDepth = 0;
            el.chatMain?.classList.remove('dragover');
        }

        el.btnLogin.addEventListener('click', () => ctx.doAuth('login'));
        el.btnRegister.addEventListener('click', () => ctx.doAuth('register'));
        el.authPassword.addEventListener('keydown', (e) => { if (e.key === 'Enter') ctx.doAuth('login'); });

        el.btnSettings.addEventListener('click', ctx.openSettingsModal);
        el.btnNewGroup.addEventListener('click', ctx.openCreateGroupModal);
        el.sidebarSearch.addEventListener('input', () => { state.searchQuery = String(el.sidebarSearch.value || ''); ctx.renderConversations(); });

        el.convList.addEventListener('click', (e) => {
            const item = e.target.closest('.conv-item');
            if (!item) return;
            ctx.openConversation({
                id: Number(item.getAttribute('data-conv-id') || 0),
                type: String(item.getAttribute('data-conv-type') || 'dm'),
                name: String(item.getAttribute('data-conv-name') || ''),
                avatar: String(item.getAttribute('data-conv-avatar') || ''),
            });
        });

        el.btnAttach.addEventListener('click', () => el.inputFiles.click());
        el.inputFiles.addEventListener('change', () => {
            const selected = Array.from(el.inputFiles.files || []);
            appendPendingFiles(selected);
            el.inputFiles.value = '';
        });

        window.addEventListener('dragover', (e) => {
            if (!hasDraggedFiles(e)) return;
            e.preventDefault();
        });
        window.addEventListener('drop', (e) => {
            if (!hasDraggedFiles(e)) return;
            e.preventDefault();
        });
        el.chatMain?.addEventListener('dragenter', (e) => {
            if (!hasDraggedFiles(e)) return;
            e.preventDefault();
            state.dragDepth += 1;
            el.chatMain.classList.add('dragover');
        });
        el.chatMain?.addEventListener('dragover', (e) => {
            if (!hasDraggedFiles(e)) return;
            e.preventDefault();
            el.chatMain.classList.add('dragover');
        });
        el.chatMain?.addEventListener('dragleave', (e) => {
            if (!hasDraggedFiles(e)) return;
            e.preventDefault();
            state.dragDepth = Math.max(0, state.dragDepth - 1);
            if (state.dragDepth === 0) {
                el.chatMain.classList.remove('dragover');
            }
        });
        el.chatMain?.addEventListener('drop', (e) => {
            if (!hasDraggedFiles(e)) return;
            e.preventDefault();
            clearDropState();
            appendPendingFiles(Array.from(e.dataTransfer?.files || []));
        });

        el.filePreview.addEventListener('click', (e) => {
            const n = e.target.closest('[data-file-remove]');
            if (!n) return;
            const i = Number(n.getAttribute('data-file-remove') || -1);
            if (i < 0 || i >= state.pendingFiles.length) return;
            state.pendingFiles.splice(i, 1);
            ctx.renderPendingFiles();
        });

        el.btnSend.addEventListener('click', ctx.sendMessage);
        el.inputMessage.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); ctx.sendMessage(); } });

        let lastTyping = 0;
        el.inputMessage.addEventListener('input', () => {
            const now = Date.now();
            if (!state.current || now - lastTyping < 1500) return;
            lastTyping = now;
            ctx.api({ action: 'typing' });
        });

        el.messages.addEventListener('scroll', () => {
            state.userNearBottom = ctx.isNearBottom();
            if (state.current && el.messages.scrollTop <= 80) ctx.fetchMessages(true);
        });
        el.messages.addEventListener('contextmenu', ctx.handleMessageContextMenu);
        el.messages.addEventListener('click', (e) => {
            const img = e.target.closest('[data-lightbox-src]');
            if (img) return ctx.openLightbox(String(img.getAttribute('data-lightbox-src') || ''));
            const rep = e.target.closest('[data-reply-target]');
            if (!rep) return;
            const id = Number(rep.getAttribute('data-reply-target') || 0);
            if (!id) return;
            ctx.byId('msg-' + id)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });

        el.menuReply.addEventListener('click', () => { ctx.closeMenus(); ctx.setReply(state.contextMsgId); });
        el.menuEdit.addEventListener('click', () => { ctx.closeMenus(); ctx.setEdit(state.contextMsgId); });
        el.menuDelete.addEventListener('click', () => { ctx.closeMenus(); ctx.deleteMessage(state.contextMsgId); });
        document.addEventListener('click', (e) => { if (!e.target.closest('.context-menu')) ctx.closeMenus(); });

        el.btnCancelReply.addEventListener('click', ctx.cancelReplyEdit);
        el.btnBackMobile.addEventListener('click', () => document.body.classList.remove('in-chat'));
        el.btnRoomInfo.addEventListener('click', ctx.openGroupInfoModal);

        el.btnCreateRoomCover.addEventListener('click', () => el.createRoomCoverFile.click());
        el.btnCreateRoomPresetPicker.addEventListener('click', () => {
            ctx.openPresetPicker(state.groupCreate.coverPreset, (path) => {
                state.groupCreate.coverPreset = path;
                state.groupCreate.coverFile = null;
                el.createRoomCoverFile.value = '';
                el.createRoomCoverPreview.src = path;
            });
        });
        el.createRoomCoverFile.addEventListener('change', () => {
            const f = el.createRoomCoverFile.files[0];
            if (!f) return;
            state.groupCreate.coverFile = f;
            el.createRoomCoverPreview.src = URL.createObjectURL(f);
        });

        el.roomMemberSearch.addEventListener('input', () => {
            const q = el.roomMemberSearch.value.trim();
            if (!q) { el.roomMemberResults.classList.add('hidden'); el.roomMemberResults.innerHTML = ''; return; }
            clearTimeout(state.groupCreate.memberTimer);
            state.groupCreate.memberTimer = setTimeout(async () => {
                const users = await ctx.searchUsers(q);
                const filtered = users.filter((u) => {
                    const uid = Number(u.id || 0);
                    return uid > 0 && uid !== state.myId && !state.groupCreate.members.some((m) => Number(m.id || 0) === uid);
                });
                ctx.renderSearchBoxResults(el.roomMemberResults, filtered, 'data-create-member');
            }, 220);
        });

        el.roomMemberResults.addEventListener('click', (e) => {
            const n = e.target.closest('[data-create-member]');
            if (!n) return;
            const uid = Number(n.getAttribute('data-create-member') || 0);
            const label = (n.textContent || ('کاربر ' + uid)).trim();
            if (!state.groupCreate.members.some((m) => Number(m.id || 0) === uid)) {
                state.groupCreate.members.push({ id: uid, username: label });
                ctx.renderCreateGroupMembers();
            }
            el.roomMemberSearch.value = '';
            el.roomMemberResults.classList.add('hidden');
            el.roomMemberResults.innerHTML = '';
        });

        el.roomMemberChips.addEventListener('click', (e) => {
            const n = e.target.closest('[data-group-member-remove]');
            if (!n) return;
            const uid = Number(n.getAttribute('data-group-member-remove') || 0);
            state.groupCreate.members = state.groupCreate.members.filter((m) => Number(m.id || 0) !== uid);
            ctx.renderCreateGroupMembers();
        });
        el.btnCreateRoomSubmit.addEventListener('click', ctx.submitCreateGroup);

        el.roomInfoAddMember.addEventListener('input', () => {
            const q = el.roomInfoAddMember.value.trim();
            if (!q) { el.roomInfoAddResults.classList.add('hidden'); el.roomInfoAddResults.innerHTML = ''; return; }
            clearTimeout(state.groupInfoAddTimer);
            state.groupInfoAddTimer = setTimeout(async () => ctx.renderSearchBoxResults(el.roomInfoAddResults, await ctx.searchUsers(q), 'data-group-add'), 220);
        });
        el.roomInfoAddResults.addEventListener('click', (e) => {
            const n = e.target.closest('[data-group-add]');
            if (!n) return;
            ctx.addMemberToGroup((n.textContent || '').trim());
            el.roomInfoAddMember.value = '';
            el.roomInfoAddResults.classList.add('hidden');
            el.roomInfoAddResults.innerHTML = '';
        });

        el.roomInfoMembers.addEventListener('click', (e) => {
            const rm = e.target.closest('[data-member-remove]');
            if (rm) return ctx.removeMemberFromGroup(Number(rm.getAttribute('data-member-remove') || 0));
            const av = e.target.closest('[data-member-avatar]');
            if (!av) return;
            state.adminTargetUserId = Number(av.getAttribute('data-member-avatar') || 0);
            el.adminAvatarInput.value = '';
            el.adminAvatarInput.click();
        });

        el.adminAvatarInput.addEventListener('change', () => {
            const f = el.adminAvatarInput.files[0] || null;
            if (f) ctx.updateAdminAvatar(f);
        });

        el.btnRoomEdit.addEventListener('click', ctx.openEditGroupModal);
        el.btnRoomLeave.addEventListener('click', ctx.leaveGroup);
        el.btnRoomDelete.addEventListener('click', ctx.deleteGroup);
        el.btnEditRoomCover.addEventListener('click', () => el.editRoomCoverFile.click());
        el.btnEditRoomPresetPicker.addEventListener('click', () => {
            ctx.openPresetPicker(state.groupEdit.coverPreset, (path) => {
                state.groupEdit.coverPreset = path;
                state.groupEdit.coverFile = null;
                el.editRoomCoverFile.value = '';
                el.editRoomCoverPreview.src = path;
            });
        });
        el.editRoomCoverFile.addEventListener('change', () => {
            const f = el.editRoomCoverFile.files[0] || null;
            if (!f) return;
            state.groupEdit.coverFile = f;
            el.editRoomCoverPreview.src = URL.createObjectURL(f);
        });
        el.btnEditRoomSave.addEventListener('click', ctx.submitEditGroup);

        el.btnProfileAvatarUpload.addEventListener('click', () => el.profileAvatarFile.click());
        el.btnProfileAvatarPresetPicker.addEventListener('click', () => {
            ctx.openPresetPicker(state.groupEdit.coverPreset, (path) => {
                state.groupEdit.coverPreset = path;
                el.profileAvatarFile.value = '';
                el.profileAvatarPreview.src = path;
            });
        });
        el.profileAvatarFile.addEventListener('change', () => {
            const f = el.profileAvatarFile.files[0] || null;
            if (!f) return;
            state.groupEdit.coverPreset = '';
            el.profileAvatarPreview.src = URL.createObjectURL(f);
        });
        el.toggleSound.addEventListener('change', () => {
            state.soundEnabled = el.toggleSound.checked;
            localStorage.setItem('ootaa_sound', state.soundEnabled ? 'on' : 'off');
        });
        el.btnProfileSave.addEventListener('click', ctx.submitSettings);
        el.btnSettingsLogout.addEventListener('click', ctx.logoutFromSettings);

        document.querySelectorAll('[data-close-modal]').forEach((b) => b.addEventListener('click', () => ctx.closeModal(String(b.getAttribute('data-close-modal') || ''))));
        document.querySelectorAll('.modal-wrap').forEach((w) => w.addEventListener('mousedown', (e) => { if (e.target === w) w.classList.add('hidden'); }));
        el.btnCloseLightbox.addEventListener('click', () => ctx.closeModal('modal-lightbox'));
        window.addEventListener('keydown', (e) => { if (e.key === 'Escape') { ctx.closeMenus(); ctx.closeAllModals(); } });
    }

    if (state.isAdmin) el.roomIsOfficialWrap.classList.remove('hidden');
    bindEvents();
    ctx.resetChatPanel();
    ctx.bootstrap();
})();
