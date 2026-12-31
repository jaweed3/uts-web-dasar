(function () {
  "use strict";

  if (document.body.dataset.page !== "beranda") {
    return;
  }

  const state = {
    loading: false,
    loadedOnce: false,
  };

  let loadAlert;
  let loadAlertText;
  let sourcePill;
  let stockGrid;
  let latestBody;
  let cuacaCard;

  function cacheElements() {
    loadAlert = document.getElementById("load-alert");
    loadAlertText = document.getElementById("load-alert-text");
    sourcePill = document.getElementById("data-source");
    stockGrid = document.getElementById("stock-grid");
    latestBody = document.getElementById("latest-body");
    cuacaCard = document.getElementById("cuaca-card");
  }

  function sum(items, field) {
    return items.reduce((total, item) => total + (Number(item[field]) || 0), 0);
  }

  function isLoggedIn() {
    return Boolean(
      window.SiKandangAuth &&
        typeof window.SiKandangAuth.isLoggedIn === "function" &&
        window.SiKandangAuth.isLoggedIn(),
    );
  }

  async function waitForAuth() {
    if (window.SiKandangAuth && window.SiKandangAuth.ready) {
      try {
        await window.SiKandangAuth.ready;
      } catch (error) {}
    }
  }

  function sessionLabel() {
    const hour = new Date().getHours();
    if (hour < 11) return "Pagi";
    if (hour < 15) return "Siang";
    if (hour < 19) return "Sore";
    return "Malam";
  }

  function setStat(key, value) {
    const valueElement = document.querySelector(`[data-stat="${key}"]`);
    if (!valueElement) {
      return;
    }

    valueElement.textContent = value;
    valueElement.classList.remove("hidden");

    const card = valueElement.closest("article");
    const skeleton = card ? card.querySelector("[data-stat-skeleton]") : null;
    if (skeleton) {
      skeleton.classList.add("hidden");
    }
  }

  function setStatsUnavailable() {
    document.querySelectorAll("[data-stat]").forEach((element) => {
      element.textContent = "—";
      element.classList.remove("hidden");
    });
    document.querySelectorAll("[data-stat-skeleton]").forEach((element) => {
      element.classList.add("hidden");
    });
  }

  function renderStats(pakan, catatan) {
    const kandang = new Set(
      catatan
        .map((item) =>
          String(item.kandang || "")
            .trim()
            .toUpperCase(),
        )
        .filter(Boolean),
    );

    setStat("pakan", UI.formatNumber(pakan.length, 0));
    setStat("stok", UI.formatNumber(sum(pakan, "stok_kg")));
    setStat("telur", UI.formatNumber(sum(catatan, "jumlah_telur"), 0));
    setStat("kandang", UI.formatNumber(kandang.size, 0));
    setStat("pakan-diberi", UI.formatNumber(sum(catatan, "jumlah_pakan_kg")));
    setStat("panen", UI.formatNumber(sum(catatan, "berat_telur_kg")));
  }

  function renderHero(pakan, catatan) {
    const latest = catatan[0];

    const kandang = document.querySelector("[data-hero-kandang]");
    const detail = document.querySelector("[data-hero-detail]");
    const date = document.querySelector("[data-hero-date]");
    const stockLabel = document.querySelector("[data-hero-stock-label]");
    const stockValue = document.querySelector("[data-hero-stock]");

    if (!latest) {
      if (kandang) {
        kandang.textContent = "Belum ada catatan";
      }
      if (detail) {
        detail.textContent = isLoggedIn()
          ? "Mulai catat pakan & panen pertama"
          : "Masuk untuk melihat data terbaru";
      }
      if (date) {
        date.textContent = "—";
      }
      if (stockLabel) {
        stockLabel.textContent = "Stok pakan";
      }
      if (stockValue) {
        stockValue.textContent = UI.formatNumber(sum(pakan, "stok_kg"));
      }
      return;
    }

    const pakanTerpakai =
      pakan.find((item) => Number(item.id_pakan) === Number(latest.id_pakan)) ||
      null;

    if (kandang) {
      kandang.textContent = `Kandang ${latest.kandang} — ${sessionLabel()}`;
    }

    if (detail) {
      detail.textContent = `Pemberian ${UI.formatNumber(
        latest.jumlah_pakan_kg,
      )} kg • Panen ${UI.formatNumber(latest.jumlah_telur, 0)} telur`;
    }

    if (date) {
      date.textContent = UI.formatDate(latest.tanggal);
    }

    if (stockLabel) {
      stockLabel.textContent = pakanTerpakai
        ? `Stok ${pakanTerpakai.nama_pakan}`
        : "Stok pakan";
    }

    if (stockValue) {
      stockValue.textContent = UI.formatNumber(
        pakanTerpakai ? pakanTerpakai.stok_kg : 0,
      );
    }
  }

  function stockCard(pakan) {
    const meta = UI.getStockMeta(pakan.stok_kg, pakan.stok_awal);

    return `
      <article class="group flex flex-col rounded-2xl border ${meta.borderClass} bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="flex items-center justify-between gap-3">
          <h3 class="truncate text-sm font-extrabold text-[#1c2a22]">${UI.escapeHTML(
            pakan.nama_pakan,
          )}</h3>
          <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold ${meta.badgeClass}">${meta.label}</span>
        </div>

        <div class="mt-3 flex items-baseline gap-1.5">
          <strong class="text-3xl font-extrabold tracking-[-0.01em] text-[#1c2a22]">${UI.formatNumber(
            pakan.stok_kg,
          )}</strong>
          <span class="text-xs font-bold text-[#4f6656]">kg</span>
        </div>

        <div class="mt-4">
          <div class="h-2 overflow-hidden rounded-full bg-[#f3f6ef]">
            <div class="progress-fill h-full rounded-full bg-gradient-to-r ${meta.barClass}" style="width:${meta.percent}%"></div>
          </div>
          <p class="mt-2 text-[11px] font-medium text-[#74857a]">${meta.note}</p>
        </div>

        <a href="pakan.html" class="mt-4 inline-flex w-fit items-center gap-1 text-[11px] font-bold text-brand-700 transition hover:gap-2 hover:text-brand-800">
          Kelola pakan
          <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true">
            <path d="M5 12h14m-5-5 5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
      </article>
    `;
  }

  function renderStok(pakan) {
    if (!stockGrid) {
      return;
    }

    if (!pakan.length) {
      const guest = !isLoggedIn();
      stockGrid.innerHTML = `
        <div class="rounded-2xl border border-dashed border-[#d5e0d3] bg-white md:col-span-3">
          ${UI.emptyState({
            title: "Belum ada data pakan",
            text: guest
              ? "Masuk untuk melihat dan mengelola stok pakan peternakanmu."
              : "Tambahkan jenis pakan terlebih dahulu supaya stok bisa dipantau dari beranda.",
            action: guest
              ? '<a href="login.html?next=index.html" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-brand-800">Masuk sekarang</a>'
              : '<a href="pakan.html" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-brand-800">Tambah pakan</a>',
          })}
        </div>
      `;
      return;
    }

    stockGrid.innerHTML = pakan.slice(0, 3).map(stockCard).join("");
  }

  function renderLatest(catatan) {
    if (!latestBody) {
      return;
    }

    if (!catatan.length) {
      const guest = !isLoggedIn();
      latestBody.innerHTML = UI.tableEmptyRow(6, {
        title: "Belum ada catatan harian",
        text: guest
          ? "Masuk untuk melihat catatan pemberian pakan dan panen telur."
          : "Catat pemberian pakan dan panen telur pertama untuk kandangmu.",
        action: guest
          ? '<a href="login.html?next=index.html" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-brand-800">Masuk sekarang</a>'
          : '<a href="catatan-harian.html" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-brand-800">Buat catatan</a>',
      });
      return;
    }

    latestBody.innerHTML = catatan
      .slice(0, 4)
      .map(
        (item) => `
          <tr class="transition hover:bg-[#f3f6ef]/70">
            <td data-label="Tanggal" class="whitespace-nowrap px-5 py-3.5 text-[13px] text-[#4f6656]">${UI.formatDate(
              item.tanggal,
            )}</td>
            <td data-label="Kandang" class="whitespace-nowrap px-5 py-3.5 text-[13px] font-extrabold text-[#1c2a22]">${UI.escapeHTML(
              item.kandang,
            )}</td>
            <td data-label="Pakan" class="px-5 py-3.5 text-[13px] text-[#4f6656]">${UI.escapeHTML(
              item.nama_pakan,
            )}</td>
            <td data-label="Jumlah" class="whitespace-nowrap px-5 py-3.5 text-[13px] text-[#4f6656]">${UI.formatNumber(
              item.jumlah_pakan_kg,
            )} kg</td>
            <td data-label="Telur" class="whitespace-nowrap px-5 py-3.5 text-[13px] text-[#4f6656]">${UI.formatNumber(
              item.jumlah_telur,
              0,
            )} butir</td>
            <td data-label="Berat" class="whitespace-nowrap px-5 py-3.5 text-[13px] text-[#4f6656]">${UI.formatNumber(
              item.berat_telur_kg,
            )} kg</td>
          </tr>
        `,
      )
      .join("");
  }

  function showLoadError(message) {
    if (loadAlert && loadAlertText) {
      loadAlert.hidden = false;
      loadAlertText.textContent = message;
    }
  }

  function hideLoadError() {
    if (loadAlert) {
      loadAlert.hidden = true;
    }
  }

  function renderErrorState(message) {
    setStatsUnavailable();

    if (stockGrid) {
      stockGrid.innerHTML = `
        <div class="rounded-2xl border border-rose-200 bg-rose-50 md:col-span-3">
          ${UI.emptyState({
            title: "Stok gagal dimuat",
            text: message,
            action:
              '<button type="button" data-retry-load class="mt-4 inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100">Coba lagi</button>',
          })}
        </div>
      `;
    }

    if (latestBody) {
      latestBody.innerHTML = UI.tableErrorRow(6, message, "data-retry-load");
    }
  }

  function renderCuaca(cuaca) {
    if (!cuacaCard) {
      return;
    }

    if (!cuaca) {
      cuacaCard.innerHTML = `<p class="text-xs font-medium text-[#74857a]">${
        isLoggedIn()
          ? "Data cuaca belum tersedia saat ini."
          : "Masuk terlebih dahulu untuk melihat data cuaca."
      }</p>`;
      return;
    }

    cuacaCard.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-5">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-[#74857a]">${UI.escapeHTML(
              cuaca.lokasi || "Lokasi",
            )}</p>
            <p class="mt-1 font-display text-3xl font-extrabold text-[#1c2a22]">${UI.formatNumber(
              cuaca.suhu_c,
              1,
            )}°C</p>
          </div>
          <div class="text-xs leading-5 text-[#4f6656]">
            <p class="font-bold text-[#1c2a22]">${UI.escapeHTML(
              cuaca.kondisi || "-",
            )}</p>
            <p>Kelembapan ${UI.formatNumber(
              cuaca.kelembapan,
              0,
            )}% • Angin ${UI.formatNumber(
              cuaca.kecepatan_angin_kmj,
              1,
            )} km/j</p>
            <p>Curah hujan ${UI.formatNumber(cuaca.curah_hujan_mm, 1)} mm</p>
          </div>
        </div>
        <p class="text-[10px] font-medium text-[#74857a]">Sumber: ${UI.escapeHTML(
          cuaca.sumber || "Open-Meteo",
        )}</p>
      </div>
    `;
  }

  function renderCuacaError(message) {
    if (!cuacaCard) {
      return;
    }

    cuacaCard.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs font-medium text-rose-600">${UI.escapeHTML(message)}</p>
        <button type="button" data-retry-cuaca class="rounded-lg border border-[#d5e0d3] bg-white px-3 py-1.5 text-[11px] font-bold text-[#15803d] transition hover:bg-[#f3f6ef]">Coba lagi</button>
      </div>
    `;
  }

  async function loadCuaca() {
    if (!cuacaCard) {
      return;
    }

    cuacaCard.innerHTML =
      '<p class="text-xs font-medium text-[#74857a]">Memuat data cuaca...</p>';

    try {
      const cuaca = await window.SiKandangAPI.getCuaca();
      renderCuaca(cuaca);
    } catch (error) {
      renderCuacaError(
        error && error.message ? error.message : "Gagal memuat data cuaca.",
      );
    }
  }

  function maybeShowDemoNotice(info) {
    if (!info || info.mode !== "demo" || !info.fallback) {
      return;
    }

    try {
      if (window.sessionStorage.getItem("sikandang.demo.notice") === "1") {
        return;
      }
      window.sessionStorage.setItem("sikandang.demo.notice", "1");
    } catch (error) {}

    UI.toast(
      "Backend belum terdeteksi, jadi data demo ditampilkan. Semua fitur tetap bisa dicoba.",
      "info",
      "Mode demo aktif",
    );
  }

  async function load() {
    if (state.loading) {
      return;
    }

    state.loading = true;
    hideLoadError();

    try {
      await waitForAuth();

      // Tamu melihat landing page: tidak ada data yang dimuat, jadi tidak
      // ada angka nol palsu dan tidak ada request yang pasti ditolak 401.
      if (!isLoggedIn()) {
        return;
      }

      const info = await window.SiKandangAPI.init();

      const [pakan, catatan] = await Promise.all([
        window.SiKandangAPI.getPakan(),
        window.SiKandangAPI.getCatatan(),
      ]);

      UI.setSourcePill(sourcePill, info);
      maybeShowDemoNotice(info);

      renderStats(pakan, catatan);
      renderStok(pakan);
      renderLatest(catatan);
      renderHero(pakan, catatan);
      state.loadedOnce = true;
    } catch (error) {
      const message =
        error && error.message
          ? error.message
          : "Terjadi kesalahan saat memuat data.";
      UI.setSourcePillError(sourcePill, message);
      showLoadError(message);
      renderErrorState(message);
    } finally {
      state.loading = false;
      if (window.SiKandangLoader) {
        window.SiKandangLoader.hide();
      }
    }
  }

  document.addEventListener("DOMContentLoaded", () => {
    cacheElements();

    const retryButton = document.getElementById("load-retry");
    if (retryButton) {
      retryButton.setAttribute("data-retry-load", "");
    }

    document.addEventListener("click", (event) => {
      const retryButton = event.target.closest("[data-retry-load]");
      if (retryButton) {
        if (state.loading) {
          UI.toast("Data masih dimuat, tunggu sebentar.", "info");
          return;
        }
        UI.setButtonLoading(retryButton, true, "Memuat...");
        load().finally(() => {
          if (retryButton.isConnected) {
            UI.setButtonLoading(retryButton, false);
          }
        });
      }
      if (event.target.closest("[data-retry-cuaca]")) {
        loadCuaca();
      }
    });

    load();
    // Cuaca bagian dari dashboard, hanya dimuat untuk user login.
    waitForAuth().then(() => {
      if (isLoggedIn()) {
        loadCuaca();
      }
    });
  });
})();
