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

  let redirecting = false;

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

  function redirectToLogin() {
    if (redirecting || isLoginPage()) {
      return;
    }

    redirecting = true;
    const next = encodeURIComponent(currentPageForNext());
    window.location.replace(`${LOGIN_PAGE}?next=${next}`);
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
      redirecting = true;
      window.location.replace(LOGIN_PAGE);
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
      window.location.replace(getNextTarget());
      return;
    }

    renderUser(null);
  }

  // Halaman boleh dibaca tanpa login; tombol tulis yang memicu 401
  // akan mengarahkan ke login lewat event sikandang:unauthorized.
  async function initPublicPage(api) {
    let user = null;

    try {
      user = await api.me();
    } catch (error) {
      user = null;
    }

    renderUser(user);
  }

  async function init() {
    bindLogout();

    window.addEventListener("sikandang:unauthorized", () => {
      if (isLoginPage()) {
        return;
      }

      renderUser(null);
      redirectToLogin();
    });

    if (!window.SiKandangAPI) {
      return;
    }

    if (isLoginPage()) {
      await initLoginPage(window.SiKandangAPI);
    } else if (document.body && document.body.dataset.page) {
      await initPublicPage(window.SiKandangAPI);
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init, { once: true });
  } else {
    init();
  }

  window.SiKandangAuth = {
    getNextTarget,
    renderUser,
  };
})();
