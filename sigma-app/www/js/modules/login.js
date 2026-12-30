/* ===== SIGMA · Controlador de Login ===== */
(async function () {
  // Si ya existe sesión activa, redirigir directamente al dashboard de su rol
  const current = await SigmaAuth.me();
  if (current) {
    location.replace(SigmaAuth.homeFor(current.rol));
    return;
  }

  const form = document.getElementById("login");
  const userInput = document.getElementById("user");
  const passInput = document.getElementById("password");
  const toggleBtn = document.getElementById("toggle");
  const alertEl = document.getElementById("alert");
  const submitBtn = form?.querySelector('button[type="submit"]');

  toggleBtn?.addEventListener("click", () => {
    const show = passInput.type === "password";
    passInput.type = show ? "text" : "password";
    toggleBtn.setAttribute("aria-pressed", String(show));
    toggleBtn.setAttribute("aria-label", show ? "Ocultar contraseña" : "Mostrar contraseña");
  });

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const user = userInput.value.trim();
    const password = passInput.value;

    if (!user || !password) {
      SigmaUI.showAlert(alertEl, "error", "Escribe tu usuario o documento y tu contraseña.");
      return;
    }

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = "Validando…";
    }

    try {
      const data = await SigmaAPI.post("/api/auth/login", { user, password });
      SigmaUI.showAlert(alertEl, "success", `Bienvenido, ${data.nombres}. Redirigiendo…`);
      setTimeout(() => {
        location.replace(data.homeUrl || SigmaAuth.homeFor(data.rol));
      }, 350);
    } catch (err) {
      SigmaUI.showAlert(alertEl, "error", err.message || "No se pudo iniciar sesión.");
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = "Iniciar sesión";
      }
    }
  });
})();
