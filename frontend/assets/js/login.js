(function () {
  "use strict";

  if (!document.body || document.body.dataset.page !== "login") {
    return;
  }

  const state = {
    submitting: false,
    view: "login",
  };

  let loginForm;
  let loginUsername;
  let loginPassword;
  let loginSubmit;
  let loginAlert;
  let loginToggle;
  let registerForm;
  let registerNama;
  let registerUsername;
  let registerPassword;
  let registerKonfirmasi;
  let registerSubmit;
  let registerAlert;
  let registerToggle;
  let switchButton;
  let switchText;
  let title;
  let subtitle;
  let modePill;

  function cacheElements() {
    loginForm = document.getElementById("login-form");
    loginUsername = document.getElementById("login-username");
    loginPassword = document.getElementById("login-password");
    loginSubmit = document.getElementById("login-submit");
    loginAlert = document.getElementById("login-alert");
    loginToggle = document.getElementById("login-toggle-password");
    registerForm = document.getElementById("register-form");
    registerNama = document.getElementById("register-nama");
    registerUsername = document.getElementById("register-username");
    registerPassword = document.getElementById("register-password");
    registerKonfirmasi = document.getElementById("register-konfirmasi_password");
    registerSubmit = document.getElementById("register-submit");
    registerAlert = document.getElementById("register-alert");
    registerToggle = document.getElementById("register-toggle-password");
    switchButton = document.getElementById("auth-switch");
    switchText = document.getElementById("auth-switch-text");
    title = document.getElementById("auth-title");
    subtitle = document.getElementById("auth-subtitle");
    modePill = document.getElementById("login-mode");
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
  }

  function clearFieldError(form, fieldName) {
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

  function validateLogin() {
    const username = loginUsername ? loginUsername.value.trim() : "";
    const password = loginPassword ? loginPassword.value : "";
    let valid = true;

    if (!username) {
      window.UI.setFieldError(loginForm, "username", "Username wajib diisi.");
      valid = false;
    } else if (username.length < 3) {
      window.UI.setFieldError(
        loginForm,
        "username",
        "Username minimal 3 karakter.",
      );
      valid = false;
    } else if (!/^[a-z0-9_.-]+$/i.test(username)) {
      window.UI.setFieldError(
        loginForm,
        "username",
        "Username hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.",
      );
      valid = false;
    }

    if (!password) {
      window.UI.setFieldError(loginForm, "password", "Password wajib diisi.");
      valid = false;
    } else if (password.length < 8) {
      window.UI.setFieldError(
        loginForm,
        "password",
        "Password minimal 8 karakter.",
      );
      valid = false;
    }

    return valid;
  }

  function validateRegister() {
    const nama = registerNama ? registerNama.value.trim() : "";
    const username = registerUsername ? registerUsername.value.trim() : "";
    const password = registerPassword ? registerPassword.value : "";
    const konfirmasi = registerKonfirmasi ? registerKonfirmasi.value : "";
    let valid = true;

    if (!nama) {
      window.UI.setFieldError(registerForm, "nama", "Nama lengkap wajib diisi.");
      valid = false;
    }

    if (!username) {
      window.UI.setFieldError(registerForm, "username", "Username wajib diisi.");
      valid = false;
    } else if (username.length < 3) {
      window.UI.setFieldError(
        registerForm,
        "username",
        "Username minimal 3 karakter.",
      );
      valid = false;
    } else if (!/^[a-z0-9_.-]+$/i.test(username)) {
      window.UI.setFieldError(
        registerForm,
        "username",
        "Username hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.",
      );
      valid = false;
    }

    if (!password) {
      window.UI.setFieldError(registerForm, "password", "Password wajib diisi.");
      valid = false;
    } else if (password.length < 8) {
      window.UI.setFieldError(
        registerForm,
        "password",
        "Password minimal 8 karakter.",
      );
      valid = false;
    }

    if (!konfirmasi) {
      window.UI.setFieldError(
        registerForm,
        "konfirmasi_password",
        "Konfirmasi password wajib diisi.",
      );
      valid = false;
    } else if (konfirmasi !== password) {
      window.UI.setFieldError(
        registerForm,
        "konfirmasi_password",
        "Konfirmasi password tidak cocok.",
      );
      valid = false;
    }

    return valid;
  }

  function togglePasswordVisibility(button, input) {
    if (!button || !input) {
      return;
    }

    const show = input.type === "password";
    input.type = show ? "text" : "password";
    button.textContent = show ? "Sembunyikan" : "Lihat";
    button.setAttribute("aria-pressed", show ? "true" : "false");
    button.setAttribute(
      "aria-label",
      show ? "Sembunyikan password" : "Tampilkan password",
    );
    input.focus();
  }

  function redirectAfterAuth() {
    const next = window.SiKandangAuth
      ? window.SiKandangAuth.getNextTarget()
      : "index.html";
    window.location.replace(next || "index.html");
  }

  function setView(view) {
    state.view = view;
    const isRegister = view === "register";

    if (loginForm) {
      loginForm.classList.toggle("hidden", isRegister);
    }
    if (registerForm) {
      registerForm.classList.toggle("hidden", !isRegister);
    }
    if (title) {
      title.textContent = isRegister ? "Daftar peserta baru" : "Masuk ke akun";
    }
    if (subtitle) {
      subtitle.textContent = isRegister
        ? "Buat akun sendiri untuk mulai mencatat pakan dan panen telur."
        : "Gunakan akun yang terdaftar untuk melanjutkan pencatatan pakan dan panen telur.";
    }
    if (switchText) {
      switchText.textContent = isRegister
        ? "Sudah punya akun?"
        : "Belum punya akun?";
    }
    if (switchButton) {
      switchButton.textContent = isRegister ? "Masuk" : "Daftar peserta";
    }

    if (isRegister) {
      window.UI.clearFormErrors(registerForm);
      if (registerNama) {
        registerNama.focus();
      }
    } else {
      window.UI.clearFormErrors(loginForm);
      if (loginUsername) {
        loginUsername.focus();
      }
    }
  }

  async function handleLoginSubmit(event) {
    event.preventDefault();

    if (state.submitting) {
      return;
    }

    window.UI.clearFormErrors(loginForm);

    if (!validateLogin()) {
      const target =
        loginUsername && !loginUsername.value.trim()
          ? loginUsername
          : loginPassword;
      if (target) {
        target.focus();
      }
      return;
    }

    state.submitting = true;
    window.UI.setButtonLoading(loginSubmit, true, "Memeriksa...");

    try {
      await window.SiKandangAPI.login(
        loginUsername.value.trim(),
        loginPassword.value,
      );
      redirectAfterAuth();
      return;
    } catch (error) {
      state.submitting = false;
      window.UI.setButtonLoading(loginSubmit, false);
      window.UI.applyDataErrors(loginForm, error);
      window.UI.showAlert(
        loginAlert,
        (error && error.message) || "Login gagal. Silakan coba lagi.",
        "error",
      );

      if (error && error.status === 401 && loginPassword) {
        loginPassword.value = "";
        loginPassword.focus();
      }
    }
  }

  async function handleRegisterSubmit(event) {
    event.preventDefault();

    if (state.submitting) {
      return;
    }

    window.UI.clearFormErrors(registerForm);

    if (!validateRegister()) {
      return;
    }

    state.submitting = true;
    window.UI.setButtonLoading(registerSubmit, true, "Mendaftarkan...");

    try {
      await window.SiKandangAPI.register({
        nama: registerNama.value.trim(),
        username: registerUsername.value.trim(),
        password: registerPassword.value,
        konfirmasi_password: registerKonfirmasi.value,
      });
      redirectAfterAuth();
      return;
    } catch (error) {
      state.submitting = false;
      window.UI.setButtonLoading(registerSubmit, false);
      window.UI.applyDataErrors(registerForm, error);
      window.UI.showAlert(
        registerAlert,
        (error && error.message) || "Pendaftaran gagal. Silakan coba lagi.",
        "error",
      );
    }
  }

  function bindForm(form, onSubmit) {
    if (!form) {
      return;
    }

    form.addEventListener("submit", onSubmit);

    form.addEventListener("input", (event) => {
      const name = event.target && event.target.name;
      if (name) {
        clearFieldError(form, name);
      }
    });
  }

  function showEntryFlash() {
    const params = new URLSearchParams(window.location.search);
    const reason = params.get("reason");
    let flash =
      window.SiKandangAuth && typeof window.SiKandangAuth.consumeFlash === "function"
        ? window.SiKandangAuth.consumeFlash()
        : null;

    if (!flash && reason === "expired") {
      flash = {
        message:
          "Sesi kamu sudah berakhir. Silakan masuk lagi untuk melanjutkan.",
        tone: "info",
      };
    } else if (!flash && reason === "google_gagal") {
      flash = {
        message:
          "Login Google tidak selesai. Coba lagi, atau masuk dengan username dan password.",
        tone: "error",
      };
    } else if (!flash && reason === "login") {
      flash = {
        message: "Masuk dulu untuk melanjutkan.",
        tone: "info",
      };
    }

    if (flash && loginAlert) {
      window.UI.showAlert(loginAlert, flash.message, flash.tone || "info");
    }
  }

  function initLogin() {
    // Loading tidak boleh menunggu pengecekan API: kalau backend lambat,
    // form login tetap langsung bisa dipakai.
    if (window.SiKandangLoader) {
      window.SiKandangLoader.hide();
    }

    cacheElements();

    bindForm(loginForm, handleLoginSubmit);
    bindForm(registerForm, handleRegisterSubmit);

    if (loginToggle) {
      loginToggle.addEventListener("click", () =>
        togglePasswordVisibility(loginToggle, loginPassword),
      );
    }
    if (registerToggle) {
      registerToggle.addEventListener("click", () =>
        togglePasswordVisibility(registerToggle, registerPassword),
      );
    }
    if (switchButton) {
      switchButton.addEventListener("click", () =>
        setView(state.view === "login" ? "register" : "login"),
      );
    }

    setView(window.location.hash === "#daftar" ? "register" : "login");
    showEntryFlash();

    if (window.SiKandangAPI) {
      window.SiKandangAPI.init()
        .then((info) => setModePill(info))
        .catch(() => setModePill({ mode: "demo" }));

      // Tombol Google hanya muncul bila backend sudah dikonfigurasi.
      if (typeof window.SiKandangAPI.googleStatus === "function") {
        window.SiKandangAPI.googleStatus()
          .then((aktif) => {
            const wrap = document.getElementById("google-login-wrap");
            const tombol = document.getElementById("google-login");

            if (aktif && wrap && tombol) {
              tombol.href = window.SiKandangAPI.googleLoginUrl();
              wrap.classList.remove("hidden");
            }
          })
          .catch(() => {});
      }
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initLogin, { once: true });
  } else {
    initLogin();
  }
})();
