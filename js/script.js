document.addEventListener("DOMContentLoaded", () => {
  const $ = (selector) => document.querySelector(selector);

  const sidebar = $("#sidebar");
  const sidebarNav = $("#sidebarNav");
  const pageContent = $("#pageContent");
  const pageTitle = $("#pageTitle");
  const roleSelect = $("#roleSelect");
  const modal = $("#appModal");
  const modalForm = $("#modalForm");

  const STORAGE_KEY = "sppk_app_data_v2";

  const initialData = {
    employees: [
      { id: 1, name: "Ahmad Rizky", email: "ahmad@sppk.id", division: "IT", position: "Frontend Developer", status: "Aktif" },
      { id: 2, name: "Siti Aisyah", email: "siti@sppk.id", division: "Marketing", position: "Marketing Specialist", status: "Aktif" },
      { id: 3, name: "Budi Santoso", email: "budi@sppk.id", division: "Finance", position: "Finance Officer", status: "Aktif" },
      { id: 4, name: "Dewi Anggraini", email: "dewi@sppk.id", division: "HR", position: "HR Specialist", status: "Aktif" },
      { id: 5, name: "Rizal Pratama", email: "rizal@sppk.id", division: "IT", position: "Backend Developer", status: "Aktif" }
    ],
    targets: [
      { id: 1, employeeId: 1, title: "Menyelesaikan pengembangan dashboard", category: "Proyek", deadline: "2026-12-15", progress: 100, status: "Selesai" },
      { id: 2, employeeId: 1, title: "Menyelesaikan dokumentasi API", category: "Dokumentasi", deadline: "2026-12-10", progress: 75, status: "Berjalan" },
      { id: 3, employeeId: 1, title: "Optimasi performa aplikasi", category: "Teknis", deadline: "2026-12-20", progress: 60, status: "Berjalan" },
      { id: 4, employeeId: 1, title: "Mengikuti pelatihan teknologi", category: "Pengembangan", deadline: "2026-12-25", progress: 0, status: "Belum Dimulai" },
      { id: 5, employeeId: 2, title: "Menyusun strategi pemasaran", category: "Marketing", deadline: "2026-12-18", progress: 80, status: "Berjalan" },
      { id: 6, employeeId: 3, title: "Menyusun laporan keuangan", category: "Finance", deadline: "2026-12-22", progress: 100, status: "Selesai" },
      { id: 7, employeeId: 4, title: "Evaluasi kinerja karyawan", category: "HR", deadline: "2026-12-27", progress: 45, status: "Berjalan" },
      { id: 8, employeeId: 5, title: "Integrasi database aplikasi", category: "Teknis", deadline: "2026-12-30", progress: 30, status: "Berjalan" }
    ],
    assessments: [
      { id: 1, employeeId: 1, period: "Desember 2026", score: 85, date: "2026-12-01", note: "Performa baik dan konsisten." },
      { id: 2, employeeId: 2, period: "Desember 2026", score: 90, date: "2026-12-01", note: "Pencapaian target sangat baik." },
      { id: 3, employeeId: 3, period: "Desember 2026", score: 82, date: "2026-12-01", note: "Perlu meningkatkan ketepatan waktu." },
      { id: 4, employeeId: 1, period: "November 2026", score: 80, date: "2026-11-01", note: "Perlu meningkatkan dokumentasi." }
    ],
    feedback: [
      { id: 1, employeeId: 1, sender: "HR", message: "Pertahankan konsistensi pekerjaan dan tingkatkan dokumentasi proyek.", date: "2026-12-01" },
      { id: 2, employeeId: 2, sender: "HR", message: "Hasil pekerjaan sangat baik. Pertahankan kreativitas.", date: "2026-12-01" }
    ],
    periods: [
      { id: 1, name: "November 2026" },
      { id: 2, name: "Desember 2026" }
    ],
    activities: [
      { id: 1, activity: "Data demo berhasil dimuat", date: "2026-12-01" }
    ],
    currentUserId: 1
  };

  let data;

  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    data = saved ? JSON.parse(saved) : structuredClone(initialData);
  } catch {
    data = structuredClone(initialData);
  }

  if (!Array.isArray(data.periods)) {
    const legacyPeriods = [...new Set((data.assessments || []).map(item => item.period).filter(Boolean))];
    data.periods = legacyPeriods.map((name, index) => ({ id: index + 1, name }));
  }

  let currentRole = "employee";
  let currentPage = "dashboard";
  let performanceChart = null;
  let statusChart = null;
  let modalHandler = null;

  const navigation = {
    employee: [
      { heading: "MENU UTAMA" },
      { id: "dashboard", label: "Dashboard", icon: "▦" },
      { id: "targets", label: "Target & KPI", icon: "◎" },
      { id: "progress", label: "Progress", icon: "▤" },
      { id: "assessment", label: "Self Assessment", icon: "✎" },
      { id: "history", label: "Riwayat Penilaian", icon: "◷" },
      { id: "feedback", label: "Feedback", icon: "✉" }
    ],
    hr: [
      { heading: "MANAJEMEN SDM" },
      { id: "dashboard", label: "Dashboard HR", icon: "▦" },
      { id: "employees", label: "Data Karyawan", icon: "♙" },
      { id: "targets", label: "Target & KPI", icon: "◎" },
      { id: "periods", label: "Periode Penilaian", icon: "◷" },
      { id: "assessments", label: "Penilaian Kinerja", icon: "✎" },
      { id: "feedback", label: "Feedback", icon: "✉" },
      { id: "reports", label: "Laporan Performa", icon: "▤" }
    ],
    admin: [
      { heading: "ADMINISTRASI" },
      { id: "dashboard", label: "Dashboard Perusahaan", icon: "▦" },
      { id: "employees", label: "Data Karyawan", icon: "♙" },
      { id: "users", label: "Manajemen Akun", icon: "♧" },
      { id: "targets", label: "Target & KPI", icon: "◎" },
      { id: "assessments", label: "Penilaian", icon: "✎" },
      { id: "reports", label: "Laporan Perusahaan", icon: "▤" },
      { id: "logs", label: "Log Aktivitas", icon: "◷" }
    ]
  };

  const pageNames = {
    dashboard: "Dashboard",
    targets: "Target & KPI",
    progress: "Progress",
    assessment: "Self Assessment",
    history: "Riwayat Penilaian",
    feedback: "Feedback",
    employees: "Data Karyawan",
    periods: "Periode Penilaian",
    assessments: "Penilaian Kinerja",
    reports: "Laporan Performa",
    users: "Manajemen Akun",
    logs: "Log Aktivitas"
  };

  const roleNames = {
    employee: "Karyawan",
    hr: "HR",
    admin: "Super Admin"
  };

  let apiReady = false;
  let currentUser = null;

  async function apiGet(path) {
    return window.API.get(path);
  }

  async function apiPost(path, body) {
    return window.API.post(path, body);
  }

  async function loadBackendData() {
    if (!window.API) return;

    const me = await apiGet('/me');
    currentUser = me.data || null;

    if (!currentUser) {
      throw new Error('Sesi pengguna tidak ditemukan. Silakan login kembali.');
    }

    const roleRaw = String(currentUser.role || currentUser.role_name || '').toLowerCase();

    currentRole = roleRaw.includes('admin') && !roleRaw.includes('hr')
      ? 'admin'
      : roleRaw.includes('hr')
        ? 'hr'
        : 'employee';

    roleSelect.value = currentRole;
    data.currentUserId = Number(currentUser.id || currentUser.user_id || 0);

    const jobs = currentRole === 'employee'
      ? [apiGet('/profil'), apiGet('/kpi'), apiGet('/feedback')]
      : [apiGet('/karyawan'), apiGet('/assessments'), apiGet('/feedback')];

    const results = await Promise.all(jobs);

    if (currentRole === 'employee') {
      const profile = results[0].data || {};
      const kpi = results[1].data || {};
      const feedback = results[2].data || [];

      const employeeId = Number(profile.employee_id || profile.id || 0);

      data.employees = [{
        id: employeeId,
        userId: data.currentUserId,
        name: profile.name || currentUser.name || 'Karyawan',
        email: profile.email || currentUser.email || '',
        division: profile.division_name || profile.division || '-',
        position: profile.position || '-',
        status: profile.status === 'inactive' ? 'Tidak Aktif' : 'Aktif'
      }];

      data.currentEmployeeId = employeeId;
      data.currentUserId = employeeId;

      data.targets = (kpi.kpi || []).map(item => {
        const progress = Number(
          item.persentase ??
          (Number(item.target)
            ? Number(item.capaian) / Number(item.target) * 100
            : 0)
        );

        return {
          id: Number(item.target_id),
          employeeId,
          title: item.nama,
          category: item.satuan || 'KPI',
          deadline: item.end_date || '',
          progress: Math.max(0, Math.min(100, progress)),
          actualValue: Number(item.capaian || 0),
          targetValue: Number(item.target || 0),
          status: item.status === 'completed' ? 'Selesai' : getStatus(progress),
          period: item.periode
        };
      });

      data.feedback = feedback.map(item => ({
        id: Number(item.id),
        employeeId,
        sender: item.sender_name || 'HR',
        message: item.message,
        date: item.created_at,
        type: item.feedback_type
      }));

      data.assessments = [];
    } else {
      data.employees = (results[0].data || []).map(item => ({
        id: Number(item.id),
        userId: Number(item.user_id),
        name: item.name,
        email: item.email,
        division: item.division_name || '-',
        position: item.position || '-',
        status: ['active', 'aktif'].includes(String(item.status).toLowerCase())
          ? 'Aktif'
          : 'Tidak Aktif',
        employeeCode: item.employee_code,
        divisionId: item.division_id
      }));

      data.assessments = (results[1].data || []).map(item => ({
        id: Number(item.id),
        employeeId: Number(item.employee_id),
        period: item.period_name || '-',
        periodId: Number(item.period_id),
        score: Number(item.total_score || 0),
        date: item.assessed_at || item.created_at,
        note: item.notes || '',
        status: item.status
      }));

      data.feedback = (results[2].data || []).map(item => ({
        id: Number(item.id),
        employeeId: Number(item.employee_id),
        sender: item.sender_name || 'HR',
        message: item.message,
        date: item.created_at,
        type: item.feedback_type
      }));

      data.targets = [];
    }

    data.periods = [
      ...new Map(
        data.assessments
          .filter(x => x.periodId)
          .map(x => [x.periodId, { id: x.periodId, name: x.period }])
      ).values()
    ];

    apiReady = true;
  }

  function saveData() {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
    } catch {
      toast("Data gagal disimpan. Periksa kapasitas penyimpanan browser.", true);
    }
  }

  function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, char => ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#039;"
    })[char]);
  }

  function getEmployee(id) {
    return data.employees.find(employee => employee.id === Number(id));
  }

  function getCurrentEmployee() {
    return getEmployee(data.currentUserId) || data.employees[0];
  }

  function getMyTargets() {
    return data.targets.filter(target => target.employeeId === data.currentUserId);
  }

  function getMyAssessments() {
    return data.assessments.filter(item => item.employeeId === data.currentUserId);
  }

  function averageScore(items) {
    if (!items.length) return 0;

    return Math.round(
      items.reduce((sum, item) => sum + item.score, 0) / items.length
    );
  }

  function getStatus(progress) {
    if (progress >= 100) return "Selesai";
    if (progress > 0) return "Berjalan";
    return "Belum Dimulai";
  }

  function formatDate(value) {
    if (!value) return "-";

    return new Date(value + "T00:00:00").toLocaleDateString("id-ID", {
      day: "numeric",
      month: "short",
      year: "numeric"
    });
  }

  function today() {
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
  }

  function greeting() {
    const hour = new Date().getHours();

    if (hour >= 4 && hour < 11) return "Selamat Pagi";
    if (hour >= 11 && hour < 15) return "Selamat Siang";
    if (hour >= 15 && hour < 18) return "Selamat Sore";

    return "Selamat Malam";
  }

  function initials(name) {
    return name.split(" ").slice(0, 2).map(word => word[0]).join("").toUpperCase();
  }

  function toast(message, error = false) {
    const region = $("#toastRegion");
    const element = document.createElement("div");

    element.className = `toast ${error ? "error" : ""}`;
    element.textContent = message;

    region.appendChild(element);

    setTimeout(() => element.remove(), 3200);
  }

  function statusBadge(status) {
    const classes = {
      "Selesai": "status-success",
      "Berjalan": "status-info",
      "Belum Dimulai": "status-warning",
      "Aktif": "status-success",
      "Tidak Aktif": "status-danger"
    };

    return `<span class="status ${classes[status] || "status-info"}">${escapeHTML(status)}</span>`;
  }

  function statCard(label, value, note, icon) {
    return `
      <article class="card stat-card">
        <div class="stat-top">
          <span class="stat-label">${label}</span>
          <span class="stat-icon">${icon}</span>
        </div>
        <div class="stat-value">${value}</div>
        <div class="stat-note positive">${note}</div>
      </article>
    `;
  }

  function progressBar(value) {
    return `
      <div class="progress-track">
        <div class="progress-fill" style="width:${Math.min(100, Math.max(0, value))}%"></div>
      </div>
    `;
  }

  function sectionHeader(title, description, action = "") {
    return `
      <div class="section-card-header">
        <div>
          <h3>${title}</h3>
          <p>${description}</p>
        </div>
        ${action}
      </div>
    `;
  }

  function renderNavigation() {
    sidebarNav.innerHTML = navigation[currentRole].map(item => {
      if (item.heading) {
        return `<div class="nav-heading">${item.heading}</div>`;
      }

      return `
        <button class="nav-link ${currentPage === item.id ? "active" : ""}"
          data-page="${item.id}">
          <span class="nav-icon">${item.icon}</span>
          <span>${item.label}</span>
        </button>
      `;
    }).join("");

    const user = getCurrentEmployee() || {
      name: currentUser?.name || "Pengguna"
    };

    $("#sidebarName").textContent = user.name;
    $("#sidebarRole").textContent = roleNames[currentRole];
    $("#sidebarAvatar").textContent = initials(user.name);
    $("#topName").textContent = user.name;
    $("#topAvatar").textContent = initials(user.name);
  }

  function updateHeader() {
    pageTitle.textContent = pageNames[currentPage] || "Dashboard";

    $("#currentDate").textContent = new Date().toLocaleDateString("id-ID", {
      day: "numeric",
      month: "long",
      year: "numeric"
    });
  }

  function renderDashboard() {
    if (currentRole === "employee") {
      return renderEmployeeDashboard();
    }

    if (currentRole === "hr") {
      return renderHRDashboard();
    }

    return renderAdminDashboard();
  }

  function renderEmployeeDashboard() {
    const user = getCurrentEmployee();
    const targets = getMyTargets();
    const assessments = getMyAssessments();
    const completed = targets.filter(item => item.progress >= 100).length;
    const ongoing = targets.filter(item => item.progress > 0 && item.progress < 100).length;
    const score = averageScore(assessments);

    return `
      <section class="welcome-banner">
        <div>
          <h2>${greeting()}, ${escapeHTML(user.name)}!</h2>
          <p>Berikut ringkasan performa dan pencapaian Anda.</p>
        </div>
        <span class="welcome-tag">Periode Desember 2026</span>
      </section>

      <section class="grid stats-grid">
        ${statCard("Total Target", targets.length, "Target periode ini", "◎")}
        ${statCard("Target Tercapai", completed, `${targets.length ? Math.round(completed / targets.length * 100) : 0}% dari total target`, "✓")}
        ${statCard("Dalam Proses", ongoing, "Target sedang berjalan", "◷")}
        ${statCard("Skor Performa", `${score}%`, "Performa periode ini", "★")}
      </section>

      <section class="content-grid">
        <article class="card card-padding">
          <div class="card-heading">
            <div>
              <h3>Performance Overview</h3>
              <p>Perkembangan performa Anda</p>
            </div>
            <span class="status status-info">2026</span>
          </div>
          <div class="chart-wrap">
            <canvas id="performanceChart"></canvas>
          </div>
        </article>

        <article class="card card-padding">
          <div class="card-heading">
            <div>
              <h3>Progress Target</h3>
              <p>Ringkasan pencapaian target</p>
            </div>
          </div>
          <div class="goal-list">
            ${targets.slice(0, 5).map(target => `
              <div class="goal-item">
                <div class="goal-top">
                  <strong>${escapeHTML(target.title)}</strong>
                  <span>${target.progress}%</span>
                </div>
                ${progressBar(target.progress)}
                <div class="goal-meta">
                  <span>${escapeHTML(target.category)}</span>
                  <span>${statusBadge(target.status)}</span>
                </div>
              </div>
            `).join("")}
            ${targets.length ? "" : `<div class="empty-state">Belum ada target.</div>`}
          </div>
        </article>
      </section>

      <section class="card section-card">
        ${sectionHeader("Target Terbaru", "Daftar target pekerjaan Anda.", `<button class="btn btn-soft" data-page="targets">Lihat Semua →</button>`)}
        ${renderTargetTable(targets.slice(0, 5), false)}
      </section>

      <section class="card section-card">
        ${sectionHeader("Feedback Terbaru", "Masukan dari HR untuk Anda.")}
        <div class="card-padding">
          ${renderFeedbackItems(data.feedback.filter(item => item.employeeId === user.id).slice(0, 3))}
        </div>
      </section>
    `;
  }

  function renderHRDashboard() {
    const targets = data.targets;
    const completed = targets.filter(item => item.progress >= 100).length;
    const score = averageScore(data.assessments);
    const employees = data.employees.length;

    return `
      <div class="page-heading">
        <div>
          <h2>Ringkasan Performa Karyawan</h2>
          <p>Pantau pencapaian dan produktivitas seluruh karyawan.</p>
        </div>
        <div class="heading-actions">
          <button class="btn btn-primary" data-action="add-assessment">+ Penilaian Baru</button>
        </div>
      </div>

      <section class="grid stats-grid">
        ${statCard("Total Karyawan", employees, "Karyawan terdaftar", "♙")}
        ${statCard("Total Target", targets.length, "Seluruh target aktif", "◎")}
        ${statCard("Target Selesai", completed, `${targets.length ? Math.round(completed / targets.length * 100) : 0}% pencapaian`, "✓")}
        ${statCard("Rata-rata Performa", `${score}%`, "Berdasarkan penilaian", "★")}
      </section>

      <section class="content-grid">
        <article class="card card-padding">
          <div class="card-heading">
            <div>
              <h3>Performa Karyawan</h3>
              <p>Perbandingan skor penilaian</p>
            </div>
          </div>
          <div class="chart-wrap"><canvas id="performanceChart"></canvas></div>
        </article>

        <article class="card card-padding">
          <div class="card-heading">
            <div>
              <h3>Distribusi Target</h3>
              <p>Status seluruh target</p>
            </div>
          </div>
          <div class="chart-wrap"><canvas id="statusChart"></canvas></div>
        </article>
      </section>

      <section class="card section-card">
        ${sectionHeader("Daftar Karyawan", "Ringkasan performa karyawan.", `<button class="btn btn-soft" data-page="employees">Kelola Karyawan →</button>`)}
        ${renderEmployeeTable(data.employees.slice(0, 5))}
      </section>

      <section class="card section-card">
        ${sectionHeader("Penilaian Terbaru", "Riwayat evaluasi kinerja terakhir.")}
        ${renderAssessmentTable(data.assessments.slice(-5).reverse())}
      </section>
    `;
  }

  function renderAdminDashboard() {
    const employees = data.employees.length;
    const targets = data.targets.length;
    const score = averageScore(data.assessments);
    const completed = data.targets.filter(item => item.progress >= 100).length;

    return `
      <div class="page-heading">
        <div>
          <h2>Dashboard Perusahaan</h2>
          <p>Monitoring menyeluruh aktivitas dan performa perusahaan.</p>
        </div>
        <div class="heading-actions">
          <button class="btn btn-primary" data-page="employees">Kelola Data →</button>
        </div>
      </div>

      <section class="grid stats-grid">
        ${statCard("Total Karyawan", employees, "Data karyawan terdaftar", "♙")}
        ${statCard("Total Target", targets, "Seluruh target perusahaan", "◎")}
        ${statCard("Target Selesai", completed, "Target telah tercapai", "✓")}
        ${statCard("Skor Performa", `${score}%`, "Rata-rata penilaian", "★")}
      </section>

      <section class="content-grid">
        <article class="card card-padding">
          <div class="card-heading">
            <div>
              <h3>Performa Perusahaan</h3>
              <p>Skor rata-rata berdasarkan penilaian</p>
            </div>
          </div>
          <div class="chart-wrap"><canvas id="performanceChart"></canvas></div>
        </article>

        <article class="card card-padding">
          <div class="card-heading">
            <div>
              <h3>Aktivitas Target</h3>
              <p>Distribusi pencapaian target</p>
            </div>
          </div>
          <div class="chart-wrap"><canvas id="statusChart"></canvas></div>
        </article>
      </section>

      <section class="card section-card">
        ${sectionHeader("Performa Karyawan", "Ringkasan seluruh karyawan.", `<button class="btn btn-soft" data-page="reports">Lihat Laporan →</button>`)}
        ${renderEmployeeTable(data.employees)}
      </section>
    `;
  }

  function renderTargetTable(targets, showEmployee = false) {
    if (!targets.length) {
      return `<div class="empty-state">Belum ada target yang tersedia.</div>`;
    }

    return `
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Target</th>
              ${showEmployee ? "<th>Karyawan</th>" : ""}
              <th>Kategori</th>
              <th>Deadline</th>
              <th>Progress</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            ${targets.map(target => {
              const employee = getEmployee(target.employeeId);

              const actionButtons = currentRole === "employee"
                ? `<button class="small-action" data-action="update-progress" data-id="${target.id}">Update Progress</button>`
                : `<button class="small-action" data-action="edit-target" data-id="${target.id}">Edit</button>
                   <button class="small-action" data-action="delete-target" data-id="${target.id}">Hapus</button>`;

              return `
                <tr>
                  <td><strong>${escapeHTML(target.title)}</strong></td>
                  ${showEmployee ? `<td>${escapeHTML(employee?.name || "-")}</td>` : ""}
                  <td>${escapeHTML(target.category)}</td>
                  <td>${formatDate(target.deadline)}</td>
                  <td>${target.progress}%</td>
                  <td>${statusBadge(target.status)}</td>
                  <td><div class="table-actions">${actionButtons}</div></td>
                </tr>
              `;
            }).join("")}
          </tbody>
        </table>
      </div>
    `;
  }

  function renderEmployeeTable(employees) {
    if (!employees.length) {
      return `<div class="empty-state">Belum ada karyawan.</div>`;
    }

    return `
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Nama Karyawan</th>
              <th>Email</th>
              <th>Divisi</th>
              <th>Jabatan</th>
              <th>Skor Performa</th>
              <th>Status</th>
              ${currentRole === "admin" || currentRole === "hr" ? "<th>Aksi</th>" : ""}
            </tr>
          </thead>
          <tbody>
            ${employees.map(employee => {
              const score = averageScore(
                data.assessments.filter(item => item.employeeId === employee.id)
              );

              return `
                <tr>
                  <td><strong>${escapeHTML(employee.name)}</strong></td>
                  <td>${escapeHTML(employee.email)}</td>
                  <td>${escapeHTML(employee.division)}</td>
                  <td>${escapeHTML(employee.position)}</td>
                  <td>${score}%</td>
                  <td>${statusBadge(employee.status)}</td>
                  ${currentRole === "admin" || currentRole === "hr" ? `
                    <td>
                      <div class="table-actions">
                        <button class="small-action" data-action="edit-employee" data-id="${employee.id}">Edit</button>
                        <button class="small-action" data-action="delete-employee" data-id="${employee.id}">Hapus</button>
                      </div>
                    </td>` : ""}
                </tr>
              `;
            }).join("")}
          </tbody>
        </table>
      </div>
    `;
  }

  function renderAssessmentTable(items) {
    if (!items.length) {
      return `<div class="empty-state">Belum ada penilaian.</div>`;
    }

    return `
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Karyawan</th>
              <th>Periode</th>
              <th>Skor</th>
              <th>Tanggal</th>
              <th>Catatan</th>
            </tr>
          </thead>
          <tbody>
            ${items.map(item => {
              const employee = getEmployee(item.employeeId);

              return `
                <tr>
                  <td><strong>${escapeHTML(employee?.name || "-")}</strong></td>
                  <td>${escapeHTML(item.period)}</td>
                  <td><strong>${item.score}%</strong></td>
                  <td>${formatDate(item.date)}</td>
                  <td>${escapeHTML(item.note)}</td>
                </tr>
              `;
            }).join("")}
          </tbody>
        </table>
      </div>
    `;
  }

  function renderFeedbackItems(items) {
    if (!items.length) {
      return `<div class="empty-state">Belum ada feedback.</div>`;
    }

    return `
      <div class="feedback-list">
        ${items.map(item => `
          <article class="feedback-item">
            <strong>${escapeHTML(item.sender)}</strong>
            <p>${escapeHTML(item.message)}</p>
            <small>${formatDate(item.date)}</small>
          </article>
        `).join("")}
      </div>
    `;
  }

  function renderTargets() {
    const targets = currentRole === "employee"
      ? getMyTargets()
      : data.targets;

    return `
      <div class="page-heading">
        <div>
          <h2>Target & KPI</h2>
          <p>Kelola dan pantau target kinerja berdasarkan periode penilaian.</p>
        </div>
        <div class="heading-actions">
          ${currentRole !== "employee" ? `<button class="btn btn-primary" data-action="add-target">+ Tambah Target</button>` : ""}
        </div>
      </div>

      <section class="grid stats-grid">
        ${statCard("Total Target", targets.length, "Target tersedia", "◎")}
        ${statCard("Selesai", targets.filter(t => t.progress >= 100).length, "Target tercapai", "✓")}
        ${statCard("Berjalan", targets.filter(t => t.progress > 0 && t.progress < 100).length, "Sedang dikerjakan", "◷")}
        ${statCard("Belum Dimulai", targets.filter(t => t.progress === 0).length, "Menunggu pengerjaan", "○")}
      </section>

      <section class="card section-card">
        ${sectionHeader("Daftar Target", "Informasi target dan capaian kinerja.")}
        ${renderTargetTable(targets, currentRole !== "employee")}
      </section>
    `;
  }

  function renderProgress() {
    const targets = getMyTargets();

    return `
      <div class="page-heading">
        <div>
          <h2>Progress Pekerjaan</h2>
          <p>Perbarui perkembangan target yang sedang Anda kerjakan.</p>
        </div>
      </div>

      <div class="grid stats-grid">
        ${statCard("Total Target", targets.length, "Target pribadi", "◎")}
        ${statCard("Rata-rata Progress", `${targets.length ? Math.round(targets.reduce((sum, t) => sum + t.progress, 0) / targets.length) : 0}%`, "Capaian pekerjaan", "◷")}
        ${statCard("Selesai", targets.filter(t => t.progress === 100).length, "Target tercapai", "✓")}
        ${statCard("Berjalan", targets.filter(t => t.progress > 0 && t.progress < 100).length, "Target sedang dikerjakan", "↗")}
      </div>

      <section class="card section-card">
        ${sectionHeader("Update Progress", "Klik tombol update untuk mengubah persentase pekerjaan.")}
        <div class="card-padding goal-list">
          ${targets.map(target => `
            <div class="goal-item">
              <div class="goal-top">
                <strong>${escapeHTML(target.title)}</strong>
                <span>${target.progress}%</span>
              </div>
              ${progressBar(target.progress)}
              <div class="goal-meta">
                <span>${statusBadge(target.status)}</span>
                <button class="small-action" data-action="update-progress" data-id="${target.id}">Update Progress</button>
              </div>
            </div>
          `).join("")}
          ${targets.length ? "" : `<div class="empty-state">Belum ada target.</div>`}
        </div>
      </section>
    `;
  }

  function renderAssessment() {
    const targets = getMyTargets();
    const assessments = getMyAssessments();
    const activePeriod = data.periods?.[data.periods.length - 1]?.name || "Belum tersedia";

    return `
      <div class="page-heading">
        <div>
          <h2>Self Assessment</h2>
          <p>Lakukan evaluasi mandiri terhadap pencapaian pekerjaan Anda.</p>
        </div>
      </div>

      <section class="card card-padding">
        <div class="card-heading">
          <div>
            <h3>Evaluasi Pencapaian</h3>
            <p>Isi penilaian mandiri berdasarkan hasil pekerjaan.</p>
          </div>
          <span class="status status-info">${escapeHTML(activePeriod)}</span>
        </div>

        <form id="selfAssessmentForm">
          <div class="form-grid">
            <div class="form-field full">
              <label for="selfTarget">Target yang Dievaluasi</label>
              <select class="form-control" name="targetId" id="selfTarget" required>
                ${targets.map(t => `<option value="${t.id}">${escapeHTML(t.title)}</option>`).join("")}
              </select>
            </div>

            <div class="form-field full">
              <label>Penilaian Diri</label>
              <div class="rating-row">
                ${[1, 2, 3, 4, 5].map(value => `
                  <label class="rating-option">
                    <input type="radio" name="rating" value="${value}" ${value === 3 ? "checked" : ""}>
                    ${value} / 5
                  </label>
                `).join("")}
              </div>
            </div>

            <div class="form-field full">
              <label for="selfNote">Catatan Evaluasi</label>
              <textarea class="form-control" id="selfNote" name="note" required placeholder="Jelaskan pencapaian, kendala, dan rencana perbaikan Anda..."></textarea>
            </div>
          </div>

          <div class="modal-actions">
            <button class="btn btn-primary" type="submit" ${targets.length ? "" : "disabled"}>Kirim Self Assessment</button>
          </div>
        </form>
      </section>

      <section class="card section-card">
        ${sectionHeader("Riwayat Evaluasi", "Penilaian yang telah tersimpan.")}
        ${renderAssessmentTable(assessments)}
      </section>
    `;
  }

  function renderHistory() {
    const items = getMyAssessments();

    return `
      <div class="page-heading">
        <div>
          <h2>Riwayat Penilaian</h2>
          <p>Rekam jejak hasil penilaian kinerja Anda.</p>
        </div>
      </div>

      <div class="grid stats-grid">
        ${statCard("Total Penilaian", items.length, "Riwayat tersimpan", "▤")}
        ${statCard("Rata-rata Skor", `${averageScore(items)}%`, "Hasil penilaian", "★")}
        ${statCard("Skor Tertinggi", `${items.length ? Math.max(...items.map(i => i.score)) : 0}%`, "Pencapaian terbaik", "↑")}
        ${statCard("Periode Aktif", "2026", "Tahun penilaian", "◷")}
      </div>

      <section class="card section-card">
        ${sectionHeader("Riwayat Penilaian Saya", "Seluruh hasil evaluasi kinerja.")}
        ${renderAssessmentTable(items.slice().reverse())}
      </section>
    `;
  }
    function renderFeedback() {
    const items = currentRole === "employee"
      ? data.feedback.filter(item => item.employeeId === data.currentUserId)
      : data.feedback;

    return `
      <div class="page-heading">
        <div>
          <h2>Feedback</h2>
          <p>${currentRole === "employee" ? "Lihat masukan dan evaluasi dari HR." : "Berikan masukan kepada karyawan."}</p>
        </div>
        ${currentRole !== "employee" ? `<button class="btn btn-primary" data-action="add-feedback">+ Berikan Feedback</button>` : ""}
      </div>

      <section class="card card-padding">
        <div class="card-heading">
          <div>
            <h3>Daftar Feedback</h3>
            <p>Komunikasi dan evaluasi performa.</p>
          </div>
        </div>
        ${renderFeedbackItems(items.slice().reverse())}
      </section>
    `;
  }

  function renderEmployees() {
    return `
      <div class="page-heading">
        <div>
          <h2>Data Karyawan</h2>
          <p>Kelola informasi karyawan dan divisi perusahaan.</p>
        </div>
        <button class="btn btn-primary" data-action="add-employee">+ Tambah Karyawan</button>
      </div>

      <div class="grid stats-grid">
        ${statCard("Total Karyawan", data.employees.length, "Terdaftar", "♙")}
        ${statCard("Karyawan Aktif", data.employees.filter(e => e.status === "Aktif").length, "Status aktif", "✓")}
        ${statCard("Jumlah Divisi", new Set(data.employees.map(e => e.division)).size, "Divisi terdaftar", "▤")}
        ${statCard("Rata-rata Performa", `${averageScore(data.assessments)}%`, "Seluruh karyawan", "★")}
      </div>

      <section class="card section-card">
        ${sectionHeader("Daftar Karyawan", "Informasi seluruh anggota perusahaan.")}
        ${renderEmployeeTable(data.employees)}
      </section>
    `;
  }

  function renderPeriods() {
    const periods = data.periods || [];

    return `
      <div class="page-heading">
        <div>
          <h2>Periode Penilaian</h2>
          <p>Kelola periode evaluasi dan pantau jumlah penilaian pada setiap periode.</p>
        </div>
        <button class="btn btn-primary" data-action="add-period">+ Tambah Periode</button>
      </div>

      <section class="card section-card">
        ${sectionHeader("Periode Tersedia", "Daftar periode penilaian yang telah dibuat.")}
        <div class="card-padding">
          ${periods.map(period => `
            <div class="goal-item">
              <div class="goal-top">
                <strong>${escapeHTML(period.name)}</strong>
                <span>${data.assessments.filter(a => a.period === period.name).length} penilaian</span>
              </div>
            </div>
          `).join("")}
          ${periods.length ? "" : `<div class="empty-state">Belum ada periode.</div>`}
        </div>
      </section>
    `;
  }

  function renderAssessments() {
    return `
      <div class="page-heading">
        <div>
          <h2>Penilaian Kinerja</h2>
          <p>Kelola hasil evaluasi performa karyawan.</p>
        </div>
        <button class="btn btn-primary" data-action="add-assessment">+ Tambah Penilaian</button>
      </div>

      <div class="grid stats-grid">
        ${statCard("Total Penilaian", data.assessments.length, "Data tersimpan", "▤")}
        ${statCard("Rata-rata Skor", `${averageScore(data.assessments)}%`, "Skor karyawan", "★")}
        ${statCard("Karyawan Dinilai", new Set(data.assessments.map(a => a.employeeId)).size, "Karyawan dievaluasi", "♙")}
        ${statCard("Periode", new Set(data.assessments.map(a => a.period)).size, "Periode tersedia", "◷")}
      </div>

      <section class="card section-card">
        ${sectionHeader("Data Penilaian", "Hasil evaluasi performa seluruh karyawan.")}
        ${renderAssessmentTable(data.assessments.slice().reverse())}
      </section>
    `;
  }

  function renderReports() {
    const rows = data.employees.map(employee => ({
      ...employee,
      score: averageScore(data.assessments.filter(a => a.employeeId === employee.id)),
      total: data.targets.filter(t => t.employeeId === employee.id).length,
      completed: data.targets.filter(t => t.employeeId === employee.id && t.progress === 100).length
    }));

    return `
      <div class="page-heading">
        <div>
          <h2>Laporan Performa</h2>
          <p>Rekapitulasi kinerja berdasarkan karyawan dan divisi.</p>
        </div>
        <button class="btn btn-primary" data-action="export-report">↓ Export CSV</button>
      </div>

      <section class="grid stats-grid">
        ${statCard("Total Karyawan", rows.length, "Data perusahaan", "♙")}
        ${statCard("Rata-rata Skor", `${averageScore(data.assessments)}%`, "Performa keseluruhan", "★")}
        ${statCard("Total Target", data.targets.length, "Seluruh pekerjaan", "◎")}
        ${statCard("Target Selesai", data.targets.filter(t => t.progress === 100).length, "Pencapaian", "✓")}
      </section>

      <section class="card section-card">
        ${sectionHeader("Rekap Performa Karyawan", "Ringkasan pencapaian masing-masing karyawan.")}
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Karyawan</th>
                <th>Divisi</th>
                <th>Skor</th>
                <th>Total Target</th>
                <th>Target Selesai</th>
              </tr>
            </thead>
            <tbody>
              ${rows.map(row => `
                <tr>
                  <td><strong>${escapeHTML(row.name)}</strong></td>
                  <td>${escapeHTML(row.division)}</td>
                  <td>${row.score}%</td>
                  <td>${row.total}</td>
                  <td>${row.completed}</td>
                </tr>
              `).join("")}
            </tbody>
          </table>
        </div>
      </section>
    `;
  }

  function renderUsers() {
    return `
      <div class="page-heading">
        <div>
          <h2>Manajemen Akun</h2>
          <p>Pengelolaan identitas pengguna dalam prototype.</p>
        </div>
        <button class="btn btn-primary" data-action="add-employee">+ Buat Akun Demo</button>
      </div>

      <section class="card section-card">
        ${sectionHeader("Daftar Pengguna", "Akun demo menggunakan data karyawan.")}
        ${renderEmployeeTable(data.employees)}
      </section>

      <section class="card section-card">
        ${sectionHeader("Informasi Hak Akses", "Pembagian akses berdasarkan role.")}
        <div class="card-padding goal-list">
          <div class="goal-item"><strong>Karyawan</strong><p class="form-hint">Melihat target pribadi, memperbarui progress, self-assessment, dan feedback.</p></div>
          <div class="goal-item"><strong>HR</strong><p class="form-hint">Mengelola data karyawan, KPI, periode, penilaian, feedback, dan laporan.</p></div>
          <div class="goal-item"><strong>Super Admin</strong><p class="form-hint">Mengakses dashboard perusahaan, manajemen akun, data, dan laporan.</p></div>
        </div>
      </section>
    `;
  }

  function renderLogs() {
    return `
      <div class="page-heading">
        <div>
          <h2>Log Aktivitas</h2>
          <p>Catatan aktivitas yang dilakukan selama penggunaan prototype.</p>
        </div>
      </div>

      <section class="card section-card">
        ${sectionHeader("Riwayat Aktivitas", "Aktivitas tersimpan di browser.")}
        <div class="table-wrap">
          <table>
            <thead><tr><th>No</th><th>Aktivitas</th><th>Tanggal</th></tr></thead>
            <tbody>
              ${data.activities.slice().reverse().map((item, index) => `
                <tr>
                  <td>${index + 1}</td>
                  <td>${escapeHTML(item.activity)}</td>
                  <td>${formatDate(item.date)}</td>
                </tr>
              `).join("")}
            </tbody>
          </table>
        </div>
      </section>
    `;
  }

  function renderChart() {
    if (performanceChart) {
      performanceChart.destroy();
      performanceChart = null;
    }

    if (statusChart) {
      statusChart.destroy();
      statusChart = null;
    }

    if (typeof Chart === "undefined") return;

    const canvas = $("#performanceChart");
    if (!canvas) return;

    const employees = currentRole === "employee"
      ? [getCurrentEmployee()]
      : data.employees;

    const labels = currentRole === "employee"
      ? ["September", "Oktober", "November", "Desember"]
      : employees.map(e => e.name.split(" ")[0]);

    const values = currentRole === "employee"
      ? [72, 78, 80, averageScore(getMyAssessments())]
      : employees.map(e => averageScore(data.assessments.filter(a => a.employeeId === e.id)));

    performanceChart = new Chart(canvas, {
      type: "line",
      data: {
        labels,
        datasets: [{
          label: "Skor Performa",
          data: values,
          borderColor: "#2563eb",
          backgroundColor: "rgba(37,99,235,.10)",
          borderWidth: 2.5,
          pointRadius: 4,
          pointBackgroundColor: "#2563eb",
          fill: true,
          tension: .35
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false }
        },
        scales: {
          y: {
            min: 0,
            max: 100,
            ticks: { stepSize: 20 },
            grid: { color: "#edf0f5" }
          },
          x: { grid: { display: false } }
        }
      }
    });

    const statusCanvas = $("#statusChart");

    if (statusCanvas) {
      statusChart = new Chart(statusCanvas, {
        type: "doughnut",
        data: {
          labels: ["Selesai", "Berjalan", "Belum Dimulai"],
          datasets: [{
            data: [
              data.targets.filter(t => t.progress >= 100).length,
              data.targets.filter(t => t.progress > 0 && t.progress < 100).length,
              data.targets.filter(t => t.progress === 0).length
            ],
            backgroundColor: ["#059669", "#3b82f6", "#f59e0b"],
            borderWidth: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { position: "bottom" }
          }
        }
      });
    }
  }

  function renderPage() {
    updateHeader();
    renderNavigation();

    const views = {
      dashboard: renderDashboard,
      targets: renderTargets,
      progress: renderProgress,
      assessment: renderAssessment,
      history: renderHistory,
      feedback: renderFeedback,
      employees: renderEmployees,
      periods: renderPeriods,
      assessments: renderAssessments,
      reports: renderReports,
      users: renderUsers,
      logs: renderLogs
    };

    pageContent.innerHTML = (views[currentPage] || renderDashboard)();

    renderChart();
  }

  function navigate(page) {
    const allowed = navigation[currentRole]
      .filter(item => item.id)
      .map(item => item.id);

    if (!allowed.includes(page)) return;

    currentPage = page;
    renderPage();

    sidebar.classList.remove("open");
    $("#sidebarBackdrop").classList.remove("show");
  }

  function logActivity(activity) {
    data.activities.push({
      id: Date.now(),
      activity,
      date: today()
    });

    saveData();
  }

  function openModal(title, fields, handler, eyebrow = "FORMULIR DATA") {
    $("#modalTitle").textContent = title;
    $("#modalEyebrow").textContent = eyebrow;

    modalForm.innerHTML = `
      <div class="form-grid">${fields}</div>
      <div class="modal-actions">
        <button type="button" class="btn" id="cancelModal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Data</button>
      </div>
    `;

    modalHandler = handler;
    modal.showModal();
  }

  function closeModal() {
    modal.close();
    modalHandler = null;
  }

  function field(label, name, value = "", type = "text", required = true) {
    return `
      <div class="form-field full">
        <label for="field-${name}">${label}</label>
        <input
          class="form-control"
          id="field-${name}"
          name="${name}"
          type="${type}"
          value="${escapeHTML(value)}"
          ${required ? "required" : ""}
        >
      </div>
    `;
  }

  function selectField(label, name, options, value = "") {
    return `
      <div class="form-field full">
        <label for="field-${name}">${label}</label>
        <select class="form-control" id="field-${name}" name="${name}" required>
          ${options.map(option => `
            <option value="${escapeHTML(option)}" ${option === value ? "selected" : ""}>
              ${escapeHTML(option)}
            </option>
          `).join("")}
        </select>
      </div>
    `;
  }

  function addTarget(existing = null) {
    toast("Pembuatan dan pengubahan target KPI belum tersedia pada endpoint backend.", true);
    return;

    const target = existing || {};

    if (!data.employees.length) {
      toast("Tambahkan data karyawan terlebih dahulu.", true);
      return;
    }

    const employeeOptions = data.employees.map(e => e.name);

    openModal(
      existing ? "Edit Target" : "Tambah Target",
      field("Nama Target", "title", target.title || "") +
      selectField("Karyawan", "employeeName", employeeOptions, getEmployee(target.employeeId)?.name || employeeOptions[0]) +
      selectField("Kategori", "category", ["Proyek", "Teknis", "Dokumentasi", "Pengembangan", "Marketing", "Finance", "HR"], target.category || "Proyek") +
      field("Deadline", "deadline", target.deadline || today(), "date") +
      field("Progress (%)", "progress", target.progress ?? 0, "number"),
      form => {
        const employee = data.employees.find(e => e.name === form.get("employeeName"));
        const progress = Number(form.get("progress"));

        if (!Number.isFinite(progress) || progress < 0 || progress > 100) {
          toast("Progress harus berupa angka antara 0 sampai 100.", true);
          return false;
        }

        const updated = {
          id: target.id || Date.now(),
          title: form.get("title").trim(),
          employeeId: employee.id,
          category: form.get("category"),
          deadline: form.get("deadline"),
          progress,
          status: getStatus(progress)
        };

        if (existing) {
          data.targets = data.targets.map(t => t.id === target.id ? updated : t);
        } else {
          data.targets.push(updated);
        }

        logActivity(`${existing ? "Mengubah" : "Menambahkan"} target: ${updated.title}`);
        saveData();
        renderPage();
        toast("Data target berhasil disimpan.");
        closeModal();
      }
    );
  }

  function updateProgress(target) {
    openModal(
      "Update Progress",
      field("Target", "title", target.title) +
      field("Progress (%)", "progress", target.progress, "number"),
      form => {
        const progress = Number(form.get("progress"));

        if (!Number.isFinite(progress) || progress < 0 || progress > 100) {
          toast("Progress harus antara 0 sampai 100.", true);
          return false;
        }

        (async () => {
          try {
            const actualValue = target.targetValue > 0
              ? target.targetValue * progress / 100
              : progress;

            await apiPost(`/kpi/${target.id}/progres`, {
              actual_value: actualValue
            });

            target.actualValue = actualValue;
            target.progress = progress;
            target.status = getStatus(progress);

            renderPage();
            toast("Progress berhasil diperbarui ke database.");
            closeModal();
          } catch (error) {
            toast(error.message || "Gagal memperbarui progress.", true);
          }
        })();
      }
    );
  }

  function addEmployee(existing = null) {
    toast("Penambahan dan pengubahan data karyawan belum tersedia pada endpoint backend.", true);
    return;

    const employee = existing || {};

    openModal(
      existing ? "Edit Karyawan" : "Tambah Karyawan",
      field("Nama Lengkap", "name", employee.name || "") +
      field("Email", "email", employee.email || "", "email") +
      selectField("Divisi", "division", ["IT", "Marketing", "Finance", "HR", "Operations"], employee.division || "IT") +
      field("Jabatan", "position", employee.position || "") +
      selectField("Status", "status", ["Aktif", "Tidak Aktif"], employee.status || "Aktif"),
      form => {
        const email = form.get("email").trim().toLowerCase();

        const duplicate = data.employees.some(e =>
          e.email.toLowerCase() === email && e.id !== employee.id
        );

        if (duplicate) {
          toast("Email sudah digunakan.", true);
          return false;
        }

        const updated = {
          id: employee.id || Date.now(),
          name: form.get("name").trim(),
          email,
          division: form.get("division"),
          position: form.get("position").trim(),
          status: form.get("status")
        };

        if (existing) {
          data.employees = data.employees.map(e => e.id === employee.id ? updated : e);
        } else {
          data.employees.push(updated);
        }

        logActivity(`${existing ? "Mengubah" : "Menambahkan"} data karyawan: ${updated.name}`);
        saveData();
        renderPage();
        toast("Data karyawan berhasil disimpan.");
        closeModal();
      }
    );
  }

  function addAssessment() {
    if (!data.employees.length || !data.periods.length) {
      toast("Belum ada karyawan atau periode penilaian aktif di database.", true);
      return;
    }

    openModal(
      "Tambah Penilaian",
      selectField("Karyawan", "employeeId", data.employees.map(e => String(e.id))) +
      selectField("Periode", "periodId", data.periods.map(p => String(p.id))) +
      field("Catatan", "note", "", "text", false),
      form => {
        (async () => {
          try {
            const created = await apiPost('/assessments', {
              employee_id: Number(form.get('employeeId')),
              period_id: Number(form.get('periodId')),
              notes: form.get('note').trim()
            });

            const id = Number(created.data?.id);

            if (id) {
              const detail = await apiGet(`/assessments/${id}`);
              const details = (detail.data?.details || []).map(item => ({
                employee_target_id: Number(item.employee_target_id),
                score: Number(item.score || 0),
                notes: item.notes || ''
              }));

              if (details.length) {
                await apiPost(`/assessments/${id}/details`, { details });
              }
            }

            const refreshed = await apiGet('/assessments');

            data.assessments = (refreshed.data || []).map(item => ({
              id: Number(item.id),
              employeeId: Number(item.employee_id),
              period: item.period_name || '-',
              periodId: Number(item.period_id),
              score: Number(item.total_score || 0),
              date: item.assessed_at || item.created_at,
              note: item.notes || '',
              status: item.status
            }));

            renderPage();
            closeModal();
            toast('Penilaian berhasil dibuat sebagai draft.');
          } catch (error) {
            toast(error.message || 'Gagal membuat penilaian.', true);
          }
        })();
      }
    );
  }

  function addFeedback() {
    if (currentRole === 'employee') return;

    openModal(
      "Berikan Feedback",
      selectField("Karyawan", "employeeId", data.employees.map(e => String(e.id))) +
      selectField("Jenis Feedback", "feedbackType", ["positive", "improvement", "general"], "general") +
      `<div class="form-field full"><label for="field-message">Pesan Feedback</label><textarea class="form-control" id="field-message" name="message" required></textarea></div>`,
      form => {
        (async () => {
          try {
            await apiPost('/feedback', {
              employee_id: Number(form.get('employeeId')),
              message: form.get('message').trim(),
              feedback_type: form.get('feedbackType')
            });

            const result = await apiGet('/feedback');

            data.feedback = (result.data || []).map(item => ({
              id: Number(item.id),
              employeeId: Number(item.employee_id),
              sender: item.sender_name || 'HR',
              message: item.message,
              date: item.created_at,
              type: item.feedback_type
            }));

            renderPage();
            closeModal();
            toast('Feedback berhasil dikirim.');
          } catch (error) {
            toast(error.message || 'Gagal mengirim feedback.', true);
          }
        })();
      }
    );
  }

  function addPeriod() {
    openModal(
      "Tambah Periode",
      field("Nama Periode", "period", "Januari 2027"),
      form => {
        const period = form.get("period").trim();

        if (!period) {
          toast("Nama periode wajib diisi.", true);
          return false;
        }

        if (data.periods.some(item => item.name.toLowerCase() === period.toLowerCase())) {
          toast("Periode tersebut sudah tersedia.", true);
          return false;
        }

        data.periods.push({
          id: Date.now(),
          name: period
        });

        logActivity(`Membuat periode penilaian: ${period}`);
        saveData();
        renderPage();
        toast("Periode berhasil dibuat.");
        closeModal();
      }
    );
  }

  function deleteItem(collection, id, label) {
    if (!confirm(`Yakin ingin menghapus ${label} ini?`)) return;

    data[collection] = data[collection].filter(item => item.id !== Number(id));

    logActivity(`Menghapus ${label}.`);
    saveData();
    renderPage();
    toast(`${label} berhasil dihapus.`);
  }

  function exportReport() {
    const rows = [
      ["Nama", "Email", "Divisi", "Jabatan", "Skor Performa", "Total Target", "Target Selesai"],
      ...data.employees.map(employee => [
        employee.name,
        employee.email,
        employee.division,
        employee.position,
        averageScore(data.assessments.filter(a => a.employeeId === employee.id)),
        data.targets.filter(t => t.employeeId === employee.id).length,
        data.targets.filter(t => t.employeeId === employee.id && t.progress === 100).length
      ])
    ];

    const csv = rows.map(row =>
      row.map(value => `"${String(value).replace(/"/g, '""')}"`).join(",")
    ).join("\n");

    const blob = new Blob(["\uFEFF" + csv], {
      type: "text/csv;charset=utf-8;"
    });

    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");

    link.href = url;
    link.download = "laporan-performa-sppk.csv";
    link.click();

    URL.revokeObjectURL(url);
    toast("Laporan berhasil diekspor.");
  }

  function handleAction(button) {
    const action = button.dataset.action;
    const id = Number(button.dataset.id);

    if (action === "add-target") addTarget();

    if (action === "edit-target") {
      const target = data.targets.find(t => t.id === id);
      if (target) addTarget(target);
    }

    if (action === "update-progress") {
      const target = data.targets.find(t => t.id === id);
      if (target) updateProgress(target);
    }

    if (action === "delete-target") {
      deleteItem("targets", id, "target");
    }

    if (action === "add-employee") addEmployee();

    if (action === "edit-employee") {
      const employee = getEmployee(id);
      if (employee) addEmployee(employee);
    }

    if (action === "delete-employee") {
      if (id === data.currentUserId) {
        toast("Tidak dapat menghapus pengguna yang sedang dipilih.", true);
        return;
      }

      if (!confirm("Hapus karyawan beserta data terkait?")) return;

      data.employees = data.employees.filter(e => e.id !== id);
      data.targets = data.targets.filter(t => t.employeeId !== id);
      data.assessments = data.assessments.filter(a => a.employeeId !== id);
      data.feedback = data.feedback.filter(f => f.employeeId !== id);

      logActivity("Menghapus data karyawan.");
      saveData();
      renderPage();
      toast("Data karyawan dihapus.");
    }

    if (action === "add-assessment") addAssessment();
    if (action === "add-feedback") addFeedback();
    if (action === "add-period") addPeriod();
    if (action === "export-report") exportReport();
  }

  sidebarNav.addEventListener("click", event => {
    const button = event.target.closest("[data-page]");
    if (button) navigate(button.dataset.page);
  });

  pageContent.addEventListener("click", event => {
    const pageButton = event.target.closest("[data-page]");

    if (pageButton) {
      navigate(pageButton.dataset.page);
      return;
    }

    const actionButton = event.target.closest("[data-action]");

    if (actionButton) handleAction(actionButton);
  });

  pageContent.addEventListener("submit", event => {
    if (event.target.id !== "selfAssessmentForm") return;

    event.preventDefault();

    const form = new FormData(event.target);
    const target = data.targets.find(t => t.id === Number(form.get("targetId")));

    if (!target) {
      toast("Target tidak ditemukan.", true);
      return;
    }

    const rating = Number(form.get("rating"));
    const note = form.get("note").trim();

    if (![1, 2, 3, 4, 5].includes(rating)) {
      toast("Pilih penilaian diri antara 1 sampai 5.", true);
      return;
    }

    if (!note) {
      toast("Catatan evaluasi wajib diisi.", true);
      return;
    }

    const period = data.periods?.[data.periods.length - 1]?.name || "Desember 2026";

    data.assessments.push({
      id: Date.now(),
      employeeId: data.currentUserId,
      targetId: target.id,
      period,
      score: rating * 20,
      date: today(),
      note: `Self assessment ${rating}/5: ${note}`
    });

    logActivity("Mengirim self assessment.");
    saveData();
    renderPage();
    toast("Self assessment berhasil dikirim.");
  });

  modalForm.addEventListener("submit", event => {
    event.preventDefault();

    if (modalHandler) {
      const result = modalHandler(new FormData(modalForm));
      if (result === false) return;
    }
  });

  modalForm.addEventListener("click", event => {
    if (event.target.id === "cancelModal") closeModal();
  });

  $("#modalClose").addEventListener("click", closeModal);

  modal.addEventListener("click", event => {
    if (event.target === modal) closeModal();
  });

  roleSelect.disabled = true;

  $("#menuToggle").addEventListener("click", () => {
    sidebar.classList.toggle("open");
    $("#sidebarBackdrop").classList.toggle("show");
  });

  $("#sidebarBackdrop").addEventListener("click", () => {
    sidebar.classList.remove("open");
    $("#sidebarBackdrop").classList.remove("show");
  });

  $("#notificationBtn").addEventListener("click", () => {
    const count = currentRole === "employee"
      ? data.feedback.filter(f => f.employeeId === data.currentUserId).length
      : data.activities.length;

    toast(count ? `Terdapat ${count} informasi tersimpan.` : "Tidak ada notifikasi baru.");
  });

  $("#profileButton").addEventListener("click", () => {
    toast(`Anda masuk sebagai ${roleNames[currentRole]}.`);
  });

  $("#resetDataBtn").addEventListener("click", () => {
    toast("Reset data demo dinonaktifkan karena data berasal dari database.", true);
  });

  (async () => {
    try {
      await loadBackendData();
      renderPage();
    } catch (error) {
      toast(error.message || "Gagal memuat data backend. Periksa server dan sesi login.", true);

      if (typeof window.showLogin === "function") {
        window.showLogin();
      }
    }
  })();
});