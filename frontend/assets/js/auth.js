(function () {
  "use strict";

  const LOGIN_PAGE = "login.html";
  const HOME_PAGE = "index.html";
  const NEXT_TARGET_PATTERN =
    /^(?:index|pakan|catatan-harian|riwayat-stok)\.html(?:[?#][^\r\n]*)?$/;
  const ROLE_LABELS = {
    admin: "Admin",
    petugas: "Petugas",
  };
  const FLASH_KEY = "sikandang.flash";
  const DRAFT_PREFIX = "sikandang.draft.";

  let redirecting = false;
  let currentUser = null;
  let pernahLogin = false;
  let readyResolve = null;
  const ready = new Promise((resolve) => {
    readyResolve = resolve;
  });

  // Sembunyikan elemen khusus login/tamu sampai status auth diketahui.
  document.documentElement.dataset.auth = "pending";

  function isLoginPage() {
    return document.body && document.body.dataset.page === "login";
  }

  function getNextTarget() {
    const params = new URLSearchParams(window.location.search);
    const raw = (params.get("next") || "").trim();

    // Hanya izinkan halaman frontend yang dikenal supaya parameter next
    // tidak bisa dipakai untuk open redirect ke situs lain.
    if (!NEXT_TARGET_PATTERN.test(raw)) {
      return HOME_PAGE;
    }

    return raw;
  }

  function currentPageForNext() {
    const file = window.location.pathname.split("/").pop() || HOME_PAGE;
    return `${file}${window.location.search}${window.location.hash}`;
  }

  function redirectToLogin(reason) {
    if (redirecting || isLoginPage()) {
      return;
    }

    redirecting = true;
    const params = new URLSearchParams({ next: currentPageForNext() });
    if (reason) {
      params.set("reason", reason);
    }
    window.location.replace(`${LOGIN_PAGE}?${params.toString()}`);
  }

  function setFlash(message, tone = "info") {
    try {
      window.sessionStorage.setItem(
        FLASH_KEY,
        JSON.stringify({ message, tone }),
      );
    } catch (error) {}
  }

  function consumeFlash() {
    try {
      const raw = window.sessionStorage.getItem(FLASH_KEY);
      window.sessionStorage.removeItem(FLASH_KEY);
      if (!raw) {
        return null;
      }
      const parsed = JSON.parse(raw);
      if (!parsed || !parsed.message) {
        return null;
      }
      return parsed;
    } catch (error) {
      return null;
    }
  }

  function saveFormDrafts() {
    try {
      const draft = {};
      let counter = 0;

      document.querySelectorAll("form").forEach((form) => {
        counter += 1;
        if (form.id === "login-form" || form.id === "register-form") {
          return;
        }

        const key = form.id || `form-${counter}`;
        const fields = {};

        Array.from(form.elements || []).forEach((field) => {
          if (!field.name) {
            return;
          }
          if (["password", "hidden", "file", "submit", "button"].includes(field.type)) {
            return;
          }
          if (field.type === "checkbox" || field.type === "radio") {
            if (field.checked) {
              fields[field.name] = field.value;
            }
            return;
          }
          const value = String(field.value == null ? "" : field.value);
          if (value !== "") {
            fields[field.name] = value;
          }
        });

        if (Object.keys(fields).length) {
          draft[key] = fields;
        }
      });

      if (Object.keys(draft).length) {
        window.sessionStorage.setItem(
          DRAFT_PREFIX + window.location.pathname,
          JSON.stringify(draft),
        );
      }
    } catch (error) {}
  }

  function restoreFormDrafts() {
    try {
      const storageKey = DRAFT_PREFIX + window.location.pathname;
      const raw = window.sessionStorage.getItem(storageKey);
      if (!raw) {
        return 0;
      }
      const draft = JSON.parse(raw);
      if (!draft || typeof draft !== "object") {
        return 0;
      }

      let restored = 0;
      const pendingSelects = [];

      function applyForm(formId, fields, collectPending) {
        const form =
          document.getElementById(formId) ||
          document.forms.namedItem?.(formId) ||
          null;
        if (!form) {
          return;
        }

        Object.keys(fields).forEach((name) => {
          const field = form.elements[name];
          if (!field || field.type === "hidden") {
            return;
          }
          const value = String(fields[name]);

          if (field.tagName === "SELECT") {
            const option = Array.from(field.options).find(
              (item) => item.value === value,
            );
            if (option) {
              field.value = value;
              restored += 1;
            } else if (collectPending) {
              pendingSelects.push({ formId, name, value });
            }
            return;
          }

          field.value = value;
          restored += 1;
        });
      }

      Object.keys(draft).forEach((formId) => {
        applyForm(formId, draft[formId], true);
      });

      window.sessionStorage.removeItem(storageKey);

      if (pendingSelects.length) {
        // Opsi pakan baru terisi setelah data selesai dimuat; coba lagi
        // berkala supaya pilihan tidak hilang saat koneksi lambat.
        let attempts = 0;
        const applyPendingSelects = () => {
          attempts += 1;
          for (let index = pendingSelects.length - 1; index >= 0; index -= 1) {
            const { formId, name, value } = pendingSelects[index];
            const form = document.getElementById(formId);
            const field = form && form.elements ? form.elements[name] : null;
            if (!field) {
              pendingSelects.splice(index, 1);
              continue;
            }
            if (field.value) {
              pendingSelects.splice(index, 1);
              continue;
            }
            const option = Array.from(field.options).find(
              (item) => item.value === value,
            );
            if (option) {
              field.value = value;
              pendingSelects.splice(index, 1);
            }
          }
          if (pendingSelects.length && attempts < 12) {
            window.setTimeout(applyPendingSelects, 600);
          }
        };
        window.setTimeout(applyPendingSelects, 400);
      }

      return restored;
    } catch (error) {
      return 0;
    }
  }

  function clearDrafts() {
    try {
      Object.keys(window.sessionStorage)
        .filter((key) => key.startsWith(DRAFT_PREFIX))
        .forEach((key) => window.sessionStorage.removeItem(key));
    } catch (error) {}
  }

  function setVisible(element, visible) {
    if (!element) {
      return;
    }

    element.hidden = !visible;
    element.classList.toggle("hidden", !visible);
  }

  function initialsOf(name) {
    const parts = String(name || "?")
      .trim()
      .split(/\s+/)
      .filter(Boolean);

    if (!parts.length) {
      return "?";
    }

    const initials = parts
      .slice(0, 2)
      .map((part) => {
        const first = part.match(/[\p{L}\p{N}]/u);
        return first ? first[0].toUpperCase() : "";
      })
      .filter(Boolean)
      .join("");

    return initials || "?";
  }

  function renderUser(user) {
    currentUser = user || null;
    if (user) {
      pernahLogin = true;
    }
    document.documentElement.dataset.auth = user ? "user" : "guest";

    document.querySelectorAll("[data-auth-login-wrap]").forEach((element) => {
      setVisible(element, !user);
    });
    document.querySelectorAll("[data-auth-user-wrap]").forEach((element) => {
      setVisible(element, Boolean(user));
    });

    if (!user) {
      return;
    }

    const name = user.nama || user.username || "Pengguna";

    document.querySelectorAll("[data-auth-name]").forEach((element) => {
      element.textContent = name;
    });
    document.querySelectorAll("[data-auth-role]").forEach((element) => {
      element.textContent = ROLE_LABELS[user.role] || user.role || "Pengguna";
    });
    document.querySelectorAll("[data-auth-initial]").forEach((element) => {
      element.textContent = initialsOf(name);
    });
  }

  function setLogoutLoading(button, loading) {
    if (!button) {
      return;
    }

    if (loading) {
      if (!button.dataset.originalHtml) {
        button.dataset.originalHtml = button.innerHTML;
      }
      button.disabled = true;
      button.setAttribute("aria-busy", "true");
      button.innerHTML =
        '<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span><span>Keluar...</span>';
      return;
    }

    button.disabled = false;
    button.removeAttribute("aria-busy");

    if (button.dataset.originalHtml) {
      button.innerHTML = button.dataset.originalHtml;
      delete button.dataset.originalHtml;
    }
  }

  async function handleLogout() {
    if (!window.SiKandangAPI || redirecting) {
      return;
    }

    const buttons = Array.from(
      document.querySelectorAll("[data-auth-logout]"),
    );
    buttons.forEach((button) => setLogoutLoading(button, true));

    try {
      await window.SiKandangAPI.logout();
      clearDrafts();
      redirecting = true;
      // Setelah keluar kembali ke landing page, bukan langsung form login.
      window.location.replace(HOME_PAGE);
    } catch (error) {
      buttons.forEach((button) => setLogoutLoading(button, false));

      if (window.UI && typeof window.UI.toast === "function") {
        window.UI.toast(
          error && error.message ? error.message : "Gagal keluar dari akun.",
          "error",
        );
      }
    }
  }

  function bindLogout() {
    document.addEventListener("click", (event) => {
      const button = event.target.closest("[data-auth-logout]");

      if (!button) {
        return;
      }

      event.preventDefault();
      handleLogout();
    });
  }

  async function initLoginPage(api) {
    let user = null;

    try {
      user = await api.me();
    } catch (error) {
      user = null;
    }

    if (user) {
      redirecting = true;
      renderUser(user);
      window.location.replace(getNextTarget());
      return;
    }

    renderUser(null);
  }

  // Halaman data (pakan, catatan, riwayat) hanya untuk user login karena
  // isinya data pribadi tiap peternak. Beranda berfungsi ganda: landing
  // page untuk tamu, dashboard untuk user yang sudah masuk.
  const PROTECTED_PAGES = ["pakan", "catatan", "riwayat"];

  async function initPublicPage(api) {
    let user = null;

    try {
      user = await api.me();
    } catch (error) {
      user = null;
    }

    renderUser(user);

    const page = document.body ? document.body.dataset.page : "";
    if (!user && PROTECTED_PAGES.includes(page)) {
      setFlash(
        "Masuk dulu untuk membuka halaman ini. Data tiap pengguna terpisah dan hanya bisa dilihat pemiliknya.",
        "info",
      );
      redirectToLogin("login");
      return;
    }

    const restored = restoreFormDrafts();
    if (restored > 0 && window.UI && typeof window.UI.toast === "function") {
      window.UI.toast(
        "Isian form sebelumnya sudah dikembalikan.",
        "info",
      );
    }
  }

  async function init() {
    bindLogout();

    window.addEventListener("sikandang:unauthorized", () => {
      if (isLoginPage()) {
        return;
      }

      saveFormDrafts();
      renderUser(null);
      if (!pernahLogin) {
        // Tamu yang membuka halaman data: pesannya ajakan masuk,
        // bukan "sesi berakhir" karena memang belum pernah login.
        setFlash(
          "Masuk dulu untuk membuka halaman ini. Data tiap pengguna terpisah dan hanya bisa dilihat pemiliknya.",
          "info",
        );
        redirectToLogin("login");
        return;
      }
      redirectToLogin("expired");
    });

    try {
      if (!window.SiKandangAPI) {
        if (!isLoginPage()) {
          renderUser(null);
        }
        return;
      }

      if (isLoginPage()) {
        await initLoginPage(window.SiKandangAPI);
      } else if (document.body && document.body.dataset.page) {
        await initPublicPage(window.SiKandangAPI);
      }
    } finally {
      readyResolve(currentUser);
    }
  }

  function isLoggedIn() {
    return Boolean(currentUser);
  }

  function getUser() {
    return currentUser;
  }

  function requireLogin(message) {
    if (currentUser) {
      return true;
    }

    setFlash(message || "Masuk dulu untuk mengelola data.", "info");
    redirectToLogin("login");
    return false;
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init, { once: true });
  } else {
    init();
  }

  window.SiKandangAuth = {
    getNextTarget,
    renderUser,
    ready,
    isLoggedIn,
    getUser,
    requireLogin,
    consumeFlash,
    setFlash,
    saveFormDrafts,
    restoreFormDrafts,
  };
})();
