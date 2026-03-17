(function () {
    'use strict';

    async function readJson(response) {
        const text = await response.text();
        if (!text) {
            return null;
        }

        try {
            return JSON.parse(text);
        } catch (error) {
            return null;
        }
    }

    function appendCsrf(formData, csrf, withCsrf) {
        if (withCsrf && csrf) {
            formData.append('csrf_token', csrf);
        }
    }

    async function post(payload, options) {
        const opts = options || {};
        const csrf = typeof opts.csrf === 'string' ? opts.csrf : '';
        const withCsrf = opts.withCsrf !== false;

        const formData = new FormData();
        Object.keys(payload || {}).forEach(function (key) {
            formData.append(key, payload[key]);
        });
        appendCsrf(formData, csrf, withCsrf);

        try {
            const response = await fetch('api.php', {
                method: 'POST',
                body: formData,
            });
            const data = await readJson(response);
            if (!data) {
                return { status: 'error', msg: 'پاسخ سرور نامعتبر است.' };
            }
            return data;
        } catch (error) {
            return { status: 'error', msg: 'ارتباط با سرور برقرار نشد.' };
        }
    }

    async function postForm(formData, options) {
        const opts = options || {};
        const csrf = typeof opts.csrf === 'string' ? opts.csrf : '';
        const withCsrf = opts.withCsrf !== false;

        appendCsrf(formData, csrf, withCsrf);

        try {
            const response = await fetch('api.php', {
                method: 'POST',
                body: formData,
            });
            const data = await readJson(response);
            if (!data) {
                return { status: 'error', msg: 'پاسخ سرور نامعتبر است.' };
            }
            return data;
        } catch (error) {
            return { status: 'error', msg: 'ارتباط با سرور برقرار نشد.' };
        }
    }

    window.OOTAA_API = {
        post: post,
        postForm: postForm,
    };
})();
