
document.addEventListener("DOMContentLoaded", () => {
    const appShell = document.querySelector(".app-shell");
    const roleSelect = document.querySelector("#roleSelect");
    const resetDataBtn = document.querySelector("#resetDataBtn");
    const logoutButton = document.querySelector("#logoutBtn");

    if (!appShell || !roleSelect || !resetDataBtn || !logoutButton) {
        console.error("Elemen utama SPPK tidak ditemukan.");
        return;
    }

    const style = document.createElement("style");

    style.textContent = `
        .sidebar-role {
            display: none !important;
        }

        .auth-screen {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f3f5fa;
            font-family: Inter, sans-serif;
        }

        .auth-card {
            width: 100%;
            max-width: 420px;
            padding: 36px;
            background: white;
            border-radius: 18px;
            box-shadow: 0 15px 45px rgba(25, 41, 83, 0.12);
        }

        .auth-brand {
            margin-bottom: 28px;
            color: #192953;
            font-size: 28px;
            font-weight: 800;
        }

        .auth-card h2 {
            margin: 0 0 8px;
            color: #192953;
        }

        .auth-description {
            margin-bottom: 26px;
            color: #718096;
            font-size: 14px;
        }

        .auth-field {
            margin-bottom: 18px;
        }

        .auth-field label {
            display: block;
            margin-bottom: 8px;
            color: #344054;
            font-size: 13px;
            font-weight: 600;
        }

        .auth-field input {
            box-sizing: border-box;
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce2ec;
            border-radius: 9px;
            outline: none;
            font: inherit;
        }

        .auth-field input:focus {
            border-color: #3267dc;
        }

        .auth-submit {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 9px;
            background: #2862d9;
            color: white;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        .auth-submit:disabled {
            cursor: wait;
            opacity: 0.65;
        }

        .auth-error {
            display: none;
            margin-bottom: 16px;
            padding: 11px;
            border-radius: 8px;
            background: #fff0f0;
            color: #c62828;
            font-size: 13px;
        }
    `;

    document.head.appendChild(style);

    const authScreen = document.createElement("div");
    authScreen.className = "auth-screen";

    authScreen.innerHTML = `
        <div class="auth-card">
            <div class="auth-brand">SPPK.</div>

            <h2>Selamat Datang</h2>

            <p class="auth-description">
                Masuk untuk mengakses Sistem Pemantauan Performa Karyawan.
            </p>

            <div class="auth-error" id="authError"></div>

            <form id="authForm">
                <div class="auth-field">
                    <label for="authEmail">Email</label>
                    <input
                        type="email"
                        id="authEmail"
                        placeholder="nama@email.com"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="authPassword">Password</label>
                    <input
                        type="password"
                        id="authPassword"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button class="auth-submit" id="authSubmit" type="submit">
                    Login
                </button>
            </form>
        </div>
    `;

    document.body.appendChild(authScreen);

    appShell.style.display = "none";
    resetDataBtn.style.display = "none";

    const authForm = document.querySelector("#authForm");
    const authError = document.querySelector("#authError");
    const authSubmit = document.querySelector("#authSubmit");

    function showError(message) {
        authError.textContent = message;
        authError.style.display = "block";
    }

    function hideError() {
        authError.textContent = "";
        authError.style.display = "none";
    }

    function showLogin() {
        appShell.style.display = "none";
        authScreen.style.display = "flex";
        logoutButton.style.display = "none";
    }

    // Dipakai script.js saat pemuatan data backend gagal (mis. sesi berakhir).
    window.showLogin = showLogin;

    document.addEventListener("sppk:unauthorized", event => {
        document.dispatchEvent(new CustomEvent("sppk:logged-out"));
        showLogin();
        showError(
            event.detail ||
            "Sesi Anda telah berakhir. Silakan login kembali."
        );
    });

    function showDashboard(user) {
        const roleName = user.role_name || user.role;

        const roleMap = {
            "Employee": "employee",
            "HR": "hr",
            "Super Admin": "admin"
        };

        const selectedRole = roleMap[roleName];

        if (!selectedRole) {
            showLogin();
            showError(`Role akun tidak dikenali: ${roleName || "kosong"}`);
            return;
        }

        roleSelect.value = selectedRole;
        roleSelect.dispatchEvent(new Event("change"));

        const displayName = user.name || user.email || "Pengguna";

        const avatarText = displayName
            .split(" ")
            .slice(0, 2)
            .map(part => part[0])
            .join("")
            .toUpperCase();

        document.querySelector("#sidebarName").textContent = displayName;
        document.querySelector("#sidebarRole").textContent = roleName;
        document.querySelector("#sidebarAvatar").textContent = avatarText;
        document.querySelector("#topName").textContent = displayName;
        document.querySelector("#topAvatar").textContent = avatarText;

        appShell.style.display = "flex";
        authScreen.style.display = "none";
        logoutButton.style.display = "inline-block";

        // Beri tahu script.js agar memuat data backend lalu me-render halaman.
        // Tanpa ini, halaman pertama setelah login tetap kosong.
        document.dispatchEvent(new CustomEvent("sppk:authenticated", { detail: user }));
    }

    authForm.addEventListener("submit", async event => {
        event.preventDefault();
        hideError();

        const email = document.querySelector("#authEmail").value.trim();
        const password = document.querySelector("#authPassword").value;

        authSubmit.disabled = true;
        authSubmit.textContent = "Memproses...";

        try {
            const result = await API.login(email, password);

            showDashboard(result.data);

            if (authScreen.style.display === "none") {
                authForm.reset();
            }
        } catch (error) {
            showError(error.message);
        } finally {
            authSubmit.disabled = false;
            authSubmit.textContent = "Login";
        }
    });

    logoutButton.addEventListener("click", async () => {
        logoutButton.disabled = true;

        try {
            await API.logout();

            document.dispatchEvent(new CustomEvent("sppk:logged-out"));
            showLogin();
            authForm.reset();
            hideError();
        } catch (error) {
            alert(error.message);
        } finally {
            logoutButton.disabled = false;
        }
    });

    async function checkSession() {
        try {
            const result = await API.me();
            showDashboard(result.data);
        } catch (error) {
            showLogin();

            const isExpired = error.message &&
                error.message.toLowerCase().includes("sesi");

            if (error.status !== 401 || isExpired) {
                showError(error.message);
            }
        }
    }

    checkSession();
});
