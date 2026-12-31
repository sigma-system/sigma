function guardarSesion(token, usuario, roles = [], permisos = {}) {
    localStorage.setItem("sigma_token", token);
    localStorage.setItem("sigma_user", JSON.stringify(usuario));
    localStorage.setItem("sigma_roles", JSON.stringify(roles));
    localStorage.setItem("sigma_permisos", JSON.stringify(permisos));

    // Si solo tiene 1 rol, lo marcamos activo automáticamente
    if (roles.length === 1) {
        localStorage.setItem("sigma_rol_activo", String(roles[0]).trim().toLowerCase());
    }
}

function obtenerUsuario() {
    const raw = localStorage.getItem("sigma_user");
    return raw ? JSON.parse(raw) : null;
}

function obtenerRoles() {
    const raw = localStorage.getItem("sigma_roles");
    return raw ? JSON.parse(raw) : [];
}

function establecerRolActivo(rol) {
    localStorage.setItem("sigma_rol_activo", String(rol).trim().toLowerCase());
}

function obtenerRolActivo() {
    return localStorage.getItem("sigma_rol_activo") || "";
}

function obtenerPermisos() {
    const raw = localStorage.getItem("sigma_permisos");
    return raw ? JSON.parse(raw) : {};
}

// Devuelve los módulos permitidos para el rol activo: { "Usuarios": ["ver", "crear"], ... }
function obtenerModulosActivos() {
    const rol = obtenerRolActivo();
    const permisos = obtenerPermisos();
    return (rol && permisos[rol]) ? permisos[rol] : {};
}

// Ejemplo: if (tienePermiso("Usuarios", "crear")) { ... }
function tienePermiso(modulo, accion) {
    const modulos = obtenerModulosActivos();
    const targetMod = Object.keys(modulos).find(
        (m) => m.trim().toLowerCase() === String(modulo).trim().toLowerCase()
    );
    if (!targetMod) return false;
    return modulos[targetMod].includes(String(accion).trim().toLowerCase());
}

function verificarAutenticacion(rutaLogin = "index.html") {
    if (!localStorage.getItem("sigma_token")) {
        window.location.href = rutaLogin;
    }
}

function cerrarSesion(rutaLogin = "index.html") {
    localStorage.removeItem("sigma_token");
    localStorage.removeItem("sigma_user");
    localStorage.removeItem("sigma_roles");
    localStorage.removeItem("sigma_permisos");
    localStorage.removeItem("sigma_rol_activo");
    window.location.href = rutaLogin;
}