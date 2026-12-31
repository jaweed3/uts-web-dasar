(function () {
  "use strict";

  if (!document.body || document.body.dataset.page !== "login") {
    return;
  }

  const state = {
    submitting: false,
  };

  let form;
  let usernameInput;
  let passwordInput;
  let submitButton;
  let alertBox;
  let toggleButton;
  let modePill;
  let demoPanel;
  let demoFillButton;

  function cacheElements() {
    form = document.getElementById("login-form");
    usernameInput = document.getElementById("login-username");
    passwordInput = document.getElementById("login-password");
    submitButton = document.getElementById("login-submit");
    alertBox = document.getElementById("login-alert");
    toggleButton = document.getElementById("login-toggle-password");
    modePill = document.getElementById("login-mode");
    demoPanel = document.getElementById("login-demo");
    demoFillButton = document.getElementById("login-demo-fill");
  }

  function setModePill(info) {
    if (!modePill) {
      return;
    }

    const isApi = Boolean(info && info.mode === "api");

    modePill.className = `inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[10px] font-bold shadow-sm ${
      isApi
        ? "border-brand-200 bg-brand-50 text-brand-800"
        : "border-accent-300 bg-accent-50 text-accent-800"
    }`;
    modePill.innerHTML = `<span class="h-1.5 w-1.5 rounded-full ${
      isApi ? "bg-brand-500" : "bg-accent-500"
    }"></span>${isApi ? "API terhubung" : "Mode demo"}`;
    modePill.title = isApi
      ? `Terhubung ke ${info.apiBase || "API"}`
      : "Backend tidak terdeteksi. Data dan akun disimpan di browser.";

    if (demoPanel) {
      demoPanel.hidden = isApi;
      demoPanel.classList.toggle("hidden", isApi);
    }
  }

  function clearFieldError(fieldName) {
    if (!form) {
      return;
    }

    const field = form.elements[fieldName];
    const error = form.querySelector(`[data-field-error="${fieldName}"]`);

    if (field) {
      field.removeAttribute("aria-invalid");
    }

    if (error) {
      error.textContent = "";
      error.classList.add("hidden");
    }
  }

  function validateForm() {
    const username = usernameInput ? usernameInput.value.trim() : "";
    const password = passwordInput ? passwordInput.value : "";
    let valid = true;

    if (!username) {
      window.UI.setFieldError(form, "username", "Username wajib diisi.");
      valid = false;
    }

    if (!password) {
      window.UI.setFieldError(form, "password", "Password wajib diisi.");
      valid = false;
    }

    return valid;
  }

  function togglePasswordVisibility() {
    if (!passwordInput || !toggleButton) {
      return;
    }

    const show = passwordInput.type === "password";
    passwordInput.type = show ? "text" : "password";
    toggleButton.textContent = show ? "Sembunyikan" : "Lihat";
    toggleButton.setAttribute("aria-pressed", show ? "true" : "false");
    toggleButton.setAttribute(
      "aria-label",
      show ? "Sembunyikan password" : "Tampilkan password",
    );
    passwordInput.focus();
  }

  function fillDemoAccount() {
    if (!usernameInput || !passwordInput) {
      return;
    }

    usernameInput.value = "admin";
    passwordInput.value = "demo1234";
    clearFieldError("username");
    clearFieldError("password");
    window.UI.hideAlert(alertBox);
    passwordInput.focus();
  }

  async function handleSubmit(event) {
    event.preventDefault();

    if (state.submitting) {
      return;
    }

    window.UI.clearFormErrors(form);

    if (!validateForm()) {
      const target = usernameInput && !usernameInput.value.trim()
        ? usernameInput
        : passwordInput;
      if (target) {
        target.focus();
      }
      return;
    }

    state.submitting = true;
    window.UI.setButtonLoading(submitButton, true, "Memeriksa...");

    try {
      const user = await window.SiKandangAPI.login(
        usernameInput.value.trim(),
        passwordInput.value,
      );
      const next = window.SiKandangAuth
        ? window.SiKandangAuth.getNextTarget()
        : "index.html";
      window.location.replace(next || "index.html");
      return;
    } catch (error) {
      state.submitting = false;
      window.UI.setButtonLoading(submitButton, false);
      window.UI.applyDataErrors(form, error);
      window.UI.showAlert(
        alertBox,
        (error && error.message) || "Login gagal. Silakan coba lagi.",
        "error",
      );

      if (error && error.status === 401 && passwordInput) {
        passwordInput.value = "";
        passwordInput.focus();
      }
    }
  }

  async function initLogin() {
    cacheElements();

    if (!form || !usernameInput || !passwordInput || !submitButton) {
      return;
    }

    form.addEventListener("submit", handleSubmit);

    form.addEventListener("input", (event) => {
      const name = event.target && event.target.name;
      if (name) {
        clearFieldError(name);
      }
    });

    if (toggleButton) {
      toggleButton.addEventListener("click", togglePasswordVisibility);
    }

    if (demoFillButton) {
      demoFillButton.addEventListener("click", fillDemoAccount);
    }

    if (window.SiKandangAPI) {
      try {
        const info = await window.SiKandangAPI.init();
        setModePill(info);
      } catch (error) {
        setModePill({ mode: "demo" });
      }
    }

    usernameInput.focus();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initLogin, { once: true });
  } else {
    initLogin();
  }
})();
