(function () {
  "use strict";

  const W = 120;
  const H = 56;
  const GROUND = 46;
  const PIXEL = 2;

  const PALETTE = {
    R: "#e04a3f",
    W: "#fffaf0",
    S: "#d5e0d3",
    K: "#1c2a22",
    Y: "#f2a93b",
    E: "#e8c98f",
    F: "#fffdf6",
    B: "#b99055",
    G: "#5c9e5b",
    D: "#7a5c3e",
  };

  // Ayam bergaya Minecraft: jengger merah, mata hitam, paruh kuning,
  // pial merah, sayap abu muda, dua kaki bercakar (frame A/B) + pose bertelur.
  const CHICKEN_A = [
    "..........R.R...",
    "..........RRR...",
    ".........WWWWW..",
    ".WW......WWWWW..",
    ".WWWW....WWWKW..",
    ".WWWW....WWWWWYY",
    "..WWWWWWWWWWWWY.",
    "..WWWWWWWWWWWRR.",
    "...WWWSSSSWW..R.",
    "...WWSSSSSWW....",
    "...WWSSSSSWW....",
    "...WWSSSSWWW....",
    "....WWWWWWW.....",
    "......Y..Y......",
    "......Y.YYY.....",
    ".....YYY........",
  ];

  const CHICKEN_B = [
    "..........R.R...",
    "..........RRR...",
    ".........WWWWW..",
    ".WW......WWWWW..",
    ".WWWW....WWWKW..",
    ".WWWW....WWWWWYY",
    "..WWWWWWWWWWWWY.",
    "..WWWWWWWWWWWRR.",
    "...WWWSSSSWW..R.",
    "...WWSSSSSWW....",
    "...WWSSSSSWW....",
    "...WWSSSSWWW....",
    "....WWWWWWW.....",
    "......Y..Y......",
    ".....YYY.Y......",
    "........YYY.....",
  ];

  // Pose jongkok saat bertelur (badan turun 1 px, dua kaki menumpu).
  const CHICKEN_LAY = [
    "................",
    "..........R.R...",
    "..........RRR...",
    ".........WWWWW..",
    ".WW......WWWWW..",
    ".WWWW....WWWKW..",
    ".WWWW....WWWWWYY",
    "..WWWWWWWWWWWWY.",
    "..WWWWWWWWWWWRR.",
    "...WWWSSSSWW..R.",
    "...WWSSSSSWW....",
    "...WWSSSSSWW....",
    "...WWSSSSWWW....",
    "....WWWWWWW.....",
    "......Y..Y......",
    ".....YYYYYY.....",
  ];

  // Telur lebih bulat (7x8, ujung atas-bawah meruncing halus).
  const EGG = [
    "..BBB..",
    ".BEEEB.",
    "BEFFEEB",
    "BEFEEEB",
    "BEEEEEB",
    "BEEEEEB",
    ".BEEEB.",
    "..BBB..",
  ];

  const overlay = document.createElement("div");
  overlay.id = "sikandang-loader";
  overlay.className = "sikandang-loader";
  overlay.setAttribute("role", "status");
  overlay.setAttribute("aria-live", "polite");
  overlay.setAttribute(
    "aria-label",
    "Memuat data, klik atau tekan tombol apa saja untuk melewati",
  );
  overlay.innerHTML =
    '<div class="sikandang-loader-inner">' +
    '<canvas id="sikandang-loader-canvas" width="' +
    W +
    '" height="' +
    H +
    '" aria-hidden="true"></canvas>' +
    '<p class="sikandang-loader-text">Memuat data...</p>' +
    "</div>";

  document.body.appendChild(overlay);

  const canvas = overlay.querySelector("canvas");
  const ctx = canvas.getContext("2d");
  ctx.imageSmoothingEnabled = false;

  const shownAt = performance.now();
  // Loader mengikuti kesiapan data, bukan durasi tetap. Durasi tampil
  // minimum hanya untuk menghindari kedip (flicker) saat data sangat cepat.
  const MIN_LOADING_MS = 350;
  const MAX_LOADING_MS = 10000;
  const LAY_ANIM_MS = 900;
  const LAY_EGG_AT_MS = 280;
  const EGG_DELAY_MS = 5000; // jeda 5 detik setelah animasi bertelur selesai
  const chickenX = Math.round((W - 16 * PIXEL) / 2);
  const chickenY = GROUND - 16 * PIXEL;
  let hidden = false;
  let hideScheduled = false;
  let raf = 0;
  let last = shownAt;
  let groundOffset = 0;
  let stepTimer = 0;
  let frame = 0;
  let layState = "walk"; // walk -> lay -> wait -> lay ...
  let nextLayIn = 600; // telur pertama tepat setelah ayam mulai terlihat
  let layElapsed = 0;
  let eggLaid = false;
  const speed = 0.36;
  const eggs = [];

  function drawSprite(rows, x, y, scale) {
    for (let row = 0; row < rows.length; row += 1) {
      const line = rows[row];
      for (let col = 0; col < line.length; col += 1) {
        const color = PALETTE[line[col]];
        if (color) {
          ctx.fillStyle = color;
          ctx.fillRect(
            Math.round(x + col * scale),
            Math.round(y + row * scale),
            scale,
            scale,
          );
        }
      }
    }
  }

  function drawEgg(egg) {
    const alpha = egg.age > 3 ? Math.max(0, 1 - (egg.age - 3) / 0.8) : 1;
    if (alpha <= 0) {
      return;
    }

    ctx.save();
    ctx.globalAlpha = alpha;
    drawSprite(EGG, egg.x, egg.y, 1);
    ctx.restore();
  }

  function render(now) {
    const dt = Math.min(48, now - last);
    last = now;
    const sec = dt / 1000;
    const laying = layState === "lay";

    if (laying) {
      // Ayam berhenti jalan, jongkok, lalu mengeluarkan telur.
      layElapsed += dt;
      if (!eggLaid && layElapsed >= LAY_EGG_AT_MS) {
        eggLaid = true;
        eggs.push({
          x: chickenX + 10,
          y: GROUND - 22,
          vy: 0.1,
          age: 0,
        });
      }
      if (layElapsed >= LAY_ANIM_MS) {
        layState = "wait";
        nextLayIn = EGG_DELAY_MS;
        layElapsed = 0;
        eggLaid = false;
      }
    } else {
      nextLayIn -= dt;
      if (nextLayIn <= 0) {
        layState = "lay";
        layElapsed = 0;
        eggLaid = false;
        frame = 0;
      } else {
        // Jalan di tempat: cuma tanah yang bergeser ke kiri.
        groundOffset = (groundOffset + speed * (dt / 16.67)) % 12;
        stepTimer += dt;
        if (stepTimer >= 150) {
          stepTimer = 0;
          frame = frame === 0 ? 1 : 0;
        }
      }
    }

    ctx.clearRect(0, 0, W, H);

    // Tanah & rumput.
    for (let x = -12; x < W + 12; x += 12) {
      const gx = Math.round(x - groundOffset);
      ctx.fillStyle = PALETTE.G;
      ctx.fillRect(gx, GROUND - 1, 8, 1);
      ctx.fillRect(gx + 2, GROUND - 2, 2, 1);
      ctx.fillStyle = PALETTE.D;
      ctx.fillRect(gx + 9, GROUND + 3, 2, 1);
    }
    ctx.fillStyle = PALETTE.D;
    ctx.fillRect(0, GROUND, W, H - GROUND);
    ctx.fillStyle = "#8c6b48";
    ctx.fillRect(0, GROUND, W, 1);

    // Telur jatuh, memantul, ikut tanah saat ayam jalan, lalu memudar.
    for (let i = eggs.length - 1; i >= 0; i -= 1) {
      const egg = eggs[i];
      egg.age += sec;
      if (!laying) {
        egg.x -= speed * (dt / 16.67);
      }
      egg.vy += 0.16 * (dt / 16.67);
      egg.y += egg.vy;

      const floor = GROUND - 8;
      if (egg.y >= floor) {
        egg.y = floor;
        if (Math.abs(egg.vy) > 0.45) {
          egg.vy = -egg.vy * 0.32;
        } else {
          egg.vy = 0;
        }
      }

      if (egg.age > 3.8) {
        eggs.splice(i, 1);
      } else {
        drawEgg(egg);
      }
    }

    const sprite =
      laying && layElapsed < LAY_ANIM_MS * 0.7
        ? CHICKEN_LAY
        : frame === 0
          ? CHICKEN_A
          : CHICKEN_B;
    drawSprite(sprite, chickenX, chickenY, PIXEL);

    raf = window.requestAnimationFrame(render);
  }

  raf = window.requestAnimationFrame(render);

  function removeOverlay() {
    if (hidden) {
      return;
    }
    hidden = true;
    overlay.classList.add("is-hidden");
    window.cancelAnimationFrame(raf);
    window.setTimeout(() => overlay.remove(), 350);
  }

  // Data selesai dimuat: tutup overlay sekarang juga. Kalau data datang
  // lebih cepat dari durasi minimum, tunggu sisa minimumnya saja supaya
  // animasi tidak berkedip. Animasi ayam looping dan fade out kapan pun
  // data siap, tidak menunggu satu siklus animasi selesai.
  function hide() {
    if (hidden || hideScheduled) {
      return;
    }
    hideScheduled = true;
    const elapsed = performance.now() - shownAt;
    const sisaMinimum = Math.max(0, MIN_LOADING_MS - elapsed);
    window.setTimeout(removeOverlay, sisaMinimum);
  }

  // Klik atau tekan tombol apa pun untuk melewati loading (klik tidak ditelan).
  overlay.addEventListener("pointerdown", removeOverlay);
  window.addEventListener("keydown", removeOverlay, { once: true });

  // Pengaman kalau sebuah halaman lupa memanggil hide().
  window.setTimeout(removeOverlay, MAX_LOADING_MS);

  window.SiKandangLoader = { hide };
})();
