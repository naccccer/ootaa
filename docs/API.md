# API Contract

Endpoint:

- `POST /ootaa/api.php` (or `/ootaa/public/api.php`)

Routing is action-based:

- request field: `action`
- payload format: `multipart/form-data` (current frontend uses `FormData`)

## Response Shape

Success:

```json
{
  "status": "success",
  "data": {},
  "msg": "optional",
  "message": "optional"
}
```

Error:

```json
{
  "status": "error",
  "error_code": "string",
  "msg": "human message",
  "message": "human message",
  "data": {}
}
```

## Auth and CSRF Rules

- Public actions: `login`, `register`
- All other actions require authenticated session.
- Mutating actions require `csrf_token` in form body (or `X-CSRF-Token` header):
  - `send_message`
  - `edit_message`
  - `delete_message`
  - `create_room`
  - `edit_room`
  - `add_member_by_name`
  - `remove_member`
  - `update_profile`
  - `logout`
  - `typing`
  - `leave_room`
  - `delete_room`

## Actions

- `login`
  - input: `username`, `password`
  - output data: `csrf_token`
- `register`
  - input: `username`, `password`
  - output data: `csrf_token`
- `logout`
- `init_data`
  - output data: `dms`, `rooms`, `my_id`, `is_admin`, `me`, `csrf_token`
- `typing`
- `get_messages`
  - input: `target_id`, `type` (`dm|room`), optional `last_id`, optional `offset`
- `send_message`
  - input: `target_id`, `type`, optional `message`, optional `reply_id`, optional `message_kind`
  - files: optional `file`
- `update_profile`
  - input: optional `username`, optional `password`, optional `avatar_preset`, optional `sound_reset`
  - files: optional `avatar`, optional `sound`
- `delete_message`
  - input: `id`
- `edit_message`
  - input: `id`, `text`
- `create_room`
  - input: `name`, optional `is_official`, optional `members` (JSON array), optional `cover_preset`
  - files: optional `cover`
- `get_room_details`
  - input: `room_id`
- `leave_room`
  - input: `room_id`
- `delete_room`
  - input: `room_id`
- `search_users`
  - input: `q`
- `add_member_by_name`
  - input: `room_id`, `username`
- `remove_member`
  - input: `room_id`, `user_id`
- `edit_room`
  - input: `room_id`, `name`, optional `cover_preset`
  - files: optional `cover`
- `download_file`
  - method: GET or POST supported in current controller
  - input: `message_id`, optional `inline=1`

## Backward Compatibility Notes

- `messages` table may or may not have newer columns in old environments.
- Server code handles missing columns dynamically for:
  - `message_kind`
  - `mime_type`
  - `file_size`
  - `duration_ms`
- Apply migrations in `migrations/` to fully enable attachment metadata.

