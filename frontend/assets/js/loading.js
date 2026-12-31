(function () {
  "use strict";

  const W = 96;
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
  overlay.setAttribute("aria-label", "Memuat data");
  overlay.innerHTML =
    '<div class="sikandang-loader__card">' +
    '<canvas id="sikandang-loader-canvas" width="' +
    W +
    '" height="' +
    H +
    '" aria-hidden="true"></canvas>' +
    '<p class="sikandang-loader__text">Memuat data<span class="sikandang-loader__dots">...</span></p>' +
    '<p class="sikandang-loader__sub">Ayam sedang jalan &amp; bertelur...</p>' +
    "</div>";

  document.body.appendChild(overlay);

  const canvas = overlay.querySelector("canvas");
  const ctx = canvas.getContext("2d");
  ctx.imageSmoothingEnabled = false;

  const shownAt = performance.now();
  let hidden = false;
  let raf = 0;
  let last = shownAt;
  let eggTimer = 0;
  let stepTimer = 0;
  let frame = 0;
  let chickenX = -36;
  let groundOffset = 0;
  const speed = 0.32;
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
    const alpha = egg.age > 2.2 ? Math.max(0, 1 - (egg.age - 2.2) / 0.9) : 1;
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

    chickenX += speed * (dt / 16.67);
    if (chickenX > W + 6) {
      chickenX = -40;
    }
    groundOffset = (groundOffset + speed * (dt / 16.67)) % 12;

    stepTimer += dt;
    if (stepTimer >= 150) {
      stepTimer = 0;
      frame = frame === 0 ? 1 : 0;
    }

    eggTimer += sec;
    if (eggTimer >= 0.85) {
      eggTimer = 0;
      eggs.push({
        x: chickenX + 6,
        y: GROUND - 26 + 16,
        vy: 0.1,
        age: 0,
      });
    }

    ctx.clearRect(0, 0, W, H);

    // Awan pixel bergerak pelan di langit.
    ctx.fillStyle = PALETTE.C;
    const cloudX = Math.round((W - ((now / 90) % (W + 30))) + 10);
    ctx.fillRect(cloudX, 9, 10, 2);
    ctx.fillRect(cloudX + 2, 7, 6, 2);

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

    // Telur jatuh, memantul, lalu menghilang perlahan.
    for (let i = eggs.length - 1; i >= 0; i -= 1) {
      const egg = eggs[i];
      egg.age += sec;
      egg.vy += 0.16 * (dt / 16.67);
      egg.y += egg.vy;

      const floor = GROUND - 5;
      if (egg.y >= floor) {
        egg.y = floor;
        if (Math.abs(egg.vy) > 0.45) {
          egg.vy = -egg.vy * 0.32;
        } else {
          egg.vy = 0;
          egg.x -= 0.06 * (dt / 16.67);
        }
      }

      if (egg.age > 3.1) {
        eggs.splice(i, 1);
      } else {
        drawEgg(egg);
      }
    }

    const bob = frame === 0 ? 0 : -1;
    drawSprite(frame === 0 ? CHICKEN_A : CHICKEN_B, chickenX, GROUND - 26 + bob, PIXEL);

    raf = window.requestAnimationFrame(render);
  }

  raf = window.requestAnimationFrame(render);

  function hide() {
    if (hidden) {
      return;
    }
    hidden = true;

    const wait = Math.max(0, 700 - (performance.now() - shownAt));
    window.setTimeout(() => {
      overlay.classList.add("is-hidden");
      window.cancelAnimationFrame(raf);
      window.setTimeout(() => overlay.remove(), 400);
    }, wait);
  }

  // Pengaman kalau sebuah halaman lupa memanggil hide().
  window.setTimeout(hide, 6000);

  window.SiKandangLoader = { hide };
})();
