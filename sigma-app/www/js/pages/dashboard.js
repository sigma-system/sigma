verificarAutenticacion();

const user = obtenerUsuario();
const rawRoles = obtenerRoles();
const userRoles = [...new Set(rawRoles.map((r) => String(r).trim().toLowerCase()))];

// Solo los roles principales del sistema
const ROLES_CONFIG = {
  administrador: {
    titulo: "Administrador",
    icono: "bi-shield-lock",
    desc: "Configuración general, gestión de usuarios, roles, permisos y auditoría.",
    url: "views/dashboards/administrador/dashboard.html"
  },
  coordinador: {
    titulo: "Coordinador",
    icono: "bi-diagram-3",
    desc: "Carreras, pensum, oferta académica, secciones, horarios y reportes.",
    url: "views/dashboards/coordinador/dashboard.html"
  },
  secretaria: {
    titulo: "Secretaría",
    icono: "bi-folder2-open",
    desc: "Registros estudiantiles, inscripciones, períodos y justificativos.",
    url: "views/dashboards/secretaria/dashboard.html"
  },
  profesor: {
    titulo: "Profesor",
    icono: "bi-person-workspace",
    desc: "Gestión de secciones asignadas, pase de lista y carga de notas.",
    url: "views/dashboards/profesor/dashboard.html"
  },
  estudiante: {
    titulo: "Estudiante",
    icono: "bi-mortarboard",
    desc: "Consulta independiente por carrera: pensum, inscripción, notas y asistencias.",
    url: "views/dashboards/estudiante/dashboard.html"
  }
};

const userGreeting = document.getElementById("userGreeting");
const rolesCountBadge = document.getElementById("rolesCountBadge");
const rolesGrid = document.getElementById("rolesGrid");
const noRolesAlert = document.getElementById("noRolesAlert");

if (user) {
  const nombreCompleto = `${user.nombres ?? ""} ${user.apellidos ?? ""}`.trim();
  userGreeting.textContent = `Bienvenido, ${nombreCompleto || user.correo}`;
}

const rolesValidos = userRoles.filter((r) => ROLES_CONFIG[r]);

rolesCountBadge.textContent = `${rolesValidos.length} ${rolesValidos.length === 1 ? "rol activo" : "roles activos"}`;

if (rolesValidos.length === 0) {
  noRolesAlert.classList.remove("d-none");
} else {
  rolesValidos.forEach((clave) => {
    const cfg = ROLES_CONFIG[clave];
    const col = document.createElement("div");
    col.className = "col";
    col.innerHTML = `
      <a href="${cfg.url}" class="sigma-card">
        <div class="sigma-icon-box">
          <i class="bi ${cfg.icono}"></i>
        </div>
        <div class="sigma-card-title">${cfg.titulo}</div>
        <p class="sigma-card-desc">${cfg.desc}</p>
        <span class="sigma-btn-action">
          Ingresar <i class="bi bi-arrow-right-short fs-6"></i>
        </span>
      </a>
    `;
    rolesGrid.appendChild(col);
  });
}