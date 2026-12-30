/* ===== SIGMA · Controlador de Registro Administrativo (Secretaría / Admin) ===== */
(async function () {
  const actor = await SigmaAuth.guardPermission("Usuarios", "Crear");
  if (!actor) return;

  const form = document.getElementById("register");
  const roleSelect = document.getElementById("role");
  const alertEl = document.getElementById("alert");
  const backLink = document.getElementById("backLink");
  const submitBtn = form?.querySelector('button[type="submit"]');

  if (backLink) {
    backLink.href = SigmaAuth.homeFor(actor.rol);
  }

  // Cargar roles autorizados dinámicamente desde el backend
  try {
    const { roles } = await SigmaAPI.get("/api/roles/options");
    roleSelect.innerHTML = `<option value="" selected disabled>Tipo de usuario</option>` +
      roles
        .map((r) => `<option value="${SigmaUI.escapeHtml(r.id)}">${SigmaUI.escapeHtml(r.nombre)}</option>`)
        .join("");
  } catch (err) {
    SigmaUI.showAlert(alertEl, "error", err.message || "No se pudieron cargar los roles.");
  }

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const payload = {
      nombres: form.elements.name.value.trim(),
      correo: form.elements.email.value.trim(),
      cedula: form.elements.document.value.trim(),
      clave: form.elements.password.value,
      rol: form.elements.role.value,
      departamento: form.elements.department.value.trim(),
      estatus: "Activo",
    };

    if (!payload.nombres || !payload.correo || !payload.cedula || !payload.rol) {
      SigmaUI.showAlert(alertEl, "error", "Completa todos los campos obligatorios.");
      return;
    }
    if (payload.clave.length < 8) {
      SigmaUI.showAlert(alertEl, "error", "La contraseña inicial debe tener al menos 8 caracteres.");
      return;
    }

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = "Creando cuenta…";
    }

    try {
      const data = await SigmaAPI.post("/api/usuarios", payload);
      SigmaUI.showAlert(
        alertEl,
        "success",
        `Usuario creado correctamente: ${data.usuario.nombres} (${data.usuario.rolNombre}).`
      );
      form.reset();
    } catch (err) {
      SigmaUI.showAlert(alertEl, "error", err.message || "No se pudo crear el usuario.");
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = "Crear usuario";
      }
    }
  });
})();
