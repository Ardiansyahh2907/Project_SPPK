// Samakan host dengan frontend (127.0.0.1) agar cookie session PHP
// terkirim sebagai same-site; localhost vs 127.0.0.1 dianggap beda site.
const API_BASE_URL = "http://127.0.0.1:8000/api";

let csrfToken = null;

const API = {
    setCsrfToken(token) {
        if (token) {
            csrfToken = String(token);
        }
    },

    clearCsrfToken() {
        csrfToken = null;
    },

    async request(endpoint, options = {}) {
        const method = (options.method || "GET").toUpperCase();
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        const isFormData = options.body instanceof FormData;

        const headers = {
            "Accept": "application/json",
            ...options.headers
        };

        if (!isFormData) {
            headers["Content-Type"] = "application/json";
        }

        if (
            !["GET", "HEAD", "OPTIONS"].includes(method) &&
            csrfToken
        ) {
            headers["X-CSRF-Token"] = csrfToken;
        }

        try {
            const response = await fetch(`${API_BASE_URL}${endpoint}`, {
                method,
                credentials: "include",
                headers,
                body: options.body
                    ? (isFormData ? options.body : JSON.stringify(options.body))
                    : undefined,
                signal: controller.signal
            });

            let result;

            try {
                result = await response.json();
            } catch {
                throw new Error("Respons server bukan JSON yang valid.");
            }

            if (!response.ok) {
                const error = new Error(
                    result.message || "Terjadi kesalahan pada server."
                );

                error.status = response.status;
                error.data = result.data;

                if (
                    response.status === 401 &&
                    endpoint !== "/login" &&
                    endpoint !== "/me"
                ) {
                    document.dispatchEvent(
                        new CustomEvent("sppk:unauthorized", {
                            detail: result.message
                        })
                    );
                }

                throw error;
            }

            return result;

        } catch (error) {
            if (error.name === "AbortError") {
                throw new Error("Permintaan ke server melebihi batas waktu.");
            }

            if (error instanceof TypeError) {
                throw new Error(
                    "Tidak dapat terhubung ke server. Periksa koneksi backend."
                );
            }

            throw error;

        } finally {
            clearTimeout(timeout);
        }
    },

    async login(email, password) {
        const result = await this.request("/login", {
            method: "POST",
            body: { email, password }
        });

        this.setCsrfToken(result?.data?.csrf_token);

        return result;
    },

    async logout() {
        try {
            return await this.request("/logout", {
                method: "POST"
            });
        } finally {
            this.clearCsrfToken();
        }
    },

    async me() {
        const result = await this.request("/me");
        this.setCsrfToken(result?.data?.csrf_token);
        return result;
    },

    get(endpoint) {
        return this.request(endpoint);
    },

    post(endpoint, data = {}) {
        return this.request(endpoint, {
            method: "POST",
            body: data
        });
    },

    put(endpoint, data = {}) {
        return this.request(endpoint, {
            method: "PUT",
            body: data
        });
    },

    delete(endpoint) {
        return this.request(endpoint, {
            method: "DELETE"
        });
    }
};

window.API = API;
