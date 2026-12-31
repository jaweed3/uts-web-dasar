(function () {
  "use strict";

  const W = 120;
  const H = 56;
  const GROUND = 46;
  const PIXEL = 2;

  const PALETTE = {
    R: "#e04a3f",
    W: "#fffaf0",
    O: "#d9c9a8",
    K: "#1c2a22",
    Y: "#f2a93b",
    E: "#e8c98f",
    F: "#fffdf6",
    B: "#b99055",
    G: "#5c9e5b",
    D: "#7a5c3e",
    C: "#d8e8d5",
  };

  const CHICKEN_A = [
    "..........RR",
    ".........RRRR",
    "....OO....WWWW",
    "...OWWOOOOWWWW",
    "..OWWWWWWWWWWWK",
    "..OWWWWWWWWWWWWYY",
    "...WWWWWWWWWWWWYY",
    "....WWWWWWWWWW",
    ".....WWWWWWWW",
    "......WWWWWW",
    "......W...W",
    ".....Y...Y",
    "....YY...YY",
  ];

  const CHICKEN_B = [
    "..........RR",
    ".........RRRR",
    "....OO....WWWW",
    "...OWWOOOOWWWW",
    "..OWWWWWWWWWWWK",
    "..OWWWWWWWWWWWWYY",
    "...WWWWWWWWWWWWYY",
    "....WWWWWWWWWW",
    ".....WWWWWWWW",
    "......WWWWWW",
    "......W...W",
    "......Y...Y",
    ".....YY...YY",
  ];

  const EGG = [".BBB.", "BEEEB", "BEFFE", "BEFFE", ".BBB."];

  const overlay = document.createElement("div");
  overlay.id = "sikandang-loader";
  overlay.className = "sikandang-loader";
  overlay.setAttribute("role", "status");
  overlay.setAttribute("aria-live", "polite");
  overlay.setAttribute("aria-label", "Memuat data...");
  overlay.innerHTML =
    '<canvas id="sikandang-loader-canvas" width="' +
    W +
    '" height="' +
    H +
    '" aria-hidden="true"></canvas>';

  document.body.appendChild(overlay);

  const canvas = overlay.querySelector("canvas");
  const ctx = canvas.getContext("2d");
  ctx.imageSmoothingEnabled = false;

  const shownAt = performance.now();
  const EXTRA_LOADING_MS = 3000;
  const EGG_INTERVAL_MS = 2000;
  const LAY_PAUSE_MS = 550;
  const chickenX = Math.round((W - 18 * PIXEL) / 2);
  let hidden = false;
  let hideScheduled = false;
  let raf = 0;
  let last = shownAt;
  let eggTimer = 1000; // telur pertama muncul ~1 detik setelah halaman dibuka
  let pauseLeft = 0;
  let paused = false;
  let stepTimer = 0;
  let frame = 0;
  let groundOffset = 0;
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

    // Ayam jalan di tempat; tiap 2 detik ia berhenti sejenak untuk bertelur.
    eggTimer += dt;
    paused = pauseLeft > 0;
    if (paused) {
      pauseLeft = Math.max(0, pauseLeft - dt);
      frame = 0;
    } else {
      groundOffset = (groundOffset + speed * (dt / 16.67)) % 12;

      stepTimer += dt;
      if (stepTimer >= 150) {
        stepTimer = 0;
        frame = frame === 0 ? 1 : 0;
      }

      if (eggTimer >= EGG_INTERVAL_MS) {
        eggTimer = 0;
        pauseLeft = LAY_PAUSE_MS;
        paused = true;
        frame = 0;
        eggs.push({
          x: chickenX + 12,
          y: GROUND - 26 + 14,
          vy: 0.1,
          age: 0,
        });
      }
    }

    ctx.clearRect(0, 0, W, H);

    // Tanah & rumput bergeser ke kiri mengikuti langkah ayam.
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

    // Telur jatuh, memantul, ikut bergeser ke kiri bersama tanah, lalu memudar.
    for (let i = eggs.length - 1; i >= 0; i -= 1) {
      const egg = eggs[i];
      egg.age += sec;
      if (!paused) {
        egg.x -= speed * (dt / 16.67);
      }
      egg.vy += 0.16 * (dt / 16.67);
      egg.y += egg.vy;

      const floor = GROUND - 5;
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

    // Saat bertelur ayam sedikit jongkok, lalu lanjut jalan di tempat.
    const bob = paused ? 1 : frame === 0 ? 0 : -1;
    drawSprite(frame === 0 ? CHICKEN_A : CHICKEN_B, chickenX, GROUND - 26 + bob, PIXEL);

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

  // Data selesai dimuat? Tunggu tambahan 3 detik supaya ayam sempat
  // berhenti bertelur sebelum loading ditutup.
  function hide() {
    if (hidden || hideScheduled) {
      return;
    }
    hideScheduled = true;
    window.setTimeout(removeOverlay, EXTRA_LOADING_MS);
  }

  // Pengaman kalau sebuah halaman lupa memanggil hide().
  window.setTimeout(removeOverlay, 12000);

  window.SiKandangLoader = { hide };
})();
