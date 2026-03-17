(function () {
    'use strict';

    const APP = window.OOTAA_APP;
    if (!APP) return;

    const { RENDER, state, el } = APP;

    function openCreateGroupModal() {
        state.groupCreate = { coverPreset: 'uploads/avatars/1.webp', coverFile: null, members: [], memberTimer: null };
        el.createRoomName.value = '';
        el.createRoomCoverPreview.src = state.groupCreate.coverPreset;
        el.createRoomCoverFile.value = '';
        el.roomMemberSearch.value = '';
        el.roomMemberResults.innerHTML = '';
        el.roomMemberResults.classList.add('hidden');
        el.roomIsOfficial.checked = false;
        APP.renderCreateGroupMembers();
        APP.openModal('modal-create-room');
    }

    async function submitCreateGroup() {
        const name = el.createRoomName.value.trim();
        if (!name) {
            APP.showToast('نام گروه را وارد کنید.', true);
            return;
        }
        const fd = new FormData();
        fd.append('action', 'create_room');
        fd.append('name', name);
        fd.append('is_official', el.roomIsOfficial.checked ? '1' : '0');
        fd.append('members', JSON.stringify(state.groupCreate.members.map((m) => Number(m.id || 0)).filter((id) => id > 0)));
        if (state.groupCreate.coverFile) fd.append('cover', state.groupCreate.coverFile);
        else if (state.groupCreate.coverPreset) fd.append('cover_preset', state.groupCreate.coverPreset);

        const r = await APP.apiForm(fd);
        if (r.status !== 'success') {
            APP.showToast('ساخت گروه ناموفق بود.', true);
            return;
        }
        APP.closeModal('modal-create-room');
        APP.showToast('گروه با موفقیت ساخته شد.');
        await APP.loadInitData(false, true);
    }

    async function openGroupInfoModal() {
        if (!state.current || state.current.type !== 'room') return;
        const r = await APP.api({ action: 'get_room_details', room_id: state.current.id });
        if (r.status !== 'success') {
            APP.showToast('دریافت اطلاعات گروه ناموفق بود.', true);
            return;
        }
        state.groupInfo = r.data || null;
        const info = r.data?.info || {};
        const members = Array.isArray(r.data?.members) ? r.data.members : [];
        const isCreator = Boolean(r.data?.is_creator);

        el.roomInfoAvatar.src = RENDER.avatarUrl(info.avatar);
        el.roomInfoName.textContent = info.name || ('گروه ' + state.current.id);
        el.roomInfoMeta.textContent = isCreator ? 'مدیر گروه' : 'عضو گروه';
        el.roomManageBox.classList.toggle('hidden', !isCreator);
        el.btnRoomEdit.classList.toggle('hidden', !isCreator);
        el.btnRoomDelete.classList.toggle('hidden', !isCreator);
        el.roomInfoMembers.innerHTML = RENDER.renderMemberList(members, {
            canManage: isCreator,
            creatorId: Number(info.created_by || 0),
            isAdmin: state.isAdmin,
            myId: state.myId,
        });
        el.roomInfoAddMember.value = '';
        el.roomInfoAddResults.classList.add('hidden');
        el.roomInfoAddResults.innerHTML = '';
        APP.openModal('modal-room-info');
    }

    function openEditGroupModal() {
        const info = state.groupInfo?.info;
        if (!info) return;
        state.groupEdit = { groupId: Number(info.id || 0), coverPreset: String(info.avatar || 'uploads/avatars/1.webp'), coverFile: null };
        el.editRoomName.value = info.name || '';
        el.editRoomCoverPreview.src = RENDER.avatarUrl(state.groupEdit.coverPreset);
        el.editRoomCoverFile.value = '';
        APP.openModal('modal-edit-room');
    }

    async function submitEditGroup() {
        const groupId = Number(state.groupEdit.groupId || 0);
        const name = el.editRoomName.value.trim();
        if (!groupId || !name) {
            APP.showToast('نام گروه نامعتبر است.', true);
            return;
        }
        const fd = new FormData();
        fd.append('action', 'edit_room');
        fd.append('room_id', String(groupId));
        fd.append('name', name);
        if (state.groupEdit.coverFile) fd.append('cover', state.groupEdit.coverFile);
        else if (state.groupEdit.coverPreset) fd.append('cover_preset', state.groupEdit.coverPreset);
        const r = await APP.apiForm(fd);
        if (r.status !== 'success') {
            APP.showToast('ویرایش گروه ناموفق بود.', true);
            return;
        }
        APP.closeModal('modal-edit-room');
        APP.showToast('گروه بروزرسانی شد.');
        await APP.loadInitData(true, true);
        await openGroupInfoModal();
    }

    async function leaveGroup() {
        if (!state.current || state.current.type !== 'room' || !window.confirm('از این گروه خارج شوید؟')) return;
        const r = await APP.api({ action: 'leave_room', room_id: state.current.id });
        if (r.status !== 'success') {
            APP.showToast('ترک گروه ناموفق بود.', true);
            return;
        }
        APP.closeModal('modal-room-info');
        APP.showToast('از گروه خارج شدید.');
        state.current = null;
        APP.resetChatPanel();
        await APP.loadInitData(false, true);
    }

    async function deleteGroup() {
        if (!state.current || state.current.type !== 'room' || !window.confirm('گروه برای همیشه حذف شود؟')) return;
        const r = await APP.api({ action: 'delete_room', room_id: state.current.id });
        if (r.status !== 'success') {
            APP.showToast('حذف گروه ناموفق بود.', true);
            return;
        }
        APP.closeModal('modal-room-info');
        APP.showToast('گروه حذف شد.');
        state.current = null;
        APP.resetChatPanel();
        await APP.loadInitData(false, true);
    }

    async function addMemberToGroup(username) {
        if (!state.current || state.current.type !== 'room') return;
        const user = String(username || '').trim();
        if (!user) return;
        const r = await APP.api({ action: 'add_member_by_name', room_id: state.current.id, username: user });
        if (r.status !== 'success') {
            APP.showToast('افزودن عضو ناموفق بود.', true);
            return;
        }
        APP.showToast('عضو اضافه شد.');
        await openGroupInfoModal();
    }

    async function removeMemberFromGroup(userId) {
        if (!state.current || state.current.type !== 'room') return;
        const uid = Number(userId || 0);
        if (!uid) return;
        const r = await APP.api({ action: 'remove_member', room_id: state.current.id, user_id: uid });
        if (r.status !== 'success') {
            APP.showToast('حذف عضو ناموفق بود.', true);
            return;
        }
        APP.showToast('عضو حذف شد.');
        await openGroupInfoModal();
    }

    async function updateAdminAvatar(file) {
        const target = Number(state.adminTargetUserId || 0);
        if (!target || !file) return;
        const fd = new FormData();
        fd.append('action', 'update_profile');
        fd.append('target_user_id', String(target));
        fd.append('avatar', file);
        const r = await APP.apiForm(fd);
        if (r.status !== 'success') {
            APP.showToast('تغییر آواتار ناموفق بود.', true);
            return;
        }
        APP.showToast('آواتار کاربر تغییر کرد.');
        await openGroupInfoModal();
    }

    Object.assign(APP, {
        openCreateGroupModal,
        submitCreateGroup,
        openGroupInfoModal,
        openEditGroupModal,
        submitEditGroup,
        leaveGroup,
        deleteGroup,
        addMemberToGroup,
        removeMemberFromGroup,
        updateAdminAvatar,
    });
})();
