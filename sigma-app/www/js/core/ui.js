/* ===== SIGMA · Utilidades compartidas de interfaz ===== */
(function () {
  function escapeHtml(value) {
    return String(value ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function iniciales(nombre) {
    return String(nombre || "?")
      .trim()
      .split(/\s+/)
      .map((p) => p[0] || "")
      .join("")
      .slice(0, 2)
      .toUpperCase();
  }

  function showAlert(el, type, msg) {
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    el.classList.remove("feedback-ok", "feedback-err", "alert--success");
    if (type === "success") {
      el.classList.add(el.classList.contains("feedback") ? "feedback-ok" : "alert--success");
    } else if (el.classList.contains("feedback")) {
      el.classList.add("feedback-err");
    }
    clearTimeout(el._t);
    if (type === "success") {
      el._t = setTimeout(() => { el.hidden = true; }, 5000);
    }
  }

  function renderAcademicNav(user) {
    const host = document.getElementById("app-nav");
    if (!host) return;
    const page = location.pathname.split("/").pop();
    const isStudent = user.rol === "estudiante";
    const items = [];

    if (!isStudent && SigmaAuth.can(user, "Reportes", "Ver")) {
      items.push(["asistencias.html", "Pase de lista", "bi-check2-square"]);
    }
    if (SigmaAuth.can(user, "Notas", "Ver")) {
      items.push(["notas.html", "Notas", "bi-journal-check"]);
    }
    if (SigmaAuth.can(user, "Reportes", "Ver")) {
      items.push(["reportes_asistencia.html", "Reporte de asistencia", "bi-bar-chart-line"]);
    }

    const homeUrl = SigmaAuth.homeFor(user.rol);

    host.innerHTML = `
      <aside class="sidebar" id="sidebar">
        <a class="brand" href="${homeUrl}">
          <img src="/assets/img/logo-sigma.svg" alt="SIGMA">
          SIGMA
        </a>
        <p class="sidebar-title">Asistencias y notas</p>
        ${items
          .map(
            ([h, t, icon]) =>
              `<a class="nav-item ${page === h ? "active" : ""}" href="/modules/academico/${h}">
                <i class="bi ${icon}"></i>${escapeHtml(t)}
              </a>`
          )
          .join("")}
        <div class="nav-divider"></div>
        <a class="nav-item" href="${homeUrl}">
          <i class="bi bi-house-door"></i>Volver al inicio
        </a>
        <div class="user-box">
          <strong>${escapeHtml(user.nombres)}</strong>
          ${escapeHtml(user.rolNombre || user.rol)}${user.departamento ? " · " + escapeHtml(user.departamento) : ""}
          <br>
          <button type="button" id="academicLogoutBtn">
            <i class="bi bi-box-arrow-left"></i> Cerrar sesión
          </button>
        </div>
      </aside>
    `;
    host.style.display = "contents";

    document.getElementById("menuBtn")?.addEventListener("click", () => {
      document.getElementById("sidebar")?.classList.toggle("open");
    });
    document.getElementById("academicLogoutBtn")?.addEventListener("click", () => {
      SigmaAuth.logout();
    });
  }

  function renderSecuritySidebarUser(user) {
    const dashLink = document.getElementById("navDashboardLink");
    if (dashLink) dashLink.href = SigmaAuth.homeFor(user.rol);

    const regLink = document.getElementById("navRegisterLink");
    if (regLink && !SigmaAuth.can(user, "Usuarios", "Crear")) {
      regLink.hidden = true;
    }

    const rolesLink = document.getElementById("navRolesLink");
    if (rolesLink && !SigmaAuth.can(user, "Roles y Permisos", "Ver")) {
      rolesLink.hidden = true;
    }

    const userBox = document.getElementById("sidebarUser");
    if (userBox) {
      userBox.innerHTML = `
        <div>
          <strong>${escapeHtml(user.nombres)}</strong>
          <span>${escapeHtml(user.rolNombre || user.rol)}</span>
        </div>
        <button type="button" class="logout-btn" id="securityLogoutBtn">Cerrar sesión</button>
      `;
      document.getElementById("securityLogoutBtn")?.addEventListener("click", () => {
        SigmaAuth.logout();
      });
    }
  }

  function mostrarAlertaBootstrap(tipo, msg) {
    const ok = document.querySelector(".alert-success");
    const bad = document.querySelector(".alert-danger");
    [ok, bad].forEach((a) => a && a.classList.add("d-none"));
    const el = tipo === "success" ? ok : bad;
    if (!el) return;
    el.textContent = msg;
    el.classList.remove("d-none");
    el.scrollIntoView({ behavior: "smooth", block: "nearest" });
    clearTimeout(el._t);
    el._t = setTimeout(() => el.classList.add("d-none"), 5000);
  }

  window.SigmaUI = {
    escapeHtml,
    iniciales,
    showAlert,
    renderAcademicNav,
    renderSecuritySidebarUser,
    mostrarAlertaBootstrap,
  };
})();
