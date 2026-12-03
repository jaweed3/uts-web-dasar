const isLocalHost =
  window.location.hostname === "localhost" ||
  window.location.hostname === "127.0.0.1";

window.SIKANDANG_CONFIG = {
  API_BASE_URL: isLocalHost
    ? "http://localhost:8000/sikandang/api"
    : "/sikandang/api",
  MODE: "auto",
  REQUEST_TIMEOUT_MS: 6000,
  DETECT_TIMEOUT_MS: 1600,
};
