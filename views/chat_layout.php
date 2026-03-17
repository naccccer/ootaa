<?php /** @var array<string,mixed> $bootPayload */ ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OOTAA!</title>
    <link rel="stylesheet" href="assets/chat/css/app-base.css?v=20260316-5">
    <link rel="stylesheet" href="assets/chat/css/app-extra.css?v=20260316-5">
</head>
<body>
    <section id="auth-screen" class="screen auth-screen hidden">
        <div class="auth-card">
            <h1>ورود به اوتا</h1>
            <label class="field-label" for="auth-username">نام کاربری</label>
            <input id="auth-username" type="text" autocomplete="username" placeholder="مثال: ali">
            <label class="field-label" for="auth-password">رمز عبور</label>
            <input id="auth-password" type="password" autocomplete="current-password" placeholder="رمز عبور">
            <div class="auth-actions">
                <button id="btn-login" class="btn">ورود</button>
                <button id="btn-register" class="btn btn-secondary">ثبت‌نام</button>
            </div>
            <p id="auth-status" class="status-text"></p>
        </div>
    </section>

    <section id="app-screen" class="screen app-screen hidden">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-head">
                <div class="sidebar-topbar">
                    <div class="me-box">
                        <img id="me-avatar" src="uploads/avatars/1.webp" alt="آواتار" class="avatar me-avatar">
                        <div>
                            <div id="me-name" class="me-name">-</div>
                            <div id="me-role" class="me-role">-</div>
                        </div>
                    </div>

                    <div class="sidebar-icon-actions">
                        <button id="btn-new-group" class="sidebar-icon-btn sidebar-icon-btn-primary" type="button" title="ساخت گروه">+</button>
                        <button id="btn-settings" class="sidebar-icon-btn" type="button" title="تنظیمات">&#9881;</button>
                    </div>
                </div>

                <input id="sidebar-search" type="text" placeholder="جستجو در گفتگوها...">
            </div>

            <div class="sidebar-body">
                <div id="conv-list" class="conv-list"></div>
            </div>
        </aside>

        <main class="chat-main" id="chat-main">
            <header class="chat-head">
                <button id="btn-back-mobile" class="icon-btn mobile-only" type="button" title="بازگشت">
                    <span>⟵</span>
                </button>

                <div class="chat-head-main">
                    <img id="chat-avatar" src="uploads/avatars/1.webp" alt="آواتار گفتگو" class="avatar chat-avatar">
                    <div class="chat-head-text">
                        <div id="chat-title" class="chat-title">یک گفتگو انتخاب کنید</div>
                        <div id="chat-subtitle" class="chat-subtitle"></div>
                        <div id="typing-indicator" class="typing-indicator hidden">در حال تایپ...</div>
                    </div>
                </div>

                <div class="chat-head-actions">
                    <button id="btn-room-info" class="btn btn-secondary hidden" type="button">اطلاعات گروه</button>
                </div>
            </header>

            <div id="messages" class="messages">
                <div class="empty-note">برای شروع، یک گفتگو را انتخاب کنید.</div>
            </div>

            <div id="reply-bar" class="reply-bar hidden">
                <div>
                    <strong id="reply-title">در حال پاسخ</strong>
                    <p id="reply-text"></p>
                </div>
                <button id="btn-cancel-reply" class="icon-btn" type="button">✕</button>
            </div>

            <div id="file-preview" class="file-preview hidden"></div>

            <div class="composer">
                <input id="input-files" type="file" multiple hidden>
                <button id="btn-attach" class="icon-btn" type="button" title="افزودن فایل">📎</button>
                <input id="input-message" type="text" placeholder="پیام بنویسید..." autocomplete="off">
                <button id="btn-send" class="btn" type="button">ارسال</button>
            </div>
        </main>
    </section>

    <div id="modal-create-room" class="modal-wrap hidden">
        <div class="modal-card">
            <div class="modal-head">
                <h2>ایجاد گروه</h2>
                <button class="icon-btn" data-close-modal="modal-create-room" type="button">✕</button>
            </div>

            <label class="field-label" for="create-room-name">نام گروه</label>
            <input id="create-room-name" type="text" placeholder="نام گروه">

            <label class="field-label">تصویر گروه</label>
            <img id="create-room-cover-preview" src="uploads/avatars/1.webp" alt="تصویر گروه" class="preview-avatar">
            <button id="btn-create-room-preset-picker" class="btn btn-secondary btn-preset-picker" type="button">انتخاب آواتار آماده</button>
            <input id="create-room-cover-file" type="file" accept="image/*" hidden>
            <button id="btn-create-room-cover" class="btn btn-secondary" type="button">آپلود تصویر</button>

            <div id="room-is-official-wrap" class="checkbox-row hidden">
                <input id="room-is-official" type="checkbox">
                <label for="room-is-official">گروه رسمی (فقط ادمین)</label>
            </div>

            <label class="field-label" for="room-member-search">اعضا</label>
            <input id="room-member-search" type="text" placeholder="جستجوی کاربر برای افزودن">
            <div id="room-member-results" class="search-results hidden"></div>
            <div id="room-member-chips" class="chips"></div>

            <button id="btn-create-room-submit" class="btn" type="button">ساخت گروه</button>
        </div>
    </div>

    <div id="modal-room-info" class="modal-wrap hidden">
        <div class="modal-card large">
            <div class="modal-head">
                <h2>اطلاعات گروه</h2>
                <button class="icon-btn" data-close-modal="modal-room-info" type="button">✕</button>
            </div>

            <div class="room-info-head">
                <img id="room-info-avatar" src="uploads/avatars/1.webp" alt="آواتار گروه" class="preview-avatar">
                <div>
                    <div id="room-info-name" class="room-title">-</div>
                    <div id="room-info-meta" class="muted-text"></div>
                </div>
            </div>

            <div id="room-manage-box" class="room-manage-box hidden">
                <label class="field-label" for="room-info-add-member">افزودن عضو</label>
                <input id="room-info-add-member" type="text" placeholder="نام کاربری">
                <div id="room-info-add-results" class="search-results hidden"></div>
            </div>

            <div class="members-title">اعضا</div>
            <div id="room-info-members" class="members-list"></div>

            <div class="modal-actions">
                <button id="btn-room-edit" class="btn btn-secondary hidden" type="button">ویرایش گروه</button>
                <button id="btn-room-leave" class="btn btn-danger" type="button">ترک گروه</button>
                <button id="btn-room-delete" class="btn btn-danger hidden" type="button">حذف گروه</button>
            </div>
        </div>
    </div>

    <div id="modal-edit-room" class="modal-wrap hidden">
        <div class="modal-card">
            <div class="modal-head">
                <h2>ویرایش گروه</h2>
                <button class="icon-btn" data-close-modal="modal-edit-room" type="button">✕</button>
            </div>

            <label class="field-label" for="edit-room-name">نام گروه</label>
            <input id="edit-room-name" type="text" placeholder="نام جدید">

            <label class="field-label">تصویر گروه</label>
            <img id="edit-room-cover-preview" src="uploads/avatars/1.webp" alt="تصویر گروه" class="preview-avatar">
            <button id="btn-edit-room-preset-picker" class="btn btn-secondary btn-preset-picker" type="button">انتخاب آواتار آماده</button>
            <input id="edit-room-cover-file" type="file" accept="image/*" hidden>
            <button id="btn-edit-room-cover" class="btn btn-secondary" type="button">آپلود تصویر</button>

            <button id="btn-edit-room-save" class="btn" type="button">ذخیره</button>
        </div>
    </div>

    <div id="modal-profile" class="modal-wrap hidden">
        <div class="modal-card">
            <div class="modal-head">
                <h2>تنظیمات</h2>
                <button class="icon-btn" data-close-modal="modal-profile" type="button">✕</button>
            </div>

            <label class="field-label">آواتار</label>
            <img id="profile-avatar-preview" src="uploads/avatars/1.webp" alt="آواتار پروفایل" class="preview-avatar">
            <button id="btn-profile-avatar-preset-picker" class="btn btn-secondary btn-preset-picker" type="button">انتخاب آواتار آماده</button>
            <input id="profile-avatar-file" type="file" accept="image/*" hidden>
            <button id="btn-profile-avatar-upload" class="btn btn-secondary" type="button">آپلود آواتار</button>

            <label class="field-label" for="profile-username">نام کاربری جدید</label>
            <input id="profile-username" type="text" placeholder="در صورت نیاز تغییر دهید">

            <label class="field-label" for="profile-password">رمز عبور جدید</label>
            <input id="profile-password" type="password" placeholder="حداقل 6 کاراکتر">

            <label class="field-label" for="profile-password-confirm">تکرار رمز عبور</label>
            <input id="profile-password-confirm" type="password" placeholder="تکرار رمز عبور">

            <div class="check-row">
                <input id="toggle-sound" type="checkbox">
                <label for="toggle-sound">پخش صدای اعلان</label>
            </div>

            <button id="btn-profile-save" class="btn" type="button">ذخیره تغییرات</button>
            <button id="btn-settings-logout" class="btn btn-danger" type="button" style="margin-top:8px;">خروج از حساب</button>
        </div>
    </div>

    <div id="modal-lightbox" class="modal-wrap hidden lightbox-wrap">
        <div class="lightbox-card">
            <button id="btn-close-lightbox" class="icon-btn lightbox-close" type="button">✕</button>
            <img id="lightbox-image" src="" alt="پیش‌نمایش">
        </div>
    </div>

    <div id="modal-avatar-presets" class="modal-wrap hidden">
        <div class="modal-card preset-picker-card">
            <div class="modal-head">
                <h2>انتخاب آواتار آماده</h2>
                <button class="icon-btn" data-close-modal="modal-avatar-presets" type="button">✕</button>
            </div>
            <div id="avatar-preset-grid" class="preset-grid preset-grid-page"></div>
        </div>
    </div>

    <div id="menu-message" class="context-menu hidden">
        <button id="menu-reply" type="button">پاسخ</button>
        <button id="menu-edit" type="button">ویرایش</button>
        <button id="menu-delete" type="button" class="danger-text">حذف</button>
    </div>

    <input id="admin-avatar-input" type="file" accept="image/*" hidden>

    <div id="app-toast" class="toast hidden"></div>

    <script>
        window.OOTAA_BOOT = <?php echo json_encode($bootPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    </script>
    <script src="assets/chat/js/api.js?v=20260316-5"></script>
    <script src="assets/chat/js/render.js?v=20260316-5"></script>
    <script src="assets/chat/js/modules/app-state.js?v=20260316-5"></script>
    <script src="assets/chat/js/modules/app-core.js?v=20260316-5"></script>
    <script src="assets/chat/js/modules/app-groups.js?v=20260316-5"></script>
    <script src="assets/chat/js/modules/app-profile.js?v=20260316-5"></script>
    <script src="assets/chat/js/app.js?v=20260316-5"></script>
    <script src="assets/chat/js/app-events.js?v=20260316-5"></script>
</body>
</html>
