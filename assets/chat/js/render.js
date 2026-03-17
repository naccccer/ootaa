(function () {
    'use strict';

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function avatarUrl(path) {
        if (typeof path === 'string' && path.trim() !== '') {
            return path;
        }
        return 'uploads/avatars/1.webp';
    }

    function parseDate(sqlDate) {
        if (!sqlDate) {
            return null;
        }
        const parsed = new Date(String(sqlDate).replace(' ', 'T'));
        return Number.isNaN(parsed.getTime()) ? null : parsed;
    }

    function formatTime(sqlDate) {
        const parsed = parseDate(sqlDate);
        if (!parsed) {
            return '';
        }

        try {
            return new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                hour: '2-digit',
                minute: '2-digit',
            }).format(parsed);
        } catch (error) {
            return parsed.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
        }
    }

    function formatFileSize(size) {
        const value = Number(size || 0);
        if (!Number.isFinite(value) || value <= 0) {
            return '';
        }

        if (value < 1024) {
            return value + ' B';
        }

        const kb = value / 1024;
        if (kb < 1024) {
            return kb.toFixed(1) + ' KB';
        }

        const mb = kb / 1024;
        return mb.toFixed(1) + ' MB';
    }

    function extFromName(name) {
        const raw = String(name || 'FILE').split('.').pop();
        return (raw || 'FILE').toUpperCase().slice(0, 5);
    }

    function shortText(text, max) {
        const s = String(text || '').trim();
        if (s.length <= max) {
            return s;
        }
        return s.slice(0, max) + '...';
    }

    function normalizeKind(msg) {
        const direct = String(msg.message_kind || '').toLowerCase();
        if (direct) {
            return direct;
        }

        const legacy = String(msg.type || '').toLowerCase();
        if (legacy === 'image') {
            return 'image';
        }

        if (legacy === 'file') {
            if (String(msg.mime_type || '').toLowerCase().indexOf('audio/') === 0) {
                return 'voice';
            }
            return 'file';
        }

        return 'text';
    }

    function messageReplyHtml(msg) {
        const hasReply = msg.reply_msg || msg.reply_type || msg.reply_message_kind;
        if (!hasReply) {
            return '';
        }

        const kind = String(msg.reply_message_kind || msg.reply_type || 'text').toLowerCase();
        let preview = shortText(msg.reply_msg || '', 90);

        if (!preview) {
            if (kind === 'image') {
                preview = 'تصویر';
            } else if (kind === 'voice') {
                preview = 'پیام صوتی';
            } else if (kind === 'file') {
                preview = 'فایل';
            }
        }

        const user = escapeHtml(msg.reply_user || 'کاربر');
        return '<div class="reply-preview" data-reply-target="' + Number(msg.reply_to_id || 0) + '">' +
            '<strong>' + user + '</strong>' +
            '<span>' + escapeHtml(preview) + '</span>' +
            '</div>';
    }

    function messageBodyHtml(msg) {
        const kind = normalizeKind(msg);
        const escapedText = escapeHtml(msg.message || '');
        const inlineUrl = escapeHtml(msg.inline_url || msg.file_path || '');
        const downloadUrl = escapeHtml(msg.download_url || msg.file_path || '');
        const fileName = escapeHtml(msg.filename || msg.file_path || 'فایل');
        const sizeText = formatFileSize(msg.file_size);

        let body = '';

        if (escapedText) {
            body += '<div class="msg-text">' + escapedText + '</div>';
        }

        if (kind === 'image' && inlineUrl) {
            body += '<img class="msg-image" src="' + inlineUrl + '" alt="image" data-lightbox-src="' + inlineUrl + '">';
        } else if (kind === 'voice' && inlineUrl) {
            body += '<audio class="msg-voice" controls preload="metadata" src="' + inlineUrl + '"></audio>';
        } else if ((kind === 'file' || kind === 'voice') && downloadUrl) {
            body += '<div class="msg-file">' +
                '<div class="file-badge">' + escapeHtml(extFromName(msg.filename || msg.file_path)) + '</div>' +
                '<div class="file-meta">' +
                '<div class="file-name" title="' + fileName + '">' + fileName + '</div>' +
                (sizeText ? '<div class="conv-sub">' + escapeHtml(sizeText) + '</div>' : '') +
                '<a class="file-link" href="' + downloadUrl + '">دانلود</a>' +
                '</div>' +
                '</div>';
        }

        return body;
    }

    function renderMessage(msg, options) {
        const opts = options || {};
        const myId = Number(opts.myId || 0);
        const isRoom = opts.chatType === 'room';
        const mine = Number(msg.user_id || 0) === myId;
        const rowClass = mine ? 'me' : 'other';
        const sender = !mine && isRoom ? '<div class="msg-user">' + escapeHtml(msg.username || '') + '</div>' : '';
        const reply = messageReplyHtml(msg);
        const body = messageBodyHtml(msg);
        const edited = String(msg.updated_at || '').trim() ? '<span>ویرایش‌شده</span>' : '';

        return '<div class="msg-row ' + rowClass + '" id="msg-' + Number(msg.id || 0) + '" data-msg-id="' + Number(msg.id || 0) + '" data-owner-id="' + Number(msg.user_id || 0) + '">' +
            '<div class="msg-bubble">' +
            sender +
            reply +
            body +
            '<div class="msg-meta"><span>' + formatTime(msg.created_at) + '</span>' + edited + '</div>' +
            '</div>' +
            '</div>';
    }

    function renderDmList(items, activeId, searchQuery) {
        const list = Array.isArray(items) ? items : [];
        if (!list.length) {
            if (searchQuery) {
                return '<div class="empty-note">نتیجه‌ای پیدا نشد.</div>';
            }
            return '<div class="empty-note">هنوز گفتگویی ندارید.</div>';
        }

        return list.map(function (dm) {
            const id = Number(dm.id || 0);
            const active = Number(activeId || 0) === id;
            const name = escapeHtml(dm.username || ('کاربر ' + id));
            const avatar = escapeHtml(avatarUrl(dm.avatar));

            return '<div class="conv-item' + (active ? ' active' : '') + '" data-conv-type="dm" data-conv-id="' + id + '" data-conv-name="' + name + '" data-conv-avatar="' + avatar + '">' +
                '<img class="avatar" src="' + avatar + '" alt="avatar" width="40" height="40">' +
                '<div class="conv-meta">' +
                '<div class="conv-title">' + name + '</div>' +
                '</div>' +
                '</div>';
        }).join('');
    }

    function renderRoomList(items, activeId, query) {
        const list = Array.isArray(items) ? items : [];
        const q = String(query || '').trim().toLowerCase();
        const filtered = q
            ? list.filter(function (room) {
                return String(room.name || '').toLowerCase().indexOf(q) !== -1;
            })
            : list;

        if (!filtered.length) {
            if (q) {
                return '<div class="empty-note">گروهی با این عبارت پیدا نشد.</div>';
            }
            return '<div class="empty-note">گروهی در دسترس نیست.</div>';
        }

        return filtered.map(function (room) {
            const id = Number(room.id || 0);
            const active = Number(activeId || 0) === id;
            const name = escapeHtml(room.name || ('گروه ' + id));
            const avatar = escapeHtml(avatarUrl(room.avatar));

            return '<div class="conv-item' + (active ? ' active' : '') + '" data-conv-type="room" data-conv-id="' + id + '" data-conv-name="' + name + '" data-conv-avatar="' + avatar + '">' +
                '<img class="avatar" src="' + avatar + '" alt="avatar" width="40" height="40">' +
                '<div class="conv-meta">' +
                '<div class="conv-title">' + name + '</div>' +
                '</div>' +
                '</div>';
        }).join('');
    }

    function renderConversationList(dms, rooms, current, query, searchUsers) {
        const dmList = Array.isArray(dms) ? dms : [];
        const roomList = Array.isArray(rooms) ? rooms : [];
        const userList = Array.isArray(searchUsers) ? searchUsers : [];
        const q = String(query || '').trim().toLowerCase();

        const itemMap = new Map();
        function upsertConversation(item) {
            const id = Number(item.id || 0);
            if (!id) {
                return;
            }

            const type = item.type === 'room' ? 'room' : 'dm';
            const key = type + ':' + id;
            const next = Object.assign({}, item, {
                id: id,
                type: type,
                lastMessageId: Number(item.lastMessageId || 0),
            });
            const prev = itemMap.get(key);
            if (!prev) {
                itemMap.set(key, next);
                return;
            }

            itemMap.set(key, Object.assign({}, prev, next, {
                name: String(next.name || '').trim() !== '' ? next.name : prev.name,
                avatar: String(next.avatar || '').trim() !== '' ? next.avatar : prev.avatar,
                lastMessageId: Math.max(Number(prev.lastMessageId || 0), Number(next.lastMessageId || 0)),
            }));
        }

        dmList.forEach(function (dm) {
            const id = Number(dm.id || 0);
            upsertConversation({
                id: id,
                type: 'dm',
                name: dm.username || ('کاربر ' + id),
                avatar: dm.avatar || '',
                lastMessageId: Number(dm.last_message_id || 0),
                isOnline: Number(dm.is_online || 0) === 1,
                isTyping: Number(dm.is_typing || 0) === 1,
            });
        });

        roomList.forEach(function (room) {
            const id = Number(room.id || 0);
            upsertConversation({
                id: id,
                type: 'room',
                name: room.name || ('گروه ' + id),
                avatar: room.avatar || '',
                lastMessageId: Number(room.last_message_id || 0),
                isOfficial: Number(room.is_official || 0) === 1,
            });
        });

        if (q) {
            userList.forEach(function (user) {
                const id = Number(user.id || 0);
                if (!id) {
                    return;
                }
                upsertConversation({
                    id: id,
                    type: 'dm',
                    name: user.username || ('کاربر ' + id),
                    avatar: user.avatar || '',
                    lastMessageId: 0,
                    fromSearch: true,
                });
            });
        }

        const items = Array.from(itemMap.values());

        const filtered = q
            ? items.filter(function (item) {
                return String(item.name || '').toLowerCase().indexOf(q) !== -1;
            })
            : items;

        filtered.sort(function (a, b) {
            const byLastMessage = Number(b.lastMessageId || 0) - Number(a.lastMessageId || 0);
            if (byLastMessage !== 0) {
                return byLastMessage;
            }
            if (a.type !== b.type) {
                return a.type === 'dm' ? -1 : 1;
            }
            return String(a.name || '').localeCompare(String(b.name || ''), 'fa');
        });

        if (!filtered.length) {
            return '<div class="empty-note">گفتگویی پیدا نشد.</div>';
        }

        return filtered.map(function (item) {
            const name = escapeHtml(item.name || '-');
            const avatar = escapeHtml(avatarUrl(item.avatar));
            const active = current && Number(current.id || 0) === Number(item.id || 0) && current.type === item.type;

            return '<div class="conv-item' + (active ? ' active' : '') + '" data-conv-type="' + item.type + '" data-conv-id="' + Number(item.id || 0) + '" data-conv-name="' + name + '" data-conv-avatar="' + avatar + '">' +
                '<img class="avatar" src="' + avatar + '" alt="avatar" width="40" height="40">' +
                '<div class="conv-meta">' +
                '<div class="conv-title">' + name + '</div>' +
                '</div>' +
                '</div>';
        }).join('');
    }

    function renderMemberList(members, options) {
        const list = Array.isArray(members) ? members : [];
        const opts = options || {};
        const canManage = Boolean(opts.canManage);
        const creatorId = Number(opts.creatorId || 0);
        const isAdmin = Boolean(opts.isAdmin);
        const myId = Number(opts.myId || 0);

        if (!list.length) {
            return '<div class="empty-note">عضوی ثبت نشده است.</div>';
        }

        return list.map(function (member) {
            const id = Number(member.id || 0);
            const avatar = escapeHtml(avatarUrl(member.avatar));
            const name = escapeHtml(member.username || ('کاربر ' + id));
            const isCreator = id === creatorId;
            const canRemove = canManage && !isCreator;
            const canAdminAvatar = isAdmin && id !== myId;

            return '<div class="member-row" data-member-id="' + id + '">' +
                '<div class="member-left">' +
                '<img class="avatar" src="' + avatar + '" alt="avatar">' +
                '<div class="member-name">' + name + (isCreator ? ' (سازنده)' : '') + '</div>' +
                '</div>' +
                '<div class="member-actions">' +
                (canAdminAvatar ? '<button class="member-btn" data-member-avatar="' + id + '">آواتار</button>' : '') +
                (canRemove ? '<button class="member-btn" data-member-remove="' + id + '">حذف</button>' : '') +
                '</div>' +
                '</div>';
        }).join('');
    }

    function renderPresetGrid(selectedPath) {
        const selected = String(selectedPath || 'uploads/avatars/1.webp');
        const nodes = [];
        for (let i = 1; i <= 8; i += 1) {
            const path = 'uploads/avatars/' + i + '.webp';
            const isActive = selected === path;
            nodes.push('<img class="preset-item' + (isActive ? ' active' : '') + '" src="' + path + '" data-preset="' + path + '" alt="preset ' + i + '">');
        }
        return nodes.join('');
    }

    window.OOTAA_RENDER = {
        escapeHtml: escapeHtml,
        avatarUrl: avatarUrl,
        normalizeKind: normalizeKind,
        formatTime: formatTime,
        renderMessage: renderMessage,
        renderDmList: renderDmList,
        renderRoomList: renderRoomList,
        renderConversationList: renderConversationList,
        renderMemberList: renderMemberList,
        renderPresetGrid: renderPresetGrid,
        shortText: shortText,
    };
})();
