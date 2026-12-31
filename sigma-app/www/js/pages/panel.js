verificarAutenticacion("../../index.html");

const rolActivo = obtenerRolActivo();
if (!rolActivo) {
  window.location.href = "../dashboard.html";
}

// Mapa de nombres de módulo (en minúsculas) a icono, ruta parcial HTML e inicializador JS
const RUTAS_MODULOS = {
  usuarios: {
    icono: "bi-people",
    url: "../modulos/usuarios.html",
    moduloKey: "Usuarios",
    init: () => window.initModuloUsuarios,
  },
  roles: {
    icono: "bi-shield-lock",
    url: "../modulos/roles_permisos.html",
    moduloKey: "Roles y Permisos",
    init: () => window.initModuloRoles,
  },
  "roles y permisos": {
    icono: "bi-shield-lock",
    url: "../modulos/roles_permisos.html",
    moduloKey: "Roles y Permisos",
    init: () => window.initModuloRoles,
  },
  asistencias: {
    icono: "bi-check2-square",
    url: "../modulos/asistencias.html",
    moduloKey: "Asistencias",
    init: () => window.initModuloAsistencias,
  },
  notas: {
    icono: "bi-award",
    url: "../modulos/notas.html",
    moduloKey: "Notas",
    init: () => window.initModuloNotas,
  },
  "reportes asistencia": {
    icono: "bi-bar-chart-line",
    url: "../modulos/reportes_asistencia.html",
    moduloKey: "Reportes Asistencia",
    init: () => window.initModuloReportes,
  },
  reportes: {
    icono: "bi-bar-chart-line",
    url: "../modulos/reportes_asistencia.html",
    moduloKey: "Reportes Asistencia",
    init: () => window.initModuloReportes,
  },
  periodos: {
    icono: "bi-calendar3",
    url: "../modulos/periodos.html",
    moduloKey: "Períodos",
    init: () => window.initModuloPeriodos,
  },
  "períodos": {
    icono: "bi-calendar3",
    url: "../modulos/periodos.html",
    moduloKey: "Períodos",
    init: () => window.initModuloPeriodos,
  },
  "materias y pensum": {
    icono: "bi-diagram-3",
    url: "../modulos/materias_pensum.html",
    moduloKey: "Materias y Pensum",
    init: () => window.initModuloMateriasPensum,
  },
  "materias y pénsum": {
    icono: "bi-diagram-3",
    url: "../modulos/materias_pensum.html",
    moduloKey: "Materias y Pensum",
    init: () => window.initModuloMateriasPensum,
  },
  "materias": {
    icono: "bi-diagram-3",
    url: "../modulos/materias_pensum.html",
    moduloKey: "Materias y Pensum",
    init: () => window.initModuloMateriasPensum,
  },
  inscripciones: {
    icono: "bi-journal-plus",
    url: "../modulos/inscripciones.html",
    moduloKey: "Inscripciones",
    init: () => window.initModuloInscripciones,
  },
  horarios: {
    icono: "bi-calendar-week",
    url: "../modulos/horarios.html",
    moduloKey: "Horarios",
    init: () => window.initModuloHorarios,
  },
  horario: {
    icono: "bi-calendar-week",
    url: "../modulos/horarios.html",
    moduloKey: "Horarios",
    init: () => window.initModuloHorarios,
  },
};

const user = obtenerUsuario();
const modulos = obtenerModulosActivos();
const nombresModulos = Object.keys(modulos);

const nombreCompleto = user
  ? `${user.nombres ?? ""} ${user.apellidos ?? ""}`.trim() || user.correo
  : "Usuario";

document.getElementById("topbarUser").textContent = nombreCompleto;
document.getElementById("heroGreeting").textContent = `Bienvenido, ${nombreCompleto}`;
document.getElementById("topbarRole").textContent =
  rolActivo.charAt(0).toUpperCase() + rolActivo.slice(1);
document.getElementById("roleSummary").textContent =
  `${nombresModulos.length} ${nombresModulos.length === 1 ? "módulo habilitado" : "módulos habilitados"} para este rol.`;

const homeSection = document.getElementById("homeSection");
const moduleContainer = document.getElementById("moduleContainer");
const moduleTitle = document.getElementById("moduleTitle");
const btnRefreshModule = document.getElementById("btnRefreshModule");
const toastContainer = document.getElementById("sigmaToastContainer");

// Estado del ciclo de vida AJAX para evitar fugas de memoria y eventos duplicados
let activeFetchController = null;
let activeModuleAbort = null;
let activeCleanup = null;
let moduloActual = null;
let loadSeq = 0;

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

function mostrarToast(mensaje, tipo = "success") {
  if (!toastContainer) return;
  const estilos = {
    success: { bg: "text-bg-success", icon: "bi-check-circle-fill" },
    danger: { bg: "text-bg-danger", icon: "bi-exclamation-octagon-fill" },
    warning: { bg: "text-bg-warning", icon: "bi-exclamation-triangle-fill" },
    info: { bg: "text-bg-primary", icon: "bi-info-circle-fill" },
  };
  const cfg = estilos[tipo] || estilos.info;

  const toastEl = document.createElement("div");
  toastEl.className = `toast align-items-center ${cfg.bg} border-0 shadow`;
  toastEl.setAttribute("role", "alert");
  toastEl.setAttribute("aria-live", "assertive");
  toastEl.setAttribute("aria-atomic", "true");
  toastEl.innerHTML = `
    <div class="d-flex">
      <div class="toast-body d-flex align-items-center gap-2">
        <i class="bi ${cfg.icon}"></i>
        <span>${escapeHtml(mensaje)}</span>
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
    </div>
  `;
  toastContainer.appendChild(toastEl);

  const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
  toastEl.addEventListener("hidden.bs.toast", () => toastEl.remove());
  toast.show();
}

function limpiarModuloActual() {
  window.__sigmaModuleRefresh = null;

  if (activeFetchController) {
    activeFetchController.abort();
    activeFetchController = null;
  }

  // Cerrar y destruir cualquier modal de Bootstrap activo dentro del contenedor
  moduleContainer.querySelectorAll(".modal").forEach((modalEl) => {
    const inst = bootstrap.Modal.getInstance(modalEl);
    if (inst) {
      inst.hide();
      inst.dispose();
    }
  });
  document.querySelectorAll(".modal-backdrop").forEach((b) => b.remove());
  document.body.classList.remove("modal-open");
  document.body.style.removeProperty("overflow");
  document.body.style.removeProperty("padding-right");

  if (typeof activeCleanup === "function") {
    try {
      activeCleanup();
    } catch (err) {
      console.warn("Error al limpiar módulo:", err);
    }
    activeCleanup = null;
  }

  if (activeModuleAbort) {
    activeModuleAbort.abort();
    activeModuleAbort = null;
  }
}

function mostrarSpinner(nombre) {
  moduleContainer.innerHTML = `
    <div class="sigma-card-panel sigma-spinner-box p-4">
      <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
      <p class="mb-0 text-muted fw-semibold small">Cargando ${escapeHtml(nombre)}…</p>
    </div>
  `;
}

function mostrarErrorModulo(nombre, detalle, reintentarFn) {
  moduleContainer.innerHTML = `
    <div class="sigma-card-panel p-4 p-md-5 text-center sigma-module-fade">
      <div class="text-danger mb-3">
        <i class="bi bi-cloud-slash fs-1"></i>
      </div>
      <h2 class="h5 fw-bold mb-2">No se pudo cargar «${escapeHtml(nombre)}»</h2>
      <p class="text-muted small mb-4">${escapeHtml(detalle)}</p>
      <div class="d-flex justify-content-center gap-2 flex-wrap">
        <button type="button" class="btn sigma-btn-primary rounded-pill px-4" id="btnRetryModule">
          <i class="bi bi-arrow-clockwise me-1"></i>Reintentar
        </button>
        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" id="btnBackHome">
          <i class="bi bi-house-door me-1"></i>Ir a Inicio
        </button>
      </div>
    </div>
  `;
  moduleContainer.querySelector("#btnRetryModule")?.addEventListener("click", reintentarFn);
  moduleContainer.querySelector("#btnBackHome")?.addEventListener("click", () => abrirInicio());
}

function abrirInicio() {
  loadSeq++;
  moduloActual = null;
  limpiarModuloActual();
  marcarActivoPorKey("inicio");
  moduleTitle.textContent = "Inicio";
  btnRefreshModule?.classList.add("d-none");
  moduleContainer.classList.add("d-none");
  moduleContainer.innerHTML = "";
  homeSection.classList.remove("d-none");
  cerrarOffcanvasSiAbierto();
}

async function abrirModulo(nombre, cfg) {
  const currentSeq = ++loadSeq;
  moduloActual = { nombre, cfg };

  limpiarModuloActual();
  marcarActivoPorKey(nombre.trim().toLowerCase());
  moduleTitle.textContent = nombre;
  btnRefreshModule?.classList.remove("d-none");
  homeSection.classList.add("d-none");
  moduleContainer.classList.remove("d-none");
  cerrarOffcanvasSiAbierto();

  mostrarSpinner(nombre);

  const controller = new AbortController();
  activeFetchController = controller;

  try {
    const response = await fetch(cfg.url, {
      cache: "no-store",
      signal: controller.signal,
    });

    if (!response.ok) {
      throw new Error(
        response.status === 404
          ? `No se encontró la vista parcial (${cfg.url}) — HTTP 404.`
          : `Error al obtener la vista (${response.status} ${response.statusText}).`
      );
    }

    const html = await response.text();
    if (currentSeq !== loadSeq) return;

    activeFetchController = null;
    moduleContainer.innerHTML = `<div class="sigma-module-fade">${html}</div>`;

    const initFn = typeof cfg.init === "function" ? cfg.init() : null;
    if (typeof initFn === "function") {
      const moduleAbort = new AbortController();
      activeModuleAbort = moduleAbort;

      const ctx = {
        container: moduleContainer,
        signal: moduleAbort.signal,
        usuario: user,
        rolActivo,
        moduloNombre: cfg.moduloKey || nombre,
        tienePermiso,
        apiRequest,
        toast: mostrarToast,
        escapeHtml,
        iniciales,
        recargarModulo: () => abrirModulo(nombre, cfg),
      };

      const maybeCleanup = await initFn(moduleContainer, ctx);
      if (currentSeq !== loadSeq) {
        if (typeof maybeCleanup === "function") maybeCleanup();
        return;
      }
      if (typeof maybeCleanup === "function") {
        activeCleanup = maybeCleanup;
      }
    }
  } catch (err) {
    if (err.name === "AbortError" || currentSeq !== loadSeq) return;
    activeFetchController = null;
    mostrarErrorModulo(
      nombre,
      err.message || "Ocurrió un error inesperado de red al cargar el módulo.",
      () => abrirModulo(nombre, cfg)
    );
  }
}

function marcarActivoPorKey(key) {
  document.querySelectorAll(".sigma-nav-link[data-module-key]").forEach((el) => {
    el.classList.toggle("active", el.dataset.moduleKey === key);
  });
}

function cerrarOffcanvasSiAbierto() {
  const el = document.getElementById("mobileSidebar");
  const inst = bootstrap.Offcanvas.getInstance(el);
  if (inst) inst.hide();
}

function renderizarMenu(contenedor) {
  contenedor.innerHTML = "";

  const btnInicio = document.createElement("button");
  btnInicio.type = "button";
  btnInicio.className = "sigma-nav-link active";
  btnInicio.dataset.moduleKey = "inicio";
  btnInicio.innerHTML = `<i class="bi bi-house-door"></i><span>Inicio</span>`;
  btnInicio.addEventListener("click", abrirInicio);
  contenedor.appendChild(btnInicio);

  nombresModulos.forEach((nombre) => {
    const key = nombre.trim().toLowerCase();
    const cfg = RUTAS_MODULOS[key] || { icono: "bi-grid", url: "" };
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "sigma-nav-link";
    btn.dataset.moduleKey = key;
    btn.innerHTML = `<i class="bi ${cfg.icono}"></i><span>${escapeHtml(nombre)}</span>`;

    btn.addEventListener("click", () => {
      if (cfg.url) {
        abrirModulo(nombre, cfg);
      } else {
        mostrarToast(`La vista para "${nombre}" aún no está configurada en RUTAS_MODULOS.`, "warning");
      }
    });
    contenedor.appendChild(btn);
  });
}

btnRefreshModule?.addEventListener("click", () => {
  if (!moduloActual) return;
  if (typeof window.__sigmaModuleRefresh === "function") {
    window.__sigmaModuleRefresh();
  } else {
    abrirModulo(moduloActual.nombre, moduloActual.cfg);
  }
});

renderizarMenu(document.getElementById("desktopMenu"));
renderizarMenu(document.getElementById("mobileMenu"));

// Mostrar resumen de permisos en el inicio del panel (tarjetas interactivas)
const permisosGrid = document.getElementById("permisosGrid");
if (nombresModulos.length === 0) {
  permisosGrid.innerHTML = `<div class="col-12"><div class="alert alert-warning mb-0 rounded-4">Este rol aún no tiene módulos activos en <code>rol_permisos</code>.</div></div>`;
} else {
  nombresModulos.forEach((nombre) => {
    const key = nombre.trim().toLowerCase();
    const cfg = RUTAS_MODULOS[key] || { icono: "bi-grid", url: "" };
    const acciones = modulos[nombre] || [];
    const col = document.createElement("div");
    col.className = "col";
    col.innerHTML = `
      <button type="button" class="card border-0 shadow-sm h-100 rounded-4 w-100 text-start p-0 overflow-hidden" style="background: #fff;">
        <div class="card-body p-3">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="sigma-stat-icon" style="background: var(--sigma-soft); color: var(--sigma-blue-mid);">
              <i class="bi ${cfg.icono}"></i>
            </span>
            ${cfg.url ? `<i class="bi bi-arrow-right-short fs-4 text-primary"></i>` : ""}
          </div>
          <h3 class="h6 fw-bold mb-2 text-dark">${escapeHtml(nombre)}</h3>
          <div class="d-flex flex-wrap gap-1">
            ${acciones.map((a) => `<span class="badge text-bg-light border text-capitalize">${escapeHtml(a)}</span>`).join("")}
          </div>
        </div>
      </button>
    `;
    col.querySelector("button").addEventListener("click", () => {
      if (cfg.url) {
        abrirModulo(nombre, cfg);
      } else {
        mostrarToast(`La vista para "${nombre}" aún no está configurada en RUTAS_MODULOS.`, "warning");
      }
    });
    permisosGrid.appendChild(col);
  });
}
