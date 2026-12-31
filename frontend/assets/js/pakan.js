(function () {
  "use strict";

  if (document.body.dataset.page !== "pakan") {
    return;
  }

  const state = {
    items: [],
    search: "",
    status: "all",
    loading: false,
    selected: null,
    deleting: null,
    draftDialogChecked: false,
  };

  let sourcePill;
  let tableBody;
  let countElement;
  let searchInput;
  let statusFilter;
  let loadAlert;
  let loadAlertText;
  let addButton;

  let pakanDialog;
  let pakanForm;
  let pakanDialogTitle;
  let pakanDialogSubtitle;
  let pakanStockField;
  let pakanEditNote;
  let pakanSubmit;

  let stokDialog;
  let stokForm;
  let stokPakanName;
  let stokPakanCurrent;
  let stokSubmit;

  let hapusDialog;
  let hapusPakanName;
  let hapusAlert;
  let deleteSubmit;

  const NAMA_PAKAN_PATTERN = /^[A-Za-z0-9 ._()-]+$/;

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

  function ensureLoggedIn(message) {
    if (isLoggedIn()) {
      return true;
    }
    if (
      window.SiKandangAuth &&
      typeof window.SiKandangAuth.requireLogin === "function"
    ) {
      window.SiKandangAuth.requireLogin(message);
    }
    return false;
  }

  function cacheElements() {
    sourcePill = document.getElementById("data-source");
    tableBody = document.getElementById("pakan-body");
    countElement = document.getElementById("pakan-count");
    searchInput = document.getElementById("pakan-search");
    statusFilter = document.getElementById("pakan-filter");
    loadAlert = document.getElementById("load-alert");
    loadAlertText = document.getElementById("load-alert-text");
    addButton = document.getElementById("add-pakan");

    pakanDialog = document.getElementById("pakan-dialog");
    pakanForm = document.getElementById("pakan-form");
    pakanDialogTitle = document.getElementById("pakan-dialog-title");
    pakanDialogSubtitle = document.getElementById("pakan-dialog-subtitle");
    pakanStockField = document.getElementById("pakan-stok-field");
    pakanEditNote = document.getElementById("pakan-edit-note");
    pakanSubmit = document.getElementById("pakan-submit");

    stokDialog = document.getElementById("stok-dialog");
    stokForm = document.getElementById("stok-form");
    stokPakanName = document.getElementById("stok-pakan-name");
    stokPakanCurrent = document.getElementById("stok-pakan-current");
    stokSubmit = document.getElementById("stok-submit");

    hapusDialog = document.getElementById("hapus-dialog");
    hapusPakanName = document.getElementById("hapus-pakan-name");
    hapusAlert = document.getElementById("hapus-alert");
    deleteSubmit = document.getElementById("pakan-delete-submit");
  }

  function formatCount(filteredCount, totalCount) {
    if (filteredCount === totalCount) {
      return `${totalCount} jenis pakan`;
    }
    return `${filteredCount} dari ${totalCount} jenis pakan`;
  }

  function filteredItems() {
    const keyword = state.search.trim().toLowerCase();

    return state.items.filter((item) => {
      const meta = UI.getStockMeta(item.stok_kg, item.stok_awal);

      if (state.status !== "all" && meta.status !== state.status) {
        return false;
      }

      if (keyword && !item.nama_pakan.toLowerCase().includes(keyword)) {
        return false;
      }

      return true;
    });
  }

  function rowActionButtons(item) {
    return `
      <div class="row-actions flex flex-wrap items-center justify-end gap-0.5">
        <button type="button" data-action="edit" data-id="${item.id_pakan}"
          class="rounded-lg px-2 py-1.5 text-[11.5px] font-bold text-blue-600 transition hover:bg-blue-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">Edit</button>
        <button type="button" data-action="stock" data-id="${item.id_pakan}"
          class="rounded-lg px-2 py-1.5 text-[11.5px] font-bold text-brand-700 transition hover:bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600">Stok Masuk</button>
        <button type="button" data-action="delete" data-id="${item.id_pakan}"
          class="rounded-lg px-2 py-1.5 text-[11.5px] font-bold text-rose-600 transition hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">Hapus</button>
      </div>
    `;
  }

  function pakanRow(item, index) {
    const meta = UI.getStockMeta(item.stok_kg, item.stok_awal);
    const stockTone =
      meta.status === "warning"
        ? "text-amber-700"
        : meta.status === "critical"
          ? "text-rose-600"
          : "text-[#1c2a22]";

    const rowTone =
      meta.status === "warning"
        ? "bg-amber-50/30 hover:bg-amber-50/60"
        : meta.status === "critical"
          ? "bg-rose-50/30 hover:bg-rose-50/60"
          : "hover:bg-[#f3f6ef]/70";

    return `
      <tr class="transition ${rowTone}">
        <td data-label="#" class="cell-index whitespace-nowrap px-5 py-3.5 text-[12px] font-semibold text-[#74857a]">${String(
          index + 1,
        ).padStart(2, "0")}</td>
        <td data-label="Nama Pakan" class="cell-name px-5 py-3.5">
          <div class="flex min-w-0 flex-col items-end gap-0.5 md:items-start">
            <span class="pakan-name text-[13px] font-extrabold text-[#1c2a22]" title="${UI.escapeHTML(
              item.nama_pakan,
            )}">${UI.escapeHTML(item.nama_pakan)}</span>
            <span class="text-[10px] font-medium text-[#74857a]">ID #${item.id_pakan}</span>
          </div>
        </td>
        <td data-label="Stok (kg)" class="whitespace-nowrap px-5 py-3.5">
          <span class="text-[13px] font-extrabold ${stockTone}">${UI.formatNumber(
            item.stok_kg,
          )}</span>
          <span class="text-[11px] font-medium text-[#74857a]">kg</span>
        </td>
        <td data-label="Sisa Stok" class="px-5 py-3.5">
          <div class="progress-wrap flex min-w-[8rem] flex-col gap-1">
            <div class="h-2 overflow-hidden rounded-full bg-[#f3f6ef]">
              <div class="progress-fill h-full rounded-full bg-gradient-to-r ${meta.barClass}" style="width:${meta.percent}%"></div>
            </div>
            <div class="flex items-center justify-between gap-2">
              <span class="text-[10px] font-medium text-[#74857a]">${meta.percent}%</span>
              <span class="text-[10px] font-medium text-[#74857a]">${UI.formatNumber(
                meta.initial,
              )} kg</span>
            </div>
          </div>
        </td>
        <td data-label="Status" class="whitespace-nowrap px-5 py-3.5">
          <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold ${meta.badgeClass}">${meta.label}</span>
        </td>
        <td data-label="Aksi" class="cell-actions whitespace-nowrap px-5 py-3.5 text-right">
          ${rowActionButtons(item)}
        </td>
      </tr>
    `;
  }

  function renderTable() {
    if (!tableBody) {
      return;
    }

    if (!state.items.length) {
      const guest = !isLoggedIn();
      tableBody.innerHTML = UI.tableEmptyRow(6, {
        title: "Belum ada pakan",
        text: guest
          ? "Masuk untuk melihat dan mengelola data pakan peternakanmu."
          : "Tambahkan jenis pakan pertama supaya stok dan catatan harian bisa dikelola.",
        action: guest
          ? '<a href="login.html?next=pakan.html" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-brand-800">Masuk sekarang</a>'
          : '<button type="button" data-empty-add class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-brand-800">Tambah pakan</button>',
      });
      if (countElement) {
        countElement.textContent = "0 jenis pakan";
      }
      return;
    }

    const items = filteredItems();

    if (!items.length) {
      tableBody.innerHTML = UI.tableEmptyRow(6, {
        title: "Tidak ada hasil",
        text: "Coba kata kunci lain atau ubah filter status pakan.",
        action:
          '<button type="button" data-clear-filter class="mt-4 inline-flex items-center gap-1.5 rounded-lg border border-[#d5e0d3] bg-white px-3.5 py-2 text-xs font-bold text-[#1c2a22] transition hover:bg-[#f3f6ef]">Bersihkan filter</button>',
      });
    } else {
      tableBody.innerHTML = items.map(pakanRow).join("");
    }

    if (countElement) {
      countElement.textContent = formatCount(items.length, state.items.length);
    }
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

  function setLoadingState() {
    if (tableBody) {
      tableBody.innerHTML = UI.tableLoadingRow(6, 4);
    }
    if (countElement) {
      countElement.textContent = "Memuat data...";
    }
  }

  async function load() {
    if (state.loading) {
      return;
    }

    state.loading = true;
    hideLoadError();
    setLoadingState();

    try {
      await waitForAuth();
      const info = await window.SiKandangAPI.init();
      state.items = await window.SiKandangAPI.getPakan();
      UI.setSourcePill(sourcePill, info);
      renderTable();
      restoreDraftDialog();
    } catch (error) {
      const message =
        error && error.message ? error.message : "Gagal memuat data pakan.";
      UI.setSourcePillError(sourcePill, message);
      showLoadError(message);

      if (tableBody) {
        tableBody.innerHTML = UI.tableErrorRow(6, message, "data-retry-load");
      }
      if (countElement) {
        countElement.textContent = "Data gagal dimuat";
      }
    } finally {
      state.loading = false;
      if (window.SiKandangLoader) {
        window.SiKandangLoader.hide();
      }
    }
  }

  function openAddDialog() {
    if (!ensureLoggedIn("Masuk dulu untuk mengelola pakan.")) {
      return;
    }
    pakanForm.reset();
    UI.clearFormErrors(pakanForm);
    pakanForm.elements.id_pakan.value = "";
    pakanDialogTitle.textContent = "Tambah Pakan";
    pakanDialogSubtitle.textContent =
      "Daftarkan jenis pakan baru beserta stok awalnya.";
    pakanStockField.classList.remove("hidden");
    pakanEditNote.classList.add("hidden");
    UI.openDialog(pakanDialog, addButton);
    setTimeout(() => pakanForm.elements.nama_pakan.focus(), 60);
  }

  // Kalau isian dialog Tambah Pakan dipulihkan dari draft setelah login ulang,
  // buka dialognya lagi supaya pengguna langsung melihat isiannya.
  function restoreDraftDialog() {
    if (state.draftDialogChecked) {
      return;
    }
    state.draftDialogChecked = true;

    if (!pakanForm || !pakanDialog || pakanDialog.open || !isLoggedIn()) {
      return;
    }

    const nama = pakanForm.elements.nama_pakan.value.trim();
    if (!nama) {
      return;
    }

    pakanForm.elements.id_pakan.value = "";
    UI.clearFormErrors(pakanForm);
    pakanDialogTitle.textContent = "Tambah Pakan";
    pakanDialogSubtitle.textContent =
      "Daftarkan jenis pakan baru beserta stok awalnya.";
    pakanStockField.classList.remove("hidden");
    pakanEditNote.classList.add("hidden");
    UI.openDialog(pakanDialog, addButton);
    setTimeout(() => pakanForm.elements.nama_pakan.focus(), 60);
  }

  function openEditDialog(item) {
    if (!ensureLoggedIn("Masuk dulu untuk mengelola pakan.")) {
      return;
    }
    UI.clearFormErrors(pakanForm);
    pakanForm.elements.id_pakan.value = item.id_pakan;
    pakanForm.elements.nama_pakan.value = item.nama_pakan;
    pakanForm.elements.stok_kg.value = item.stok_kg;
    pakanDialogTitle.textContent = "Edit Pakan";
    pakanDialogSubtitle.textContent =
      "Perbarui nama pakan. Stok tidak diubah dari form ini.";
    pakanStockField.classList.add("hidden");
    pakanEditNote.classList.remove("hidden");
    state.selected = item;
    UI.openDialog(pakanDialog, document.activeElement);
    setTimeout(() => pakanForm.elements.nama_pakan.focus(), 60);
  }

  function openStockDialog(item) {
    if (!ensureLoggedIn("Masuk dulu untuk mengelola pakan.")) {
      return;
    }
    stokForm.reset();
    UI.clearFormErrors(stokForm);
    stokForm.elements.id_pakan.value = item.id_pakan;
    stokPakanName.textContent = item.nama_pakan;
    stokPakanCurrent.textContent = `${UI.formatNumber(item.stok_kg)} kg`;
    state.selected = item;
    UI.openDialog(stokDialog, document.activeElement);
    setTimeout(() => stokForm.elements.jumlah.focus(), 60);
  }

  function openDeleteDialog(item) {
    if (!ensureLoggedIn("Masuk dulu untuk mengelola pakan.")) {
      return;
    }
    if (hapusAlert) {
      hapusAlert.hidden = true;
      hapusAlert.textContent = "";
    }
    hapusPakanName.textContent = item.nama_pakan;
    state.deleting = item;
    UI.openDialog(hapusDialog, document.activeElement);
  }

  function resetFilters() {
    state.search = "";
    state.status = "all";
    if (searchInput) {
      searchInput.value = "";
    }
    if (statusFilter) {
      statusFilter.value = "all";
    }
    renderTable();
  }

  async function handlePakanSubmit(event) {
    event.preventDefault();

    if (!ensureLoggedIn("Masuk dulu untuk mengelola pakan.")) {
      return;
    }

    UI.clearFormErrors(pakanForm);

    const id = pakanForm.elements.id_pakan.value;
    const nama = pakanForm.elements.nama_pakan.value.trim();
    const stokValue = pakanForm.elements.stok_kg.value;
    const isEdit = Boolean(id);
    let valid = true;

    if (!nama) {
      UI.setFieldError(pakanForm, "nama_pakan", "Nama pakan wajib diisi.");
      valid = false;
    } else if (nama.length > 100) {
      UI.setFieldError(
        pakanForm,
        "nama_pakan",
        "Nama pakan maksimal 100 karakter.",
      );
      valid = false;
    } else if (!NAMA_PAKAN_PATTERN.test(nama)) {
      UI.setFieldError(
        pakanForm,
        "nama_pakan",
        "Nama pakan hanya boleh huruf, angka, spasi, titik, garis bawah, tanda hubung, atau kurung.",
      );
      valid = false;
    }

    if (!isEdit && stokValue !== "") {
      const stok = Number(stokValue);
      if (!Number.isFinite(stok)) {
        UI.setFieldError(pakanForm, "stok_kg", "Stok awal harus berupa angka.");
        valid = false;
      } else if (stok < 0) {
        UI.setFieldError(
          pakanForm,
          "stok_kg",
          "Stok awal tidak boleh negatif.",
        );
        valid = false;
      } else if (stok > 100000) {
        UI.setFieldError(
          pakanForm,
          "stok_kg",
          "Stok awal maksimal 100000 kg.",
        );
        valid = false;
      }
    }

    if (!valid) {
      return;
    }

    UI.setButtonLoading(pakanSubmit, true, "Menyimpan...");

    try {
      if (isEdit) {
        await window.SiKandangAPI.updatePakan(id, { nama_pakan: nama });
        UI.toast("Nama pakan berhasil diperbarui.", "success");
      } else {
        await window.SiKandangAPI.addPakan({
          nama_pakan: nama,
          stok_kg: stokValue === "" ? 0 : Number(stokValue),
        });
        UI.toast("Pakan baru berhasil ditambahkan.", "success");
      }

      UI.closeDialog(pakanDialog);
      await load();
    } catch (error) {
      const applied = UI.applyDataErrors(pakanForm, error);
      if (!applied) {
        UI.showAlert(
          pakanForm.querySelector("[data-form-alert]"),
          error.message || "Gagal menyimpan pakan.",
        );
      }
    } finally {
      UI.setButtonLoading(pakanSubmit, false);
    }
  }

  async function handleStokSubmit(event) {
    event.preventDefault();

    if (!ensureLoggedIn("Masuk dulu untuk mengelola pakan.")) {
      return;
    }

    UI.clearFormErrors(stokForm);

    const id = stokForm.elements.id_pakan.value;
    const jumlahValue = stokForm.elements.jumlah.value;
    const jumlah = Number(jumlahValue);

    if (jumlahValue === "" || !Number.isFinite(jumlah) || jumlah <= 0) {
      UI.setFieldError(
        stokForm,
        "jumlah",
        "Jumlah tambahan harus lebih dari 0 kg.",
      );
      return;
    }

    if (jumlah > 100000) {
      UI.setFieldError(
        stokForm,
        "jumlah",
        "Jumlah tambahan maksimal 100000 kg.",
      );
      return;
    }

    UI.setButtonLoading(stokSubmit, true, "Menambahkan...");

    try {
      await window.SiKandangAPI.addStokPakan(id, jumlah);
      UI.toast(`Stok bertambah ${UI.formatNumber(jumlah)} kg.`, "success");
      UI.closeDialog(stokDialog);
      await load();
    } catch (error) {
      const applied = UI.applyDataErrors(stokForm, error);
      if (!applied) {
        UI.showAlert(
          stokForm.querySelector("[data-form-alert]"),
          error.message || "Gagal menambah stok.",
        );
      }
    } finally {
      UI.setButtonLoading(stokSubmit, false);
    }
  }

  async function handleDelete() {
    if (!state.deleting) {
      return;
    }

    if (!ensureLoggedIn("Masuk dulu untuk mengelola pakan.")) {
      return;
    }

    UI.setButtonLoading(deleteSubmit, true, "Menghapus...");

    try {
      await window.SiKandangAPI.deletePakan(state.deleting.id_pakan);
      UI.closeDialog(hapusDialog);
      UI.toast("Pakan berhasil dihapus.", "success");
      state.deleting = null;
      await load();
    } catch (error) {
      if (hapusAlert) {
        hapusAlert.hidden = false;
        hapusAlert.textContent = error.message || "Gagal menghapus pakan.";
      }
    } finally {
      UI.setButtonLoading(deleteSubmit, false);
    }
  }

  function attachInputCleanup(form) {
    if (!form) {
      return;
    }

    form.addEventListener("input", (event) => {
      const field = event.target;
      if (!field.name) {
        return;
      }
      field.removeAttribute("aria-invalid");
      const error = form.querySelector(`[data-field-error="${field.name}"]`);
      if (error) {
        error.classList.add("hidden");
      }
    });
  }

  function bindEvents() {
    if (addButton) {
      addButton.addEventListener("click", openAddDialog);
    }

    if (pakanForm) {
      pakanForm.addEventListener("submit", handlePakanSubmit);
      attachInputCleanup(pakanForm);
    }

    if (stokForm) {
      stokForm.addEventListener("submit", handleStokSubmit);
      attachInputCleanup(stokForm);
    }

    if (deleteSubmit) {
      deleteSubmit.addEventListener("click", handleDelete);
    }

    if (searchInput) {
      const searchHandler = UI.debounce(() => {
        state.search = searchInput.value;
        renderTable();
      }, 180);

      searchInput.addEventListener("input", searchHandler);
    }

    if (statusFilter) {
      statusFilter.addEventListener("change", () => {
        state.status = statusFilter.value;
        renderTable();
      });
    }

    if (tableBody) {
      tableBody.addEventListener("click", (event) => {
        const addEmpty = event.target.closest("[data-empty-add]");
        if (addEmpty) {
          openAddDialog();
          return;
        }

        const clearFilter = event.target.closest("[data-clear-filter]");
        if (clearFilter) {
          resetFilters();
          return;
        }

        const actionButton = event.target.closest("[data-action]");
        if (!actionButton) {
          return;
        }

        const item = state.items.find(
          (pakan) => Number(pakan.id_pakan) === Number(actionButton.dataset.id),
        );

        if (!item) {
          return;
        }

        if (actionButton.dataset.action === "edit") {
          openEditDialog(item);
        } else if (actionButton.dataset.action === "stock") {
          openStockDialog(item);
        } else if (actionButton.dataset.action === "delete") {
          openDeleteDialog(item);
        }
      });
    }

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
    });
  }

  document.addEventListener("DOMContentLoaded", () => {
    cacheElements();
    bindEvents();
    load();
  });
})();
