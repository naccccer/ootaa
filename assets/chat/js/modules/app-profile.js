(function () {
    'use strict';

    const APP = window.OOTAA_APP;
    if (!APP) return;

    const { RENDER, state, el } = APP;

    function openSettingsModal() {
        const me = state.me || {};
        const preset = String(me.avatar || 'uploads/avatars/1.webp');
        state.groupEdit.coverFile = null;
        state.groupEdit.coverPreset = preset;
        el.profileAvatarPreview.src = RENDER.avatarUrl(preset);
        el.profileAvatarFile.value = '';
        el.profileUsername.value = me.username || '';
        el.profilePassword.value = '';
        el.profilePasswordConfirm.value = '';
        el.toggleSound.checked = state.soundEnabled;
        APP.openModal('modal-profile');
    }

    async function submitSettings() {
        const username = el.profileUsername.value.trim();
        const password = el.profilePassword.value;
        const confirm = el.profilePasswordConfirm.value;
        const avatarFile = el.profileAvatarFile.files[0] || null;
        const avatarPreset = state.groupEdit.coverPreset || '';

        if (password && password !== confirm) {
            APP.showToast('تکرار رمز عبور با رمز جدید یکسان نیست.', true);
            return;
        }

        const fd = new FormData();
        fd.append('action', 'update_profile');
        if (username && state.me && username !== state.me.username) fd.append('username', username);
        if (password) fd.append('password', password);
        if (avatarFile) fd.append('avatar', avatarFile);
        else if (avatarPreset && state.me && avatarPreset !== state.me.avatar) fd.append('avatar_preset', avatarPreset);

        if (Array.from(fd.keys()).length <= 1) {
            APP.closeModal('modal-profile');
            return;
        }

        const r = await APP.apiForm(fd);
        if (r.status !== 'success') {
            APP.showToast('ذخیره تنظیمات ناموفق بود.', true);
            return;
        }

        state.soundEnabled = el.toggleSound.checked;
        localStorage.setItem('ootaa_sound', state.soundEnabled ? 'on' : 'off');
        APP.closeModal('modal-profile');
        APP.showToast('تنظیمات ذخیره شد.');
        await APP.loadInitData(true, true);
    }

    async function logoutFromSettings() {
        await APP.api({ action: 'logout' });
        APP.closeModal('modal-profile');
        APP.stopTimers();
        state.current = null;
        APP.setScreen(true);
        APP.resetChatPanel();
    }

    Object.assign(APP, {
        openSettingsModal,
        submitSettings,
        logoutFromSettings,
    });
})();
