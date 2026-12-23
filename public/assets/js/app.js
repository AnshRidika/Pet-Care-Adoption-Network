/**
 * Shared client helpers for GET-only AJAX search/filter forms.
 */
window.apiGet = async function apiGet(action, params) {
    let base = typeof window.APP_BASE === "string" ? window.APP_BASE : "";
    let query = new URLSearchParams({ action: action });
    if (params && typeof params === "object") {
        Object.keys(params).forEach(function (k) {
            if (params[k] !== undefined && params[k] !== null) {
                query.set(k, String(params[k]));
            }
        });
    }
    let res = await fetch(base + "/api.php?" + query.toString(), {
        method: "GET",
        headers: { "Accept": "application/json" },
        credentials: "same-origin"
    });
    let json = await res.json();
    return {
        ok: res.ok && json.success === true,
        status: res.status,
        data: json.data || {},
        message: json.message || "",
        errors: json.errors || {}
    };
};

window.debounce = function debounce(fn, waitMs) {
    let timer = null;
    return function () {
        let args = arguments;
        let ctx = this;
        clearTimeout(timer);
        timer = setTimeout(function () {
            fn.apply(ctx, args);
        }, waitMs || 300);
    };
};

window.el = function el(tag, attrs, text) {
    let node = document.createElement(tag);
    if (attrs && typeof attrs === "object") {
        Object.keys(attrs).forEach(function (k) {
            node.setAttribute(k, String(attrs[k]));
        });
    }
    if (text !== undefined && text !== null) {
        node.textContent = String(text);
    }
    return node;
};
