tailwind.config = {
  theme: {
    extend: {
      colors: {
        cream: "#faf7f0",
        alice: "#f3f7f1",
        peri: "#cfe0d0",

        // Warna dasar 1: hijau (utama, aksi, status aman).
        brand: {
          50: "#f0fdf4",
          100: "#dcfce7",
          200: "#bbf7d0",
          300: "#86efac",
          400: "#4ade80",
          500: "#22c55e",
          600: "#16a34a",
          700: "#15803d",
          800: "#166534",
          900: "#14532d",
          950: "#052e16",
        },
        // Warna dasar 2: kuning keemasan (aksen panen telur).
        accent: {
          50: "#fffbeb",
          100: "#fef3c7",
          200: "#fde68a",
          300: "#fcd34d",
          400: "#fbbf24",
          500: "#f59e0b",
          600: "#d97706",
          700: "#b45309",
          800: "#92400e",
          900: "#78350f",
        },
        // Warna dasar 3: cokelat tanah (hangat, earthy).
        earth: {
          50: "#faf6f1",
          100: "#f3e9dd",
          200: "#e6d2ba",
          300: "#d4b48f",
          400: "#bd8f63",
          500: "#a26f43",
          600: "#855633",
          700: "#6b442b",
          800: "#553726",
          900: "#402a1e",
        },
      },
      fontFamily: {
        sans: [
          '"EB Garamond"',
          '"Goudy Bookletter 1911"',
          "Georgia",
          '"Times New Roman"',
          "serif",
        ],
        display: [
          '"Goudy Bookletter 1911"',
          '"EB Garamond"',
          "Georgia",
          '"Times New Roman"',
          "serif",
        ],
      },
      boxShadow: {
        card: "0 1px 2px rgba(28, 42, 34, 0.05), 0 18px 40px -32px rgba(21, 128, 61, 0.28)",
        float: "0 24px 60px -30px rgba(28, 42, 34, 0.40)",
        glow: "0 18px 40px -20px rgba(21, 128, 61, 0.40)",
      },
      keyframes: {
        "fade-up": {
          "0%": { opacity: "0", transform: "translateY(10px)" },
          "100%": { opacity: "1", transform: "translateY(0)" },
        },
        "toast-in": {
          "0%": { opacity: "0", transform: "translateY(10px) scale(0.98)" },
          "100%": { opacity: "1", transform: "translateY(0) scale(1)" },
        },
        shimmer: {
          "0%": { backgroundPosition: "100% 0" },
          "100%": { backgroundPosition: "-100% 0" },
        },
      },
      animation: {
        "fade-up": "fade-up 0.45s cubic-bezier(0.22, 1, 0.36, 1) both",
        "toast-in": "toast-in 0.25s cubic-bezier(0.22, 1, 0.36, 1) both",
      },
    },
  },
};
