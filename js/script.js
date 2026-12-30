document.addEventListener("DOMContentLoaded", () => {
  const $ = (selector) => document.querySelector(selector);

  const sidebar = $("#sidebar");
  const sidebarNav = $("#sidebarNav");
  const pageContent = $("#pageContent");
  const pageTitle = $("#pageTitle");
  const roleSelect = $("#roleSelect");
  const modal = $("#appModal");
  const modalForm = $("#modalForm");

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
      { id: "divisions", label: "Data Divisi", icon: "▤" },
      { id: "kpis", label: "Manajemen KPI", icon: "✧" },
      { id: "targets", label: "Target Karyawan", icon: "◎" },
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
      { id: "divisions", label: "Data Divisi", icon: "▤" },
      { id: "kpis", label: "Manajemen KPI", icon: "✧" },
      { id: "targets", label: "Target Karyawan", icon: "◎" },
      { id: "periods", label: "Periode Penilaian", icon: "◷" },
      { id: "assessments", label: "Penilaian Kinerja", icon: "✎" },
      { id: "feedback", label: "Feedback", icon: "✉" },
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
    divisions: "Data Divisi",
    kpis: "Manajemen KPI",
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

  function emptyData() {
    return {
      employees: [],
      targets: [],
      assessments: [],
      selfAssessments: [],
      feedback: [],
      periods: [],
      kpis: [],
      divisions: [],
      users: [],
      roles: [],
      activities: [],
      profile: null,
      kpiScore: 0,
      currentUserId: 0,
      currentEmployeeId: 0
    };
  }

  let data = emptyData();
  let currentRole = "employee";
  let currentPage = "dashboard";
  let currentUser = null;
  let apiReady = false;
  let loginInitPromise = null;
  let performanceChart = null;
  let statusChart = null;
  let modalHandler = null;
  let modalBusy = false;
  let modalSecondaryMode = null;
  let reportFilter = { periodId: "", divisionId: "" };
  let assessmentFilter = "";

  async function apiGet(path) {
    return window.API.get(path);
  }

  async function apiPost(path, body) {
    return window.API.post(path, body);
  }

  async function apiPut(path, body) {
    return window.API.put(path, body);
  }

  async function apiDelete(path) {
    return window.API.delete(path);
  }

  function toNumber(value, fallback = 0) {
    const number = Number(value);
    return Number.isFinite(number) ? number : fallback;
  }

  // =====================================================
  // MAPPING DATA BACKEND -> STATE FRONTEND
  // =====================================================

  function mapEmployee(item) {
    const statusRaw = String(item.status || "active").toLowerCase();

    return {
      id: toNumber(item.id),
      userId: item.user_id ? toNumber(item.user_id) : null,
      divisionId: item.division_id ? toNumber(item.division_id) : null,
      employeeCode: item.employee_code || "",
      name: item.name || "-",
      email: item.email || "",
      phone: item.phone || "",
      hireDate: item.hire_date || "",
      division: item.division_name || item.division || "-",
      position: item.position || "-",
      status: statusRaw === "inactive" ? "Tidak Aktif" : "Aktif"
    };
  }

  function mapPeriod(item) {
    return {
      id: toNumber(item.id),
      name: item.name || "-",
      startDate: item.start_date || "",
      endDate: item.end_date || "",
      status: String(item.status || "planned").toLowerCase()
    };
  }

  function mapKpi(item) {
    return {
      id: toNumber(item.id),
      divisionId: item.division_id ? toNumber(item.division_id) : null,
      division: item.division_name || "-",
      name: item.name || "-",
      description: item.description || "",
      unit: item.measurement_unit || "",
      weight: toNumber(item.weight)
    };
  }

  function mapTarget(item, fallbackEmployeeId = 0) {
    const targetValue = toNumber(item.target_value ?? item.target);
    const rawActual = item.actual_value ?? item.capaian;
    const actualValue = rawActual === null || rawActual === undefined || rawActual === ""
      ? 0
      : toNumber(rawActual);
    const rawProgress = item.persentase !== undefined
      ? toNumber(item.persentase)
      : (targetValue > 0 ? (actualValue / targetValue) * 100 : 0);
    const progress = Math.max(0, Math.min(100, Math.round(rawProgress * 100) / 100));

    return {
      id: toNumber(item.id ?? item.target_id),
      employeeId: toNumber(item.employee_id ?? fallbackEmployeeId),
      employeeName: item.employee_name || "",
      kpiId: toNumber(item.kpi_id),
      title: item.kpi_name || item.nama || "-",
      category: item.satuan || item.measurement_unit || "KPI",
      kpiDescription: item.deskripsi || "",
      periodId: toNumber(item.period_id),
      periodName: item.period_name || item.periode || "-",
      weight: toNumber(item.bobot ?? item.weight),
      targetValue,
      actualValue,
      progress,
      description: item.description || item.keterangan || "",
      rawStatus: item.status || "pending",
      status: progress >= 100 ? "Selesai" : progress > 0 ? "Berjalan" : "Belum Dimulai",
      deadline: item.end_date || ""
    };
  }

  function mapAssessment(item) {
    return {
      id: toNumber(item.id),
      employeeId: toNumber(item.employee_id),
      employeeName: item.employee_name || "",
      employeeCode: item.employee_code || "",
      periodId: toNumber(item.period_id),
      period: item.period_name || "-",
      score: toNumber(item.total_score),
      date: item.assessed_at || item.created_at || "",
      note: item.notes || "",
      status: String(item.status || "draft").toLowerCase(),
      assessorName: item.assessor_name || ""
    };
  }

  function mapSelfAssessment(item, employeeId = 0) {
    return {
      id: toNumber(item.id),
      employeeId: toNumber(item.employee_id ?? employeeId),
      targetId: toNumber(item.employee_target_id),
      periodId: toNumber(item.period_id),
      period: item.period_name || "-",
      kpiName: item.kpi_name || "-",
      rating: toNumber(item.rating),
      notes: item.notes || "",
      date: item.created_at || ""
    };
  }

  function mapFeedback(item, fallbackEmployeeId = 0) {
    return {
      id: toNumber(item.id),
      employeeId: toNumber(item.employee_id ?? fallbackEmployeeId),
      employeeName: item.employee_name || "",
      sender: item.sender_name || "HR",
      message: item.message || "",
      date: item.created_at || "",
      type: item.feedback_type || "general"
    };
  }

  function mapUser(item) {
    return {
      id: toNumber(item.id),
      roleId: toNumber(item.role_id),
      name: item.name || "-",
      email: item.email || "",
      roleName: item.role_name || "-",
      status: String(item.status || "active").toLowerCase()
    };
  }

  function mapActivity(item) {
    return {
      id: toNumber(item.id),
      activity: item.activity || "-",
      details: item.details || "",
      userName: item.user_name || "-",
      roleName: item.role_name || "-",
      ipAddress: item.ip_address || "",
      createdAt: item.created_at || ""
    };
  }

  // =====================================================
  // LOAD DATA DARI BACKEND
  // =====================================================

  async function loadBackendData() {
    if (!window.API) {
      throw new Error("Modul API belum dimuat.");
    }

    const me = await apiGet("/me");
    currentUser = me.data || null;

    if (!currentUser) {
      throw new Error("Sesi pengguna tidak ditemukan. Silakan login kembali.");
    }

    const roleRaw = String(currentUser.role || currentUser.role_name || "").toLowerCase();
    currentRole = roleRaw.includes("admin") && !roleRaw.includes("hr")
      ? "admin"
      : roleRaw.includes("hr")
        ? "hr"
        : "employee";

    roleSelect.value = currentRole;

    const next = emptyData();
    next.currentUserId = toNumber(currentUser.id);

    const [profileResponse, periodsResponse] = await Promise.all([
      apiGet("/profil"),
      apiGet("/periods")
    ]);

    next.profile = profileResponse.data || null;
    next.periods = (periodsResponse.data || []).map(mapPeriod);

    if (currentRole === "employee") {
      const [kpiResponse, feedbackResponse, assessmentResponse, selfResponse] = await Promise.all([
        apiGet("/kpi"),
        apiGet("/feedback"),
        apiGet("/assessments"),
        apiGet("/self-assessments")
      ]);

      const profile = next.profile || {};
      const employeeId = toNumber(profile.employee_id);
      next.currentEmployeeId = employeeId;

      if (employeeId > 0) {
        next.employees = [mapEmployee({
          id: employeeId,
          user_id: currentUser.id,
          division_id: profile.division_id,
          employee_code: profile.employee_code,
          name: profile.employee_name || profile.user_name || currentUser.name,
          position: profile.position,
          email: profile.email || profile.employee_email,
          phone: profile.phone,
          hire_date: profile.hire_date,
          status: profile.status || profile.user_status,
          division_name: profile.division_name
        })];
      } else {
        next.employees = [{
          id: 0,
          userId: next.currentUserId,
          divisionId: null,
          employeeCode: "",
          name: currentUser.name || "Pengguna",
          email: currentUser.email || "",
          phone: "",
          hireDate: "",
          division: "-",
          position: "-",
          status: "Aktif"
        }];
      }

      const kpiData = kpiResponse.data || {};
      next.kpiScore = toNumber(kpiData.skor);
      next.targets = (kpiData.kpi || []).map(item => mapTarget(item, employeeId));
      next.feedback = (feedbackResponse.data || []).map(item => mapFeedback(item, employeeId));
      next.assessments = (assessmentResponse.data || []).map(mapAssessment);
      next.selfAssessments = (selfResponse.data || []).map(item => mapSelfAssessment(item, employeeId));
    } else {
      const [
        employeeResponse,
        assessmentResponse,
        feedbackResponse,
        kpiResponse,
        targetResponse,
        divisionResponse,
        userResponse,
        roleResponse,
        logResponse
      ] = await Promise.all([
        apiGet("/karyawan"),
        apiGet("/assessments"),
        apiGet("/feedback"),
        apiGet("/kpis"),
        apiGet("/employee-targets"),
        apiGet("/divisions"),
        apiGet("/users"),
        apiGet("/roles"),
        apiGet("/activity-logs")
      ]);

      next.employees = (employeeResponse.data || []).map(mapEmployee);
      next.assessments = (assessmentResponse.data || []).map(mapAssessment);
      next.feedback = (feedbackResponse.data || []).map(mapFeedback);
      next.kpis = (kpiResponse.data || []).map(mapKpi);
      next.targets = (targetResponse.data || []).map(item => mapTarget(item));
      const kpiById = new Map(next.kpis.map(kpi => [kpi.id, kpi]));
      next.targets.forEach(target => {
        const kpi = kpiById.get(target.kpiId);
        if (!kpi) return;
        if (!target.weight) target.weight = kpi.weight;
        if (target.category === "KPI" && kpi.unit) target.category = kpi.unit;
      });
      next.divisions = (divisionResponse.data || []).map(item => ({
        id: toNumber(item.id),
        name: item.name || "-",
        description: item.description || ""
      }));
      next.users = (userResponse.data || []).map(mapUser);
      next.roles = (roleResponse.data || []).map(item => ({
        id: toNumber(item.id),
        name: item.name || "-",
        description: item.description || ""
      }));
      next.activities = (logResponse.data || []).map(mapActivity);
      next.currentEmployeeId = next.employees.find(item => item.userId === next.currentUserId)?.id || 0;
    }

    data = next;
    apiReady = true;
  }

  async function refreshData() {
    try {
      await loadBackendData();
      renderPage();
    } catch (error) {
      toast(error.message || "Gagal memuat ulang data dari server.", true);
    }
  }

  // =====================================================
  // UTILITAS
  // =====================================================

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
    return getEmployee(data.currentEmployeeId) || null;
  }

  function getMyTargets() {
    return data.targets.filter(target => target.employeeId === data.currentEmployeeId);
  }

  function getMyAssessments() {
    return data.assessments.filter(item => item.employeeId === data.currentEmployeeId);
  }

  function averageScore(items) {
    if (!items.length) return 0;

    return Math.round(
      items.reduce((sum, item) => sum + toNumber(item.score), 0) / items.length
    );
  }

  function activePeriod() {
    return data.periods.find(period => period.status === "active") || data.periods[0] || null;
  }

  function activePeriodName() {
    return activePeriod()?.name || "Belum ada periode aktif";
  }

  function getEmployeeScore() {
    const items = getMyAssessments();
    return items.length ? averageScore(items) : Math.round(toNumber(data.kpiScore));
  }

  function getStatus(progress) {
    if (progress >= 100) return "Selesai";
    if (progress > 0) return "Berjalan";
    return "Belum Dimulai";
  }

  function parseDate(value) {
    if (!value) return null;

    const raw = String(value).trim();
    const iso = raw.includes(" ") && !raw.includes("T") ? raw.replace(" ", "T") : raw;
    const date = /^\d{4}-\d{2}-\d{2}$/.test(iso)
      ? new Date(`${iso}T00:00:00`)
      : new Date(iso);

    return Number.isNaN(date.getTime()) ? null : date;
  }

  function formatDate(value) {
    const date = parseDate(value);
    if (!date) return "-";

    return date.toLocaleDateString("id-ID", {
      day: "numeric",
      month: "short",
      year: "numeric"
    });
  }

  function formatDateTime(value) {
    const date = parseDate(value);
    if (!date) return "-";

    return `${date.toLocaleDateString("id-ID", {
      day: "numeric",
      month: "short",
      year: "numeric"
    })} ${date.toLocaleTimeString("id-ID", {
      hour: "2-digit",
      minute: "2-digit"
    })}`;
  }

  function formatNumber(value) {
    const number = toNumber(value);
    return Number.isInteger(number)
      ? String(number)
      : number.toLocaleString("id-ID", { maximumFractionDigits: 2 });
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
    const parts = String(name || "SP").trim().split(/\s+/).filter(Boolean);
    return (parts.length ? parts : ["SP"]).slice(0, 2).map(word => word[0]).join("").toUpperCase();
  }

  function toast(message, error = false) {
    const region = $("#toastRegion");
    const element = document.createElement("div");

    element.className = `toast ${error ? "error" : ""}`;
    element.textContent = message;

    region.appendChild(element);

    setTimeout(() => element.remove(), 3200);
  }

  function requireValue(value, message) {
    const result = String(value ?? "").trim();
    if (!result) throw new Error(message);
    return result;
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

  function periodStatusBadge(status) {
    const map = {
      planned: ["Direncanakan", "status-warning"],
      active: ["Aktif", "status-success"],
      completed: ["Selesai", "status-info"]
    };
    const [label, className] = map[status] || [status, "status-info"];
    return `<span class="status ${className}">${escapeHTML(label)}</span>`;
  }

  function assessmentStatusBadge(status) {
    const map = {
      draft: ["Draft", "status-warning"],
      submitted: ["Submitted", "status-info"],
      finalized: ["Finalized", "status-success"]
    };
    const [label, className] = map[status] || [status, "status-info"];
    return `<span class="status ${className}">${escapeHTML(label)}</span>`;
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

  // =====================================================
  // NAVIGASI & HEADER
  // =====================================================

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

    const name = currentUser?.name || getCurrentEmployee()?.name || "Pengguna";

    $("#sidebarName").textContent = name;
    $("#sidebarRole").textContent = roleNames[currentRole];
    $("#sidebarAvatar").textContent = initials(name);
    $("#topName").textContent = name;
    $("#topAvatar").textContent = initials(name);
  }

  function updateHeader() {
    const activeNav = navigation[currentRole].find(item => item.id === currentPage);
    pageTitle.textContent = activeNav?.label || pageNames[currentPage] || "Dashboard";

    $("#currentDate").textContent = new Date().toLocaleDateString("id-ID", {
      day: "numeric",
      month: "long",
      year: "numeric"
    });
  }

  // =====================================================
  // RENDER DASHBOARD
  // =====================================================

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
    const user = getCurrentEmployee() || {
      id: 0,
      name: currentUser?.name || "Pengguna"
    };
    const targets = getMyTargets();
    const assessments = getMyAssessments();
    const completed = targets.filter(item => item.progress >= 100).length;
    const ongoing = targets.filter(item => item.progress > 0 && item.progress < 100).length;
    const score = getEmployeeScore();

    return `
      <section class="welcome-banner">
        <div>
          <h2>${greeting()}, ${escapeHTML(user.name)}!</h2>
          <p>Berikut ringkasan performa dan pencapaian Anda.</p>
        </div>
        <span class="welcome-tag">Periode ${escapeHTML(activePeriodName())}</span>
      </section>

      <section class="grid stats-grid">
        ${statCard("Total Target", targets.length, "Target periode aktif", "◎")}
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
            <span class="status status-info">${escapeHTML(activePeriodName())}</span>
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
            ${targets.length ? "" : `<div class="empty-state">Belum ada target pada periode aktif.</div>`}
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
          ${renderFeedbackItems(data.feedback.filter(item => item.employeeId === data.currentEmployeeId).slice(0, 3))}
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
        ${renderAssessmentTable(data.assessments.slice(0, 5))}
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

  // =====================================================
  // TABEL
  // =====================================================

  function renderTargetTable(targets, showEmployee = false, showActions = true) {
    if (!targets.length) {
      return `<div class="empty-state">Belum ada target yang tersedia.</div>`;
    }

    return `
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>KPI / Target</th>
              ${showEmployee ? "<th>Karyawan</th>" : ""}
              <th>Periode</th>
              <th>Target</th>
              <th>Capaian</th>
              <th>Progress</th>
              <th>Status</th>
              ${showActions ? "<th>Aksi</th>" : ""}
            </tr>
          </thead>
          <tbody>
            ${targets.map(target => {
              const employee = getEmployee(target.employeeId);
              const employeeName = target.employeeName || employee?.name || "-";
              let actionButtons = "";

              if (showActions) {
                if (currentRole === "employee") {
                  actionButtons = `<button class="small-action" data-action="update-progress" data-id="${target.id}">Update Progress</button>`;
                } else {
                  actionButtons = `<button class="small-action" data-action="edit-target" data-id="${target.id}">Edit</button>`;
                  if (currentRole === "admin") {
                    actionButtons += `<button class="small-action" data-action="delete-target" data-id="${target.id}">Hapus</button>`;
                  }
                }
              }

              return `
                <tr>
                  <td><strong>${escapeHTML(target.title)}</strong></td>
                  ${showEmployee ? `<td>${escapeHTML(employeeName)}</td>` : ""}
                  <td>${escapeHTML(target.periodName)}</td>
                  <td>${formatNumber(target.targetValue)} ${escapeHTML(target.category === "KPI" ? "" : target.category)}</td>
                  <td>${formatNumber(target.actualValue)}</td>
                  <td>${target.progress}%</td>
                  <td>${statusBadge(target.status)}</td>
                  ${showActions ? `<td><div class="table-actions">${actionButtons}</div></td>` : ""}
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
              <th>Kode</th>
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
              let actions = "";

              if (currentRole === "admin" || currentRole === "hr") {
                actions = `<button class="small-action" data-action="edit-employee" data-id="${employee.id}">Edit</button>`;
                if (currentRole === "admin") {
                  actions += `<button class="small-action" data-action="delete-employee" data-id="${employee.id}">Hapus</button>`;
                }
              }

              return `
                <tr>
                  <td>${escapeHTML(employee.employeeCode || "-")}</td>
                  <td><strong>${escapeHTML(employee.name)}</strong></td>
                  <td>${escapeHTML(employee.email)}</td>
                  <td>${escapeHTML(employee.division)}</td>
                  <td>${escapeHTML(employee.position)}</td>
                  <td>${score}%</td>
                  <td>${statusBadge(employee.status)}</td>
                  ${currentRole === "admin" || currentRole === "hr" ? `
                    <td>
                      <div class="table-actions">${actions}</div>
                    </td>` : ""}
                </tr>
              `;
            }).join("")}
          </tbody>
        </table>
      </div>
    `;
  }

  function renderAssessmentTable(items, options = {}) {
    if (!items.length) {
      return `<div class="empty-state">Belum ada penilaian.</div>`;
    }

    const showEmployee = options.showEmployee !== undefined
      ? options.showEmployee
      : currentRole !== "employee";
    const showActions = options.showActions !== undefined ? options.showActions : true;

    return `
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              ${showEmployee ? "<th>Karyawan</th>" : ""}
              <th>Periode</th>
              <th>Skor</th>
              <th>Tanggal</th>
              <th>Status</th>
              <th>Catatan</th>
              ${showActions ? "<th>Aksi</th>" : ""}
            </tr>
          </thead>
          <tbody>
            ${items.map(item => {
              const employee = getEmployee(item.employeeId);
              const employeeName = item.employeeName || employee?.name || "-";
              let buttons = `<button class="small-action" data-action="view-assessment" data-id="${item.id}">Detail</button>`;

              if (currentRole !== "employee") {
                if (item.status === "draft") {
                  buttons += `<button class="small-action" data-action="edit-assessment" data-id="${item.id}">Isi Nilai</button>`;
                  buttons += `<button class="small-action" data-action="submit-assessment" data-id="${item.id}">Submit</button>`;
                  if (currentRole === "admin") {
                    buttons += `<button class="small-action" data-action="delete-assessment" data-id="${item.id}">Hapus</button>`;
                  }
                }

                if (item.status === "submitted" && currentRole === "admin") {
                  buttons += `<button class="small-action" data-action="finalize-assessment" data-id="${item.id}">Finalize</button>`;
                }
              }

              return `
                <tr>
                  ${showEmployee ? `<td><strong>${escapeHTML(employeeName)}</strong></td>` : ""}
                  <td>${escapeHTML(item.period)}</td>
                  <td><strong>${item.score ? `${formatNumber(item.score)}%` : "-"}</strong></td>
                  <td>${formatDate(item.date)}</td>
                  <td>${assessmentStatusBadge(item.status)}</td>
                  <td>${escapeHTML(item.note || "-")}</td>
                  ${showActions ? `<td><div class="table-actions">${buttons}</div></td>` : ""}
                </tr>
              `;
            }).join("")}
          </tbody>
        </table>
      </div>
    `;
  }

  function renderSelfAssessmentTable(items) {
    if (!items.length) {
      return `<div class="empty-state">Belum ada self assessment.</div>`;
    }

    return `
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>KPI</th>
              <th>Periode</th>
              <th>Penilaian Diri</th>
              <th>Catatan</th>
              <th>Tanggal</th>
            </tr>
          </thead>
          <tbody>
            ${items.map(item => `
              <tr>
                <td><strong>${escapeHTML(item.kpiName)}</strong></td>
                <td>${escapeHTML(item.period)}</td>
                <td>${item.rating} / 5</td>
                <td>${escapeHTML(item.notes)}</td>
                <td>${formatDateTime(item.date)}</td>
              </tr>
            `).join("")}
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
            <strong>${escapeHTML(item.sender)}${item.employeeName && currentRole !== "employee" ? ` → ${escapeHTML(item.employeeName)}` : ""}</strong>
            <p>${escapeHTML(item.message)}</p>
            <small>${formatDateTime(item.date)}</small>
          </article>
        `).join("")}
      </div>
    `;
  }

  // =====================================================
  // HALAMAN KARYAWAN
  // =====================================================

  function renderTargets() {
    const targets = currentRole === "employee"
      ? getMyTargets()
      : data.targets;

    return `
      <div class="page-heading">
        <div>
          <h2>Target & KPI</h2>
          <p>${currentRole === "employee"
            ? "Pantau target dan capaian KPI Anda pada periode aktif."
            : "Kelola target kinerja karyawan berdasarkan periode penilaian."}</p>
        </div>
        ${currentRole !== "employee" ? `
          <div class="heading-actions">
            <button class="btn btn-primary" data-action="add-target">+ Tambah Target</button>
          </div>` : ""}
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
    const averageProgress = targets.length
      ? Math.round(targets.reduce((sum, t) => sum + t.progress, 0) / targets.length)
      : 0;

    return `
      <div class="page-heading">
        <div>
          <h2>Progress Pekerjaan</h2>
          <p>Perbarui capaian target yang sedang Anda kerjakan.</p>
        </div>
      </div>

      <div class="grid stats-grid">
        ${statCard("Total Target", targets.length, "Target pribadi", "◎")}
        ${statCard("Rata-rata Progress", `${averageProgress}%`, "Capaian pekerjaan", "◷")}
        ${statCard("Selesai", targets.filter(t => t.progress >= 100).length, "Target tercapai", "✓")}
        ${statCard("Berjalan", targets.filter(t => t.progress > 0 && t.progress < 100).length, "Target sedang dikerjakan", "↗")}
      </div>

      <section class="card section-card">
        ${sectionHeader("Update Progress", "Klik tombol update untuk mengisi capaian terbaru.")}
        <div class="card-padding goal-list">
          ${targets.map(target => `
            <div class="goal-item">
              <div class="goal-top">
                <strong>${escapeHTML(target.title)}</strong>
                <span>${target.progress}%</span>
              </div>
              ${progressBar(target.progress)}
              <div class="goal-meta">
                <span>${statusBadge(target.status)} • Target ${formatNumber(target.targetValue)} / Capaian ${formatNumber(target.actualValue)} ${escapeHTML(target.category === "KPI" ? "" : target.category)}</span>
                <button class="small-action" data-action="update-progress" data-id="${target.id}">Update Progress</button>
              </div>
            </div>
          `).join("")}
          ${targets.length ? "" : `<div class="empty-state">Belum ada target pada periode aktif.</div>`}
        </div>
      </section>
    `;
  }

  function renderAssessment() {
    const targets = getMyTargets();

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
          <span class="status status-info">${escapeHTML(activePeriodName())}</span>
        </div>

        <form id="selfAssessmentForm">
          <div class="form-grid">
            <div class="form-field full">
              <label for="selfTarget">Target yang Dievaluasi</label>
              <select class="form-control" name="targetId" id="selfTarget" required>
                ${targets.map(t => `<option value="${t.id}">${escapeHTML(t.title)} (${t.progress}%)</option>`).join("")}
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
              <textarea class="form-control" id="selfNote" name="notes" required placeholder="Jelaskan pencapaian, kendala, dan rencana perbaikan Anda..."></textarea>
            </div>
          </div>

          <div class="modal-actions">
            <button class="btn btn-primary" type="submit" ${targets.length ? "" : "disabled"}>Kirim Self Assessment</button>
          </div>
        </form>
      </section>

      <section class="card section-card">
        ${sectionHeader("Riwayat Self Assessment", "Penilaian mandiri yang telah tersimpan di database.")}
        ${renderSelfAssessmentTable(data.selfAssessments)}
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
        ${statCard("Skor Tertinggi", `${items.length ? Math.round(Math.max(...items.map(i => i.score))) : 0}%`, "Pencapaian terbaik", "↑")}
        ${statCard("Periode Aktif", escapeHTML(activePeriodName()), "Tahun penilaian", "◷")}
      </div>

      <section class="card section-card">
        ${sectionHeader("Riwayat Penilaian Saya", "Seluruh hasil evaluasi kinerja yang telah dikirim.")}
        ${renderAssessmentTable(items, { showEmployee: false })}
      </section>
    `;
  }

  function renderFeedback() {
    const items = currentRole === "employee"
      ? data.feedback.filter(item => item.employeeId === data.currentEmployeeId)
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
        ${renderFeedbackItems(items)}
      </section>
    `;
  }

  // =====================================================
  // HALAMAN MANAJEMEN
  // =====================================================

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
        ${statCard("Jumlah Divisi", data.divisions.length || new Set(data.employees.map(e => e.division)).size, "Divisi terdaftar", "▤")}
        ${statCard("Rata-rata Performa", `${averageScore(data.assessments)}%`, "Seluruh karyawan", "★")}
      </div>

      <section class="card section-card">
        ${sectionHeader("Daftar Karyawan", "Informasi seluruh anggota perusahaan.")}
        ${renderEmployeeTable(data.employees)}
      </section>
    `;
  }

  function renderDivisions() {
    return `
      <div class="page-heading">
        <div>
          <h2>Data Divisi</h2>
          <p>Kelola divisi perusahaan untuk pengelompokan karyawan dan KPI.</p>
        </div>
        <button class="btn btn-primary" data-action="add-division">+ Tambah Divisi</button>
      </div>

      <section class="card section-card">
        ${sectionHeader("Daftar Divisi", "Divisi yang terdaftar di sistem.")}
        ${data.divisions.length ? `
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nama Divisi</th>
                  <th>Deskripsi</th>
                  <th>Jumlah Karyawan</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                ${data.divisions.map(division => {
                  const count = data.employees.filter(e => e.divisionId === division.id).length;
                  return `
                    <tr>
                      <td><strong>${escapeHTML(division.name)}</strong></td>
                      <td>${escapeHTML(division.description || "-")}</td>
                      <td>${count}</td>
                      <td>
                        <div class="table-actions">
                          <button class="small-action" data-action="edit-division" data-id="${division.id}">Edit</button>
                          ${currentRole === "admin" ? `<button class="small-action" data-action="delete-division" data-id="${division.id}">Hapus</button>` : ""}
                        </div>
                      </td>
                    </tr>
                  `;
                }).join("")}
              </tbody>
            </table>
          </div>
        ` : `<div class="empty-state">Belum ada divisi.</div>`}
      </section>
    `;
  }

  function renderKpis() {
    return `
      <div class="page-heading">
        <div>
          <h2>Manajemen KPI</h2>
          <p>Kelola indikator kinerja (KPI) untuk setiap divisi.</p>
        </div>
        <button class="btn btn-primary" data-action="add-kpi">+ Tambah KPI</button>
      </div>

      <section class="card section-card">
        ${sectionHeader("Daftar KPI", "KPI yang dapat ditargetkan kepada karyawan.")}
        ${data.kpis.length ? `
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nama KPI</th>
                  <th>Divisi</th>
                  <th>Satuan</th>
                  <th>Bobot</th>
                  <th>Deskripsi</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                ${data.kpis.map(kpi => `
                  <tr>
                    <td><strong>${escapeHTML(kpi.name)}</strong></td>
                    <td>${escapeHTML(kpi.division)}</td>
                    <td>${escapeHTML(kpi.unit || "-")}</td>
                    <td>${formatNumber(kpi.weight)}%</td>
                    <td>${escapeHTML(kpi.description || "-")}</td>
                    <td>
                      <div class="table-actions">
                        <button class="small-action" data-action="edit-kpi" data-id="${kpi.id}">Edit</button>
                        ${currentRole === "admin" ? `<button class="small-action" data-action="delete-kpi" data-id="${kpi.id}">Hapus</button>` : ""}
                      </div>
                    </td>
                  </tr>
                `).join("")}
              </tbody>
            </table>
          </div>
        ` : `<div class="empty-state">Belum ada KPI.</div>`}
      </section>
    `;
  }

  function renderPeriods() {
    const periods = data.periods || [];

    return `
      <div class="page-heading">
        <div>
          <h2>Periode Penilaian</h2>
          <p>Kelola periode evaluasi dan tentukan periode yang sedang aktif.</p>
        </div>
        <button class="btn btn-primary" data-action="add-period">+ Tambah Periode</button>
      </div>

      <section class="card section-card">
        ${sectionHeader("Periode Tersedia", "Daftar periode penilaian yang telah dibuat.")}
        ${periods.length ? `
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nama Periode</th>
                  <th>Tanggal Mulai</th>
                  <th>Tanggal Selesai</th>
                  <th>Status</th>
                  <th>Jumlah Penilaian</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                ${periods.map(period => `
                  <tr>
                    <td><strong>${escapeHTML(period.name)}</strong></td>
                    <td>${formatDate(period.startDate)}</td>
                    <td>${formatDate(period.endDate)}</td>
                    <td>${periodStatusBadge(period.status)}</td>
                    <td>${data.assessments.filter(a => a.periodId === period.id).length}</td>
                    <td>
                      <div class="table-actions">
                        ${period.status !== "active" ? `<button class="small-action" data-action="activate-period" data-id="${period.id}">Aktifkan</button>` : ""}
                        <button class="small-action" data-action="edit-period" data-id="${period.id}">Edit</button>
                        ${currentRole === "admin" ? `<button class="small-action" data-action="delete-period" data-id="${period.id}">Hapus</button>` : ""}
                      </div>
                    </td>
                  </tr>
                `).join("")}
              </tbody>
            </table>
          </div>
        ` : `<div class="empty-state">Belum ada periode.</div>`}
      </section>
    `;
  }

  function renderAssessments() {
    const statuses = ["draft", "submitted", "finalized"];
    const items = assessmentFilter
      ? data.assessments.filter(item => item.status === assessmentFilter)
      : data.assessments;

    return `
      <div class="page-heading">
        <div>
          <h2>Penilaian Kinerja</h2>
          <p>Kelola hasil evaluasi performa karyawan dari draft hingga final.</p>
        </div>
        <button class="btn btn-primary" data-action="add-assessment">+ Tambah Penilaian</button>
      </div>

      <div class="grid stats-grid">
        ${statCard("Total Penilaian", data.assessments.length, "Data tersimpan", "▤")}
        ${statCard("Rata-rata Skor", `${averageScore(data.assessments)}%`, "Skor karyawan", "★")}
        ${statCard("Karyawan Dinilai", new Set(data.assessments.map(a => a.employeeId)).size, "Karyawan dievaluasi", "♙")}
        ${statCard("Sudah Final", data.assessments.filter(a => a.status === "finalized").length, "Penilaian terkunci", "✓")}
      </div>

      <section class="card section-card">
        ${sectionHeader(
          "Data Penilaian",
          "Alur: Draft → Isi Nilai → Submit → Finalize (Super Admin).",
          `<div class="filter-bar">
            <select class="form-control" id="assessmentStatusFilter">
              <option value="">Semua Status</option>
              ${statuses.map(s => `<option value="${s}" ${assessmentFilter === s ? "selected" : ""}>${s.charAt(0).toUpperCase() + s.slice(1)}</option>`).join("")}
            </select>
          </div>`
        )}
        ${renderAssessmentTable(items)}
      </section>
    `;
  }

  function getReportData() {
    const periodId = reportFilter.periodId ? Number(reportFilter.periodId) : 0;
    const divisionId = reportFilter.divisionId ? Number(reportFilter.divisionId) : 0;

    const employees = data.employees.filter(employee => !divisionId || employee.divisionId === divisionId);
    const employeeIds = new Set(employees.map(employee => employee.id));
    const assessments = data.assessments.filter(item =>
      (!periodId || item.periodId === periodId) && employeeIds.has(item.employeeId)
    );
    const targets = data.targets.filter(item =>
      (!periodId || item.periodId === periodId) && employeeIds.has(item.employeeId)
    );

    const rows = employees.map(employee => ({
      ...employee,
      score: averageScore(assessments.filter(item => item.employeeId === employee.id)),
      total: targets.filter(item => item.employeeId === employee.id).length,
      completed: targets.filter(item => item.employeeId === employee.id && item.progress >= 100).length
    }));

    return { rows, assessments, targets, employees };
  }

  function renderReports() {
    const { rows, assessments, targets } = getReportData();

    return `
      <div class="page-heading">
        <div>
          <h2>Laporan Performa</h2>
          <p>Rekapitulasi kinerja berdasarkan karyawan, divisi, dan periode.</p>
        </div>
        <button class="btn btn-primary" data-action="export-report">↓ Export CSV</button>
      </div>

      <section class="grid stats-grid">
        ${statCard("Total Karyawan", rows.length, "Data perusahaan", "♙")}
        ${statCard("Rata-rata Skor", `${averageScore(assessments)}%`, "Performa keseluruhan", "★")}
        ${statCard("Total Target", targets.length, "Seluruh pekerjaan", "◎")}
        ${statCard("Target Selesai", targets.filter(t => t.progress >= 100).length, "Pencapaian", "✓")}
      </section>

      <section class="card section-card">
        ${sectionHeader(
          "Rekap Performa Karyawan",
          "Ringkasan pencapaian masing-masing karyawan.",
          `<div class="filter-bar">
            <select class="form-control" id="reportPeriodFilter">
              <option value="">Semua Periode</option>
              ${data.periods.map(period => `<option value="${period.id}" ${String(reportFilter.periodId) === String(period.id) ? "selected" : ""}>${escapeHTML(period.name)}</option>`).join("")}
            </select>
            <select class="form-control" id="reportDivisionFilter">
              <option value="">Semua Divisi</option>
              ${data.divisions.map(division => `<option value="${division.id}" ${String(reportFilter.divisionId) === String(division.id) ? "selected" : ""}>${escapeHTML(division.name)}</option>`).join("")}
            </select>
          </div>`
        )}
        ${rows.length ? `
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
        ` : `<div class="empty-state">Tidak ada data untuk filter yang dipilih.</div>`}
      </section>
    `;
  }

  function renderUsers() {
    return `
      <div class="page-heading">
        <div>
          <h2>Manajemen Akun</h2>
          <p>Kelola akun pengguna, role, dan status akses sistem.</p>
        </div>
        <button class="btn btn-primary" data-action="add-user">+ Tambah Akun</button>
      </div>

      <section class="card section-card">
        ${sectionHeader("Daftar Pengguna", "Seluruh akun yang terdaftar di sistem.")}
        ${data.users.length ? `
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nama</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                ${data.users.map(user => `
                  <tr>
                    <td><strong>${escapeHTML(user.name)}</strong></td>
                    <td>${escapeHTML(user.email)}</td>
                    <td>${escapeHTML(user.roleName)}</td>
                    <td>${user.status === "active" ? statusBadge("Aktif") : statusBadge("Tidak Aktif")}</td>
                    <td>
                      <div class="table-actions">
                        <button class="small-action" data-action="edit-user" data-id="${user.id}">Edit</button>
                        ${user.id !== data.currentUserId ? `<button class="small-action" data-action="delete-user" data-id="${user.id}">Hapus</button>` : ""}
                      </div>
                    </td>
                  </tr>
                `).join("")}
              </tbody>
            </table>
          </div>
        ` : `<div class="empty-state">Belum ada pengguna.</div>`}
      </section>

      <section class="card section-card">
        ${sectionHeader("Informasi Hak Akses", "Pembagian akses berdasarkan role.")}
        <div class="card-padding goal-list">
          <div class="goal-item"><strong>Employee</strong><p class="form-hint">Melihat target pribadi, memperbarui progress, self-assessment, riwayat penilaian, dan feedback.</p></div>
          <div class="goal-item"><strong>HR</strong><p class="form-hint">Mengelola karyawan, divisi, KPI, target, periode, penilaian (draft & submit), feedback, dan laporan.</p></div>
          <div class="goal-item"><strong>Super Admin</strong><p class="form-hint">Akses penuh termasuk manajemen akun, finalisasi penilaian, penghapusan data, dan log aktivitas.</p></div>
        </div>
      </section>
    `;
  }

  function renderLogs() {
    const items = data.activities || [];

    return `
      <div class="page-heading">
        <div>
          <h2>Log Aktivitas</h2>
          <p>Catatan aktivitas pengguna yang tersimpan di database.</p>
        </div>
      </div>

      <section class="card section-card">
        ${sectionHeader("Riwayat Aktivitas", "Aktivitas terbaru yang tercatat di sistem.")}
        ${items.length ? `
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>No</th>
                  <th>Waktu</th>
                  <th>Pengguna</th>
                  <th>Role</th>
                  <th>Aktivitas</th>
                  <th>Detail</th>
                  <th>IP</th>
                </tr>
              </thead>
              <tbody>
                ${items.map((item, index) => `
                  <tr>
                    <td>${index + 1}</td>
                    <td>${formatDateTime(item.createdAt)}</td>
                    <td>${escapeHTML(item.userName || "-")}</td>
                    <td>${escapeHTML(item.roleName || "-")}</td>
                    <td><strong>${escapeHTML(item.activity)}</strong></td>
                    <td>${escapeHTML(item.details || "-")}</td>
                    <td>${escapeHTML(item.ipAddress || "-")}</td>
                  </tr>
                `).join("")}
              </tbody>
            </table>
          </div>
        ` : `<div class="empty-state">Belum ada aktivitas.</div>`}
      </section>
    `;
  }

  // =====================================================
  // CHART & RENDER HALAMAN
  // =====================================================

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

    let labels;
    let values;

    if (currentRole === "employee") {
      const myAssessments = getMyAssessments().slice().sort((a, b) => a.id - b.id);

      if (myAssessments.length) {
        labels = myAssessments.map(item => item.period);
        values = myAssessments.map(item => Math.round(item.score));
      } else {
        labels = [activePeriodName()];
        values = [Math.round(toNumber(data.kpiScore))];
      }
    } else {
      labels = data.employees.map(employee => employee.name.split(" ")[0]);
      values = data.employees.map(employee =>
        averageScore(data.assessments.filter(item => item.employeeId === employee.id))
      );
    }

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
      divisions: renderDivisions,
      kpis: renderKpis,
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

  // =====================================================
  // MODAL & FORM HELPERS
  // =====================================================

  function openModal(title, fields, handler, eyebrow = "FORMULIR DATA", options = {}) {
    const {
      wide = false,
      submitLabel = "Simpan Data",
      secondary = null,
      buttonsHtml = ""
    } = options;

    $("#modalTitle").textContent = title;
    $("#modalEyebrow").textContent = eyebrow;
    modal.classList.toggle("modal-wide", Boolean(wide));

    modalForm.innerHTML = `
      <div class="form-grid">${fields}</div>
      <div class="modal-actions">
        <button type="button" class="btn" id="cancelModal">Batal</button>
        ${buttonsHtml}
        ${secondary ? `<button type="button" class="btn btn-soft" data-secondary-mode="${escapeHTML(secondary.mode || "secondary")}">${escapeHTML(secondary.label)}</button>` : ""}
        <button type="submit" class="btn btn-primary">${escapeHTML(submitLabel)}</button>
      </div>
    `;

    modalHandler = handler;

    if (!modal.open) {
      modal.showModal();
    }
  }

  function openInfoModal(title, bodyHtml, eyebrow = "DETAIL DATA") {
    $("#modalTitle").textContent = title;
    $("#modalEyebrow").textContent = eyebrow;
    modal.classList.add("modal-wide");

    modalForm.innerHTML = `
      ${bodyHtml}
      <div class="modal-actions">
        <button type="button" class="btn btn-primary" id="cancelModal">Tutup</button>
      </div>
    `;

    modalHandler = null;

    if (!modal.open) {
      modal.showModal();
    }
  }

  function closeModal() {
    if (modal.open) modal.close();
    modalHandler = null;
    modal.classList.remove("modal-wide");
  }

  function field(label, name, value = "", type = "text", required = true, extra = "") {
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
          ${extra}
        >
      </div>
    `;
  }

  function textareaField(label, name, value = "", required = false, placeholder = "") {
    return `
      <div class="form-field full">
        <label for="field-${name}">${label}</label>
        <textarea
          class="form-control"
          id="field-${name}"
          name="${name}"
          placeholder="${escapeHTML(placeholder)}"
          ${required ? "required" : ""}
        >${escapeHTML(value)}</textarea>
      </div>
    `;
  }

  function selectField(label, name, options, value = "", required = true, placeholder = null) {
    const normalized = options.map(option => {
      if (option && typeof option === "object") {
        return { value: String(option.value), label: option.label ?? String(option.value) };
      }
      return { value: String(option), label: String(option) };
    });

    return `
      <div class="form-field full">
        <label for="field-${name}">${label}</label>
        <select class="form-control" id="field-${name}" name="${name}" ${required ? "required" : ""}>
          ${placeholder !== null ? `<option value="">${escapeHTML(placeholder)}</option>` : ""}
          ${normalized.map(option => `
            <option value="${escapeHTML(option.value)}" ${String(option.value) === String(value) ? "selected" : ""}>
              ${escapeHTML(option.label)}
            </option>
          `).join("")}
        </select>
      </div>
    `;
  }

  // =====================================================
  // CRUD: PERIODE
  // =====================================================

  function openPeriodModal(existing = null) {
    const period = existing || {};
    const statusOptions = [
      { value: "planned", label: "Direncanakan (planned)" },
      { value: "active", label: "Aktif (active)" },
      { value: "completed", label: "Selesai (completed)" }
    ];

    openModal(
      existing ? "Edit Periode" : "Tambah Periode",
      field("Nama Periode", "name", period.name || "", "text", true, 'placeholder="Contoh: Januari 2027"') +
      field("Tanggal Mulai", "start_date", period.startDate || today(), "date") +
      field("Tanggal Selesai", "end_date", period.endDate || today(), "date") +
      selectField("Status", "status", statusOptions, period.status || "planned"),
      async form => {
        const payload = {
          name: requireValue(form.get("name"), "Nama periode wajib diisi."),
          start_date: requireValue(form.get("start_date"), "Tanggal mulai wajib diisi."),
          end_date: requireValue(form.get("end_date"), "Tanggal selesai wajib diisi."),
          status: form.get("status") || "planned"
        };

        if (payload.end_date < payload.start_date) {
          throw new Error("Tanggal selesai tidak boleh lebih awal dari tanggal mulai.");
        }

        if (existing) {
          await apiPut(`/periods/${existing.id}`, payload);
        } else {
          await apiPost("/periods", payload);
        }

        closeModal();
        await refreshData();
        toast(existing ? "Periode berhasil diperbarui." : "Periode berhasil ditambahkan.");
      },
      existing ? "EDIT PERIODE" : "FORMULIR PERIODE"
    );
  }

  async function activatePeriod(period) {
    if (!confirm(`Jadikan periode "${period.name}" sebagai periode aktif?`)) return;

    try {
      const others = data.periods.filter(item => item.id !== period.id && item.status === "active");

      for (const other of others) {
        await apiPut(`/periods/${other.id}`, {
          name: other.name,
          start_date: other.startDate,
          end_date: other.endDate,
          status: "completed"
        });
      }

      await apiPut(`/periods/${period.id}`, {
        name: period.name,
        start_date: period.startDate,
        end_date: period.endDate,
        status: "active"
      });

      await refreshData();
      toast(`Periode ${period.name} berhasil diaktifkan.`);
    } catch (error) {
      toast(error.message || "Gagal mengaktifkan periode.", true);
    }
  }

  // =====================================================
  // CRUD: KPI
  // =====================================================

  function openKpiModal(existing = null) {
    const kpi = existing || {};
    const divisionOptions = [
      { value: "", label: "Global / Semua Divisi" },
      ...data.divisions.map(division => ({ value: String(division.id), label: division.name }))
    ];

    openModal(
      existing ? "Edit KPI" : "Tambah KPI",
      field("Nama KPI", "name", kpi.name || "") +
      selectField("Divisi", "division_id", divisionOptions, kpi.divisionId ? String(kpi.divisionId) : "", false) +
      field("Satuan Pengukuran", "measurement_unit", kpi.unit || "", "text", false, 'placeholder="Contoh: tugas, poin, persen"') +
      field("Bobot (%)", "weight", kpi.weight ?? 0, "number", true, 'min="0" max="100" step="0.01"') +
      textareaField("Deskripsi", "description", kpi.description || ""),
      async form => {
        const weightRaw = form.get("weight");
        const weight = Number(weightRaw);

        if (weightRaw === "" || !Number.isFinite(weight) || weight < 0 || weight > 100) {
          throw new Error("Bobot KPI harus antara 0 sampai 100.");
        }

        const payload = {
          name: requireValue(form.get("name"), "Nama KPI wajib diisi."),
          division_id: form.get("division_id") ? Number(form.get("division_id")) : null,
          measurement_unit: String(form.get("measurement_unit") || "").trim(),
          weight,
          description: String(form.get("description") || "").trim()
        };

        if (existing) {
          await apiPut(`/kpis/${existing.id}`, payload);
        } else {
          await apiPost("/kpis", payload);
        }

        closeModal();
        await refreshData();
        toast(existing ? "KPI berhasil diperbarui." : "KPI berhasil ditambahkan.");
      },
      existing ? "EDIT KPI" : "FORMULIR KPI"
    );
  }

  // =====================================================
  // CRUD: DIVISI
  // =====================================================

  function openDivisionModal(existing = null) {
    const division = existing || {};

    openModal(
      existing ? "Edit Divisi" : "Tambah Divisi",
      field("Nama Divisi", "name", division.name || "") +
      textareaField("Deskripsi", "description", division.description || ""),
      async form => {
        const payload = {
          name: requireValue(form.get("name"), "Nama divisi wajib diisi."),
          description: String(form.get("description") || "").trim()
        };

        if (existing) {
          await apiPut(`/divisions/${existing.id}`, payload);
        } else {
          await apiPost("/divisions", payload);
        }

        closeModal();
        await refreshData();
        toast(existing ? "Divisi berhasil diperbarui." : "Divisi berhasil ditambahkan.");
      },
      existing ? "EDIT DIVISI" : "FORMULIR DIVISI"
    );
  }

  // =====================================================
  // CRUD: TARGET KARYAWAN
  // =====================================================

  function openTargetModal(existing = null) {
    const target = existing || {};

    if (!data.employees.length) {
      toast("Tambahkan data karyawan terlebih dahulu.", true);
      return;
    }
    if (!data.kpis.length) {
      toast("Tambahkan data KPI terlebih dahulu.", true);
      return;
    }
    if (!data.periods.length) {
      toast("Tambahkan data periode terlebih dahulu.", true);
      return;
    }

    const employeeOptions = data.employees.map(employee => ({
      value: String(employee.id),
      label: `${employee.name} (${employee.employeeCode || "-"})`
    }));
    const kpiOptions = data.kpis.map(kpi => ({
      value: String(kpi.id),
      label: `${kpi.name}${kpi.division && kpi.division !== "-" ? ` — ${kpi.division}` : ""}`
    }));
    const periodOptions = data.periods.map(period => ({
      value: String(period.id),
      label: `${period.name} [${period.status}]`
    }));
    const defaultPeriod = activePeriod() || data.periods[0];

    openModal(
      existing ? "Edit Target" : "Tambah Target",
      selectField("Karyawan", "employeeId", employeeOptions, target.employeeId ? String(target.employeeId) : employeeOptions[0].value) +
      selectField("KPI", "kpiId", kpiOptions, target.kpiId ? String(target.kpiId) : kpiOptions[0].value) +
      selectField("Periode", "periodId", periodOptions, target.periodId ? String(target.periodId) : String(defaultPeriod.id)) +
      field("Nilai Target", "targetValue", target.targetValue ?? "", "number", true, 'min="0" step="0.01"') +
      textareaField("Keterangan", "description", target.description || ""),
      async form => {
        const targetRaw = form.get("targetValue");
        const targetValue = Number(targetRaw);

        if (targetRaw === "" || !Number.isFinite(targetValue) || targetValue < 0) {
          throw new Error("Nilai target harus berupa angka dan tidak boleh negatif.");
        }

        const payload = {
          employee_id: Number(form.get("employeeId")),
          kpi_id: Number(form.get("kpiId")),
          period_id: Number(form.get("periodId")),
          target_value: targetValue,
          description: String(form.get("description") || "").trim()
        };

        if (existing) {
          await apiPut(`/employee-targets/${existing.id}`, payload);
        } else {
          await apiPost("/employee-targets", payload);
        }

        closeModal();
        await refreshData();
        toast(existing ? "Target berhasil diperbarui." : "Target berhasil ditambahkan.");
      },
      existing ? "EDIT TARGET KARYAWAN" : "FORMULIR TARGET KARYAWAN"
    );
  }

  function openProgressModal(target) {
    openModal(
      "Update Progress",
      `<div class="form-field full">
        <label>KPI</label>
        <div><strong>${escapeHTML(target.title)}</strong> — target ${formatNumber(target.targetValue)} ${escapeHTML(target.category === "KPI" ? "" : target.category)}</div>
      </div>` +
      field("Capaian Saat Ini", "actualValue", target.actualValue ?? 0, "number", true, 'min="0" step="0.01"'),
      async form => {
        const raw = form.get("actualValue");
        const actualValue = Number(raw);

        if (raw === "" || !Number.isFinite(actualValue) || actualValue < 0) {
          throw new Error("Capaian harus berupa angka dan tidak boleh negatif.");
        }

        await apiPost(`/kpi/${target.id}/progres`, { actual_value: actualValue });
        closeModal();
        await refreshData();
        toast("Progress berhasil diperbarui.");
      },
      "UPDATE PROGRESS KPI"
    );
  }

  // =====================================================
  // CRUD: KARYAWAN
  // =====================================================

  function openEmployeeModal(existing = null) {
    const employee = existing || {};

    if (!data.divisions.length) {
      toast("Tambahkan data divisi terlebih dahulu.", true);
      return;
    }

    const divisionOptions = data.divisions.map(division => ({
      value: String(division.id),
      label: division.name
    }));
    const userOptions = data.users.map(user => ({
      value: String(user.id),
      label: `${user.name} (${user.email})`
    }));
    const statusValue = employee.status === "Tidak Aktif" ? "inactive" : "active";

    openModal(
      existing ? "Edit Karyawan" : "Tambah Karyawan",
      field("Kode Karyawan", "employee_code", employee.employeeCode || "", "text", true, 'placeholder="Contoh: EMP005"') +
      field("Nama Lengkap", "name", employee.name || "") +
      field("Email", "email", employee.email || "", "email", false) +
      field("Jabatan", "position", employee.position || "") +
      selectField("Divisi", "division_id", divisionOptions, employee.divisionId ? String(employee.divisionId) : divisionOptions[0].value) +
      selectField("Akun Pengguna", "user_id", userOptions, employee.userId ? String(employee.userId) : "", false, "Tidak dihubungkan") +
      field("Telepon", "phone", employee.phone || "", "text", false) +
      field("Tanggal Masuk", "hire_date", employee.hireDate || "", "date", false) +
      selectField("Status", "status", [
        { value: "active", label: "Aktif" },
        { value: "inactive", label: "Tidak Aktif" }
      ], statusValue),
      async form => {
        const payload = {
          employee_code: requireValue(form.get("employee_code"), "Kode karyawan wajib diisi."),
          name: requireValue(form.get("name"), "Nama karyawan wajib diisi."),
          email: String(form.get("email") || "").trim(),
          position: requireValue(form.get("position"), "Jabatan wajib diisi."),
          division_id: form.get("division_id") ? Number(form.get("division_id")) : null,
          user_id: form.get("user_id") ? Number(form.get("user_id")) : null,
          phone: String(form.get("phone") || "").trim(),
          hire_date: String(form.get("hire_date") || "").trim(),
          status: form.get("status") || "active"
        };

        if (existing) {
          await apiPut(`/karyawan/${existing.id}`, payload);
        } else {
          await apiPost("/karyawan", payload);
        }

        closeModal();
        await refreshData();
        toast(existing ? "Data karyawan berhasil diperbarui." : "Data karyawan berhasil ditambahkan.");
      },
      existing ? "EDIT KARYAWAN" : "FORMULIR KARYAWAN"
    );
  }

  // =====================================================
  // CRUD: FEEDBACK
  // =====================================================

  function openFeedbackModal() {
    if (!data.employees.length) {
      toast("Belum ada karyawan.", true);
      return;
    }

    const employeeOptions = data.employees.map(employee => ({
      value: String(employee.id),
      label: `${employee.name} (${employee.division || "-"})`
    }));

    openModal(
      "Berikan Feedback",
      selectField("Karyawan", "employeeId", employeeOptions) +
      selectField("Jenis Feedback", "feedbackType", [
        { value: "general", label: "Umum (general)" },
        { value: "positive", label: "Apresiasi (positive)" },
        { value: "improvement", label: "Perbaikan (improvement)" }
      ], "general") +
      textareaField("Pesan Feedback", "message", "", true),
      async form => {
        await apiPost("/feedback", {
          employee_id: Number(form.get("employeeId")),
          message: requireValue(form.get("message"), "Pesan feedback wajib diisi."),
          feedback_type: form.get("feedbackType") || "general"
        });

        closeModal();
        await refreshData();
        toast("Feedback berhasil dikirim.");
      },
      "FORMULIR FEEDBACK"
    );
  }

  // =====================================================
  // PENILAIAN KINERJA
  // =====================================================

  function openAssessmentCreateModal() {
    if (!data.employees.length || !data.periods.length) {
      toast("Belum ada karyawan atau periode penilaian.", true);
      return;
    }

    const employeeOptions = data.employees.map(employee => ({
      value: String(employee.id),
      label: `${employee.name} (${employee.employeeCode || "-"})`
    }));
    const periodOptions = data.periods.map(period => ({
      value: String(period.id),
      label: `${period.name} [${period.status}]`
    }));
    const defaultPeriod = activePeriod() || data.periods[0];

    openModal(
      "Tambah Penilaian",
      selectField("Karyawan", "employeeId", employeeOptions) +
      selectField("Periode", "periodId", periodOptions, String(defaultPeriod.id)) +
      textareaField("Catatan Penilaian", "notes", "", false),
      async form => {
        const payload = {
          employee_id: Number(form.get("employeeId")),
          period_id: Number(form.get("periodId")),
          notes: String(form.get("notes") || "").trim() || null
        };

        const created = await apiPost("/assessments", payload);
        const id = toNumber(created.data?.id);
        const targets = data.targets.filter(target =>
          target.employeeId === payload.employee_id &&
          target.periodId === payload.period_id
        );

        closeModal();
        await refreshData();

        if (id && targets.length) {
          toast("Draft penilaian dibuat. Silakan isi skor KPI.");
          await openAssessmentEditModal(id);
        } else if (id) {
          toast("Draft penilaian dibuat. Belum ada target KPI untuk karyawan/periode ini.", true);
        }
      },
      "FORMULIR PENILAIAN"
    );
  }

  async function openAssessmentEditModal(id) {
    try {
      const response = await apiGet(`/assessments/${id}`);
      const assessment = response.data || {};

      if (assessment.status !== "draft") {
        toast("Penilaian yang sudah dikirim atau final tidak dapat diubah.", true);
        return;
      }

      const targets = data.targets.filter(target =>
        target.employeeId === toNumber(assessment.employee_id) &&
        target.periodId === toNumber(assessment.period_id)
      );

      if (!targets.length) {
        openInfoModal(
          "Detail Penilaian",
          `<div class="empty-state">Belum ada target KPI untuk karyawan dan periode penilaian ini. Tambahkan target terlebih dahulu di menu Target Karyawan.</div>`,
          "RINCIAN PENILAIAN"
        );
        return;
      }

      const details = assessment.details || [];
      const detailMap = new Map(details.map(detail => [toNumber(detail.employee_target_id), detail]));

      const scoreRows = targets.map(target => {
        const detail = detailMap.get(target.id);
        const scoreValue = detail && detail.score !== null && detail.score !== undefined
          ? detail.score
          : "";

        return `
          <tr>
            <td>
              <strong>${escapeHTML(target.title)}</strong>
              <div class="form-hint">
                Target: ${formatNumber(target.targetValue)} ${escapeHTML(target.category === "KPI" ? "" : target.category)}
                • Capaian: ${formatNumber(target.actualValue)}
                • Bobot: ${formatNumber(target.weight || 0)}%
              </div>
            </td>
            <td>
              <input class="form-control" type="number" name="score_${target.id}"
                min="0" max="100" step="0.01" value="${escapeHTML(scoreValue)}" required>
            </td>
            <td>
              <input class="form-control" type="text" name="note_${target.id}"
                value="${escapeHTML(detail?.notes || "")}" placeholder="Catatan KPI (opsional)">
            </td>
          </tr>
        `;
      }).join("");

      openModal(
        `Penilaian ${assessment.employee_name || ""} — ${assessment.period_name || ""}`,
        `<div class="form-field full">
          <label>Rincian Skor KPI (0 - 100)</label>
          <div class="table-wrap score-table">
            <table>
              <thead>
                <tr>
                  <th>KPI</th>
                  <th style="width:130px">Skor</th>
                  <th>Catatan</th>
                </tr>
              </thead>
              <tbody>${scoreRows}</tbody>
            </table>
          </div>
        </div>
        <div class="form-field full">
          <label for="field-notes">Catatan Penilaian</label>
          <textarea class="form-control" id="field-notes" name="notes">${escapeHTML(assessment.notes || "")}</textarea>
        </div>`,
        async (form, submitter, mode) => {
          const detailsPayload = targets.map(target => {
            const rawScore = form.get(`score_${target.id}`);
            const score = Number(rawScore);

            if (rawScore === null || rawScore === "" || !Number.isFinite(score) || score < 0 || score > 100) {
              throw new Error(`Skor untuk KPI "${target.title}" harus antara 0 sampai 100.`);
            }

            return {
              employee_target_id: target.id,
              score,
              notes: String(form.get(`note_${target.id}`) || "").trim() || null
            };
          });

          const notes = String(form.get("notes") || "").trim();

          await apiPost(`/assessments/${id}/details`, { details: detailsPayload });

          if (notes !== String(assessment.notes || "")) {
            await apiPut(`/assessments/${id}`, { notes });
          }

          const shouldSubmit = mode === "submit";

          if (shouldSubmit) {
            await apiPost(`/assessments/${id}/submit`, {});
          }

          closeModal();
          await refreshData();
          toast(shouldSubmit
            ? "Penilaian berhasil disimpan dan dikirim."
            : "Rincian penilaian berhasil disimpan sebagai draft.");
        },
        "RINCIAN PENILAIAN",
        {
          wide: true,
          submitLabel: "Simpan Draft",
          secondary: { label: "Simpan & Kirim", mode: "submit" }
        }
      );
    } catch (error) {
      toast(error.message || "Gagal memuat detail penilaian.", true);
    }
  }

  async function viewAssessment(id) {
    try {
      const response = await apiGet(`/assessments/${id}`);
      const assessment = response.data || {};
      const details = assessment.details || [];
      const statusLabel = {
        draft: "Draft",
        submitted: "Submitted",
        finalized: "Finalized"
      }[assessment.status] || assessment.status;

      const detailRows = details.length
        ? details.map(detail => `
            <tr>
              <td><strong>${escapeHTML(detail.kpi_name || "-")}</strong></td>
              <td>${formatNumber(toNumber(detail.target_value))}</td>
              <td>${formatNumber(toNumber(detail.actual_value))}</td>
              <td><strong>${formatNumber(toNumber(detail.score))}</strong></td>
              <td>${escapeHTML(detail.notes || "-")}</td>
            </tr>
          `).join("")
        : `<tr><td colspan="5"><div class="empty-state">Belum ada rincian skor KPI.</div></td></tr>`;

      openInfoModal(
        `Detail Penilaian #${assessment.id || id}`,
        `<div class="form-grid">
          <div class="form-field">
            <label>Karyawan</label>
            <div><strong>${escapeHTML(assessment.employee_name || "-")}</strong>${assessment.employee_code ? ` (${escapeHTML(assessment.employee_code)})` : ""}</div>
          </div>
          <div class="form-field">
            <label>Periode</label>
            <div>${escapeHTML(assessment.period_name || "-")}</div>
          </div>
          <div class="form-field">
            <label>Status</label>
            <div>${assessmentStatusBadge(assessment.status)}</div>
          </div>
          <div class="form-field">
            <label>Total Skor</label>
            <div><strong>${assessment.total_score !== null && assessment.total_score !== undefined ? `${formatNumber(toNumber(assessment.total_score))}%` : "-"}</strong></div>
          </div>
          <div class="form-field full">
            <label>Catatan Penilaian</label>
            <div>${escapeHTML(assessment.notes || "-")}</div>
          </div>
        </div>
        <h4 class="form-section-title">Rincian Skor KPI</h4>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>KPI</th>
                <th>Target</th>
                <th>Capaian</th>
                <th>Skor</th>
                <th>Catatan</th>
              </tr>
            </thead>
            <tbody>${detailRows}</tbody>
          </table>
        </div>`,
        `DETAIL PENILAIAN • ${statusLabel}`
      );
    } catch (error) {
      toast(error.message || "Gagal mengambil detail penilaian.", true);
    }
  }

  async function submitAssessment(id) {
    if (!confirm("Kirim penilaian ini? Setelah dikirim, nilai tidak dapat diubah lagi.")) return;

    try {
      await apiPost(`/assessments/${id}/submit`, {});
      await refreshData();
      toast("Penilaian berhasil dikirim.");
    } catch (error) {
      toast(error.message || "Gagal mengirim penilaian.", true);
    }
  }

  async function finalizeAssessment(id) {
    if (!confirm("Finalisasi penilaian ini? Penilaian yang final akan tampil di riwayat karyawan.")) return;

    try {
      await apiPost(`/assessments/${id}/finalize`, {});
      await refreshData();
      toast("Penilaian berhasil difinalisasi.");
    } catch (error) {
      toast(error.message || "Gagal memfinalisasi penilaian.", true);
    }
  }

  // =====================================================
  // CRUD: PENGGUNA
  // =====================================================

  function openUserModal(existing = null) {
    const user = existing || {};

    if (!data.roles.length) {
      toast("Data role belum tersedia.", true);
      return;
    }

    const roleOptions = data.roles.map(role => ({
      value: String(role.id),
      label: role.name
    }));
    const statusOptions = [
      { value: "active", label: "Aktif" },
      { value: "inactive", label: "Tidak Aktif" }
    ];

    openModal(
      existing ? "Edit Akun" : "Tambah Akun",
      field("Nama Lengkap", "name", user.name || "") +
      field("Email", "email", user.email || "", "email") +
      selectField("Role", "role_id", roleOptions, user.roleId ? String(user.roleId) : roleOptions[0].value) +
      (existing
        ? selectField("Status", "status", statusOptions, user.status === "inactive" ? "inactive" : "active") +
          `<div class="form-field full"><p class="form-hint">Password tidak diubah dari form ini. Gunakan tombol profil di kanan atas untuk mengganti password akun Anda sendiri.</p></div>`
        : field("Password", "password", "", "password", true, 'minlength="8" autocomplete="new-password"')),
      async form => {
        const payload = {
          name: requireValue(form.get("name"), "Nama wajib diisi."),
          email: requireValue(form.get("email"), "Email wajib diisi."),
          role_id: Number(form.get("role_id"))
        };

        if (existing) {
          payload.status = form.get("status") || "active";
          await apiPut(`/users/${existing.id}`, payload);
        } else {
          payload.password = String(form.get("password") || "");
          if (payload.password.length < 8) {
            throw new Error("Password minimal 8 karakter.");
          }
          await apiPost("/users", payload);
        }

        closeModal();
        await refreshData();
        toast(existing ? "Akun berhasil diperbarui." : "Akun berhasil dibuat.");
      },
      existing ? "EDIT AKUN PENGGUNA" : "FORMULIR AKUN PENGGUNA"
    );
  }

  // =====================================================
  // PROFIL & PASSWORD
  // =====================================================

  function openProfileModal() {
    const profile = data.profile || {};
    const infoParts = [currentUser?.role || roleNames[currentRole]];
    if (profile.employee_code) infoParts.push(`Kode: ${profile.employee_code}`);
    if (profile.division_name) infoParts.push(`Divisi: ${profile.division_name}`);

    openModal(
      "Profil Pengguna",
      `<div class="form-field full">
        <p class="form-hint">${escapeHTML(infoParts.join(" • "))}</p>
      </div>` +
      field("Nama", "name", currentUser?.name || profile.user_name || "") +
      field("Email", "email", currentUser?.email || profile.email || "", "email"),
      async form => {
        const payload = {
          name: requireValue(form.get("name"), "Nama wajib diisi."),
          email: requireValue(form.get("email"), "Email wajib diisi.")
        };

        const result = await apiPut("/profil", payload);

        currentUser = {
          ...(currentUser || {}),
          name: payload.name,
          email: payload.email.toLowerCase()
        };

        if (result.data) {
          data.profile = result.data;
        }

        closeModal();
        await refreshData();
        toast("Profil berhasil diperbarui.");
      },
      "PENGATURAN AKUN",
      {
        buttonsHtml: `<button type="button" class="btn" id="openPasswordBtn">Ubah Password</button>`
      }
    );
  }

  function openPasswordModal() {
    openModal(
      "Ubah Password",
      field("Password Saat Ini", "current_password", "", "password", true, 'autocomplete="current-password"') +
      field("Password Baru", "new_password", "", "password", true, 'minlength="8" autocomplete="new-password"') +
      field("Konfirmasi Password Baru", "confirm_password", "", "password", true, 'minlength="8" autocomplete="new-password"'),
      async form => {
        const currentPassword = String(form.get("current_password") || "");
        const newPassword = String(form.get("new_password") || "");
        const confirmPassword = String(form.get("confirm_password") || "");

        if (!currentPassword) {
          throw new Error("Password saat ini wajib diisi.");
        }
        if (newPassword.length < 8) {
          throw new Error("Password baru minimal 8 karakter.");
        }
        if (newPassword !== confirmPassword) {
          throw new Error("Konfirmasi password baru tidak cocok.");
        }

        await apiPut("/password", {
          current_password: currentPassword,
          new_password: newPassword
        });

        closeModal();
        toast("Password berhasil diubah.");
      },
      "KEAMANAN AKUN"
    );
  }

  // =====================================================
  // HAPUS RESOURCE & EXPORT
  // =====================================================

  async function removeResource(path, label, confirmation = null) {
    if (!confirm(confirmation || `Yakin ingin menghapus ${label} ini?`)) return;

    try {
      await apiDelete(path);
      await refreshData();
      toast(`${label} berhasil dihapus.`);
    } catch (error) {
      toast(error.message || `Gagal menghapus ${label}.`, true);
    }
  }

  function exportReport() {
    const { rows } = getReportData();
    const dataRows = [
      ["Nama", "Kode Karyawan", "Email", "Divisi", "Jabatan", "Skor Performa", "Total Target", "Target Selesai"],
      ...rows.map(row => [
        row.name,
        row.employeeCode,
        row.email,
        row.division,
        row.position,
        row.score,
        row.total,
        row.completed
      ])
    ];

    const csv = dataRows.map(row =>
      row.map(value => `"${String(value ?? "").replace(/"/g, '""')}"`).join(",")
    ).join("\n");

    const blob = new Blob(["\uFEFF" + csv], {
      type: "text/csv;charset=utf-8;"
    });

    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");

    link.href = url;
    link.download = "laporan-performa-sppk.csv";
    document.body.appendChild(link);
    link.click();
    link.remove();

    setTimeout(() => URL.revokeObjectURL(url), 1000);
    toast("Laporan berhasil diekspor.");
  }

  // =====================================================
  // HANDLE ACTION
  // =====================================================

  function handleAction(button) {
    const action = button.dataset.action;
    const id = Number(button.dataset.id);

    switch (action) {
      case "add-target":
        openTargetModal();
        break;
      case "edit-target": {
        const target = data.targets.find(item => item.id === id);
        if (target) openTargetModal(target);
        break;
      }
      case "update-progress": {
        const target = data.targets.find(item => item.id === id);
        if (target) openProgressModal(target);
        break;
      }
      case "delete-target":
        removeResource(`/employee-targets/${id}`, "Target");
        break;
      case "add-employee":
        openEmployeeModal();
        break;
      case "edit-employee": {
        const employee = getEmployee(id);
        if (employee) openEmployeeModal(employee);
        break;
      }
      case "delete-employee":
        removeResource(
          `/karyawan/${id}`,
          "Karyawan",
          "Hapus karyawan ini? Data yang masih terhubung dapat mencegah penghapusan."
        );
        break;
      case "add-period":
        openPeriodModal();
        break;
      case "edit-period": {
        const period = data.periods.find(item => item.id === id);
        if (period) openPeriodModal(period);
        break;
      }
      case "activate-period": {
        const period = data.periods.find(item => item.id === id);
        if (period) activatePeriod(period);
        break;
      }
      case "delete-period":
        removeResource(`/periods/${id}`, "Periode");
        break;
      case "add-kpi":
        openKpiModal();
        break;
      case "edit-kpi": {
        const kpi = data.kpis.find(item => item.id === id);
        if (kpi) openKpiModal(kpi);
        break;
      }
      case "delete-kpi":
        removeResource(`/kpis/${id}`, "KPI");
        break;
      case "add-division":
        openDivisionModal();
        break;
      case "edit-division": {
        const division = data.divisions.find(item => item.id === id);
        if (division) openDivisionModal(division);
        break;
      }
      case "delete-division":
        removeResource(`/divisions/${id}`, "Divisi");
        break;
      case "add-assessment":
        openAssessmentCreateModal();
        break;
      case "edit-assessment":
        openAssessmentEditModal(id);
        break;
      case "view-assessment":
        viewAssessment(id);
        break;
      case "submit-assessment":
        submitAssessment(id);
        break;
      case "finalize-assessment":
        finalizeAssessment(id);
        break;
      case "delete-assessment":
        removeResource(`/assessments/${id}`, "Penilaian", "Hapus draft penilaian ini?");
        break;
      case "add-feedback":
        openFeedbackModal();
        break;
      case "add-user":
        openUserModal();
        break;
      case "edit-user": {
        const user = data.users.find(item => item.id === id);
        if (user) openUserModal(user);
        break;
      }
      case "delete-user":
        removeResource(`/users/${id}`, "Akun pengguna");
        break;
      case "export-report":
        exportReport();
        break;
      default:
        break;
    }
  }

  // =====================================================
  // EVENT LISTENERS
  // =====================================================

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

  pageContent.addEventListener("change", event => {
    if (event.target.id === "reportPeriodFilter") {
      reportFilter.periodId = event.target.value;
      renderPage();
      return;
    }

    if (event.target.id === "reportDivisionFilter") {
      reportFilter.divisionId = event.target.value;
      renderPage();
      return;
    }

    if (event.target.id === "assessmentStatusFilter") {
      assessmentFilter = event.target.value;
      renderPage();
    }
  });

  pageContent.addEventListener("submit", async event => {
    if (event.target.id !== "selfAssessmentForm") return;

    event.preventDefault();

    const form = new FormData(event.target);
    const selectedTargetId = Number(form.get("targetId"));
    const target = data.targets.find(item => item.id === selectedTargetId);

    if (!target) {
      toast("Target tidak ditemukan.", true);
      return;
    }

    const rating = Number(form.get("rating"));
    const notes = String(form.get("notes") || "").trim();

    if (![1, 2, 3, 4, 5].includes(rating)) {
      toast("Pilih penilaian diri antara 1 sampai 5.", true);
      return;
    }

    if (!notes) {
      toast("Catatan evaluasi wajib diisi.", true);
      return;
    }

    const submitButton = event.target.querySelector('button[type="submit"]');
    if (submitButton) {
      submitButton.disabled = true;
      submitButton.textContent = "Mengirim...";
    }

    try {
      await apiPost("/self-assessments", {
        employee_target_id: target.id,
        rating,
        notes
      });

      await refreshData();
      toast("Self assessment berhasil dikirim.");
    } catch (error) {
      toast(error.message || "Gagal mengirim self assessment.", true);

      if (submitButton) {
        submitButton.disabled = false;
        submitButton.textContent = "Kirim Self Assessment";
      }
    }
  });

  modalForm.addEventListener("submit", async event => {
    event.preventDefault();

    if (!modalHandler || modalBusy) return;

    modalBusy = true;

    const submitter = event.submitter || modalForm.querySelector('button[type="submit"]');
    const mode = modalSecondaryMode;
    const submitButtons = Array.from(modalForm.querySelectorAll('button[type="submit"], button[data-secondary-mode]'));
    const originalText = submitter ? submitter.textContent : "";

    submitButtons.forEach(button => { button.disabled = true; });
    if (submitter) submitter.textContent = "Memproses...";

    try {
      await modalHandler(new FormData(modalForm), submitter, mode);
    } catch (error) {
      toast(error.message || "Terjadi kesalahan.", true);
    } finally {
      modalBusy = false;
      modalSecondaryMode = null;
      submitButtons.forEach(button => { button.disabled = false; });
      if (submitter) submitter.textContent = originalText;
    }
  });

  modalForm.addEventListener("click", event => {
    if (event.target.id === "cancelModal") {
      closeModal();
      return;
    }

    if (event.target.id === "openPasswordBtn") {
      openPasswordModal();
      return;
    }

    const secondaryButton = event.target.closest("[data-secondary-mode]");

    if (secondaryButton && modalHandler && !modalBusy) {
      modalSecondaryMode = secondaryButton.dataset.secondaryMode || "secondary";
      modalForm.requestSubmit();
    }
  });

  $("#modalClose").addEventListener("click", closeModal);

  modal.addEventListener("click", event => {
    if (event.target === modal) closeModal();
  });

  modal.addEventListener("close", () => {
    modalHandler = null;
    modalSecondaryMode = null;
    modal.classList.remove("modal-wide");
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
      ? data.feedback.filter(item => item.employeeId === data.currentEmployeeId).length
      : data.activities.length;

    toast(count ? `Terdapat ${count} informasi tersimpan.` : "Tidak ada notifikasi baru.");
  });

  $("#profileButton").addEventListener("click", openProfileModal);

  $("#resetDataBtn").addEventListener("click", () => {
    toast("Reset data dinonaktifkan karena data berasal dari database.", true);
  });

  async function initAfterLogin() {
    if (apiReady) return true;
    if (loginInitPromise) return loginInitPromise;

    loginInitPromise = (async () => {
      try {
        await loadBackendData();
        currentPage = "dashboard";
        assessmentFilter = "";
        renderPage();
        return true;
      } catch (error) {
        if (error.status !== 401) {
          toast(error.message || "Gagal memuat data backend. Periksa server dan sesi login.", true);
        }

        if (typeof window.showLogin === "function") {
          window.showLogin();
        }

        return false;
      } finally {
        loginInitPromise = null;
      }
    })();

    return loginInitPromise;
  }

  document.addEventListener("sppk:authenticated", () => {
    initAfterLogin();
  });

  document.addEventListener("sppk:logged-out", () => {
    apiReady = false;
    currentUser = null;
    data = emptyData();
    loginInitPromise = null;
    assessmentFilter = "";
    reportFilter = { periodId: "", divisionId: "" };
    currentPage = "dashboard";
  });

  initAfterLogin();
});
