const API_BASE_URL = "http://localhost:8000/api";

const API = {
    async request(endpoint, options = {}) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);

        try {
            const response = await fetch(`${API_BASE_URL}${endpoint}`, {
                method: options.method || "GET",
                credentials: "include",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    ...options.headers
                },
                body: options.body
                    ? JSON.stringify(options.body)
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

    login(email, password) {
        return this.request("/login", {
            method: "POST",
            body: { email, password }
        });
    },

    logout() {
        return this.request("/logout", {
            method: "POST"
        });
    },

    me() {
        return this.request("/me");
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
