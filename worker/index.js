const API_PREFIX = "/sikandang/api";

const CORS_HEADERS = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Methods": "GET, POST, PUT, DELETE, OPTIONS",
  "Access-Control-Allow-Headers": "Content-Type, Accept",
};

function jsonResponse(payload, status = 200) {
  return new Response(JSON.stringify(payload), {
    status,
    headers: {
      "Content-Type": "application/json; charset=utf-8",
      ...CORS_HEADERS,
    },
  });
}

function success(data = null, message = "", status = 200) {
  const payload = { success: true, data };
  if (message) {
    payload.message = message;
  }
  return jsonResponse(payload, status);
}

function error(message, status = 400, errors = null) {
  const payload = { success: false, message };
  if (errors && Object.keys(errors).length > 0) {
    payload.errors = errors;
  }
  return jsonResponse(payload, status);
}

async function parseBody(request) {
  try {
    const data = await request.json();
    return data && typeof data === "object" && !Array.isArray(data) ? data : {};
  } catch {
    return {};
  }
}

function isValidDate(str) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(str)) {
    return false;
  }
  const d = new Date(`${str}T00:00:00Z`);
  return !Number.isNaN(d.getTime()) && d.toISOString().slice(0, 10) === str;
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    const method = request.method.toUpperCase();

    if (!url.pathname.startsWith(API_PREFIX)) {
      return env.ASSETS.fetch(request);
    }

    if (method === "OPTIONS") {
      return new Response(null, { status: 204, headers: CORS_HEADERS });
    }

    let path = url.pathname.slice(API_PREFIX.length).replace(/\/+$/, "");
    if (!path.startsWith("/")) {
      path = `/${path}`;
    }

    try {
      const db = env.DB;

      if (method === "GET" && path === "/pakan") {
        const { results } = await db
          .prepare("SELECT id_pakan, nama_pakan, stok_kg FROM pakan ORDER BY id_pakan")
          .all();
        return success(results);
      }

      if (method === "POST" && path === "/pakan") {
        const body = await parseBody(request);
        const errors = {};
        const nama = typeof body.nama_pakan === "string" ? body.nama_pakan.trim() : "";
        if (!nama) {
          errors.nama_pakan = "Nama pakan wajib diisi";
        } else if (nama.length > 100) {
          errors.nama_pakan = "Nama pakan maksimal 100 karakter";
        }

        let stokKg = 0;
        if (body.stok_kg !== undefined && body.stok_kg !== null && body.stok_kg !== "") {
          const parsed = Number(body.stok_kg);
          if (!Number.isFinite(parsed) || parsed < 0) {
            errors.stok_kg = "Stok awal minimal 0";
          } else {
            stokKg = parsed;
          }
        }

        if (Object.keys(errors).length > 0) {
          return error("Validasi gagal", 400, errors);
        }

        const insertRes = await db
          .prepare("INSERT INTO pakan (nama_pakan, stok_kg) VALUES (?, ?)")
          .bind(nama, stokKg)
          .run();

        const created = await db
          .prepare("SELECT id_pakan, nama_pakan, stok_kg FROM pakan WHERE id_pakan = ?")
          .bind(insertRes.meta.last_row_id)
          .first();

        return success(created, "Pakan berhasil ditambahkan", 201);
      }

      const pakanMatch = path.match(/^\/pakan\/(\d+)$/);
      if (pakanMatch) {
        const id = Number(pakanMatch[1]);
        const existing = await db
          .prepare("SELECT id_pakan, nama_pakan, stok_kg FROM pakan WHERE id_pakan = ?")
          .bind(id)
          .first();

        if (!existing) {
          return error("Pakan tidak ditemukan", 404);
        }

        if (method === "GET") {
          return success(existing);
        }

        if (method === "PUT") {
          const body = await parseBody(request);
          let namaPakan = null;
          if ("nama_pakan" in body) {
            namaPakan = String(body.nama_pakan ?? "").trim();
            if (!namaPakan) {
              return error("Validasi gagal", 400, {
                nama_pakan: "Nama pakan tidak boleh kosong",
              });
            }
            if (namaPakan.length > 100) {
              return error("Validasi gagal", 400, {
                nama_pakan: "Nama pakan maksimal 100 karakter",
              });
            }
          }

          let tambahStok = null;
          if ("stok_kg" in body) {
            const parsed = Number(body.stok_kg);
            if (!Number.isFinite(parsed)) {
              return error("Validasi gagal", 400, {
                stok_kg: "Stok harus berupa angka",
              });
            }
            if (parsed <= 0) {
              return error("Validasi gagal", 400, {
                stok_kg: "Penambahan stok harus lebih dari 0",
              });
            }
            tambahStok = parsed;
          }

          if (namaPakan === null && tambahStok === null) {
            return error("Tidak ada data yang diubah", 400);
          }

          await db
            .prepare(
              "UPDATE pakan SET nama_pakan = COALESCE(?, nama_pakan), stok_kg = stok_kg + ? WHERE id_pakan = ?"
            )
            .bind(namaPakan, tambahStok ?? 0, id)
            .run();

          const updated = await db
            .prepare("SELECT id_pakan, nama_pakan, stok_kg FROM pakan WHERE id_pakan = ?")
            .bind(id)
            .first();

          return success(updated, "Data pakan berhasil diperbarui");
        }

        if (method === "DELETE") {
          try {
            await db.prepare("DELETE FROM pakan WHERE id_pakan = ?").bind(id).run();
            return success(null, "Pakan berhasil dihapus");
          } catch (e) {
            const msg = String(e?.message || "");
            if (msg.includes("FOREIGN KEY constraint failed")) {
              return error("pakan sudah dipakai di catatan, tidak bisa dihapus", 422);
            }
            throw e;
          }
        }
      }

      if (method === "GET" && path === "/catatan-harian") {
        const { results } = await db
          .prepare(
            `SELECT pp.id_beri,
                    pp.KANDANG AS kandang,
                    pp.jumlah_pakan_kg,
                    pp.tanggal,
                    pt.jumlah_telur,
                    pt.berat_telur_kg,
                    p.id_pakan,
                    p.nama_pakan
             FROM pemberian_pakan pp
             JOIN panen_telur pt ON pt.id_beri = pp.id_beri
             JOIN pakan p ON p.id_pakan = pp.id_pakan
             ORDER BY pp.id_beri DESC`
          )
          .all();
        return success(results);
      }

      if (method === "POST" && path === "/catatan-harian") {
        const body = await parseBody(request);
        const errors = {};

        const kandang = typeof body.kandang === "string" ? body.kandang.trim() : "";
        if (!kandang) {
          errors.kandang = "Kandang wajib diisi";
        } else if (kandang.length > 50) {
          errors.kandang = "Kandang maksimal 50 karakter";
        }

        const idPakan = Number(body.id_pakan);
        if (!Number.isInteger(idPakan) || idPakan < 1) {
          errors.id_pakan = "Pakan tidak valid";
        }

        const jumlahPakan = Number(body.jumlah_pakan_kg);
        if (
          body.jumlah_pakan_kg === undefined ||
          body.jumlah_pakan_kg === null ||
          body.jumlah_pakan_kg === "" ||
          !Number.isFinite(jumlahPakan) ||
          jumlahPakan < 0.01
        ) {
          errors.jumlah_pakan_kg = "Jumlah pakan minimal 0.01";
        }

        const jumlahTelur = Number(body.jumlah_telur);
        if (
          body.jumlah_telur === undefined ||
          body.jumlah_telur === null ||
          body.jumlah_telur === "" ||
          !Number.isInteger(jumlahTelur) ||
          jumlahTelur < 0
        ) {
          errors.jumlah_telur = "Jumlah telur minimal 0";
        }

        const beratTelur = Number(body.berat_telur_kg);
        if (
          body.berat_telur_kg === undefined ||
          body.berat_telur_kg === null ||
          body.berat_telur_kg === "" ||
          !Number.isFinite(beratTelur) ||
          beratTelur < 0
        ) {
          errors.berat_telur_kg = "Berat telur minimal 0";
        }

        const tanggal = typeof body.tanggal === "string" ? body.tanggal.trim() : "";
        if (!tanggal || !isValidDate(tanggal)) {
          errors.tanggal = "Tanggal tidak valid (YYYY-MM-DD)";
        }

        if (Object.keys(errors).length > 0) {
          return error("Validasi gagal", 400, errors);
        }

        const cekPakan = await db
          .prepare("SELECT id_pakan FROM pakan WHERE id_pakan = ?")
          .bind(idPakan)
          .first();
        if (!cekPakan) {
          return error("Pakan tidak ditemukan", 404);
        }

        try {
          const [beriRes] = await db.batch([
            db
              .prepare(
                "INSERT INTO pemberian_pakan (id_pakan, KANDANG, jumlah_pakan_kg, tanggal) VALUES (?, ?, ?, ?)"
              )
              .bind(idPakan, kandang, jumlahPakan, tanggal),
            db
              .prepare(
                "INSERT INTO panen_telur (id_beri, jumlah_telur, berat_telur_kg, tanggal) VALUES (last_insert_rowid(), ?, ?, ?)"
              )
              .bind(jumlahTelur, beratTelur, tanggal),
          ]);

          const created = await db
            .prepare(
              `SELECT pp.id_beri,
                      pp.KANDANG AS kandang,
                      pp.jumlah_pakan_kg,
                      pp.tanggal,
                      pt.jumlah_telur,
                      pt.berat_telur_kg,
                      p.id_pakan,
                      p.nama_pakan
               FROM pemberian_pakan pp
               JOIN panen_telur pt ON pt.id_beri = pp.id_beri
               JOIN pakan p ON p.id_pakan = pp.id_pakan
               WHERE pp.id_beri = ?`
            )
            .bind(beriRes.meta.last_row_id)
            .first();

          return success(created, "Catatan harian berhasil disimpan", 201);
        } catch (e) {
          const msg = String(e?.message || "");
          if (msg.includes("stok pakan tidak mencukupi")) {
            return error("stok pakan tidak mencukupi", 422);
          }
          if (msg.includes("pakan tidak ditemukan")) {
            return error("pakan tidak ditemukan", 422);
          }
          throw e;
        }
      }

      if (method === "GET" && path === "/riwayat-stok") {
        const idPakanParam = url.searchParams.get("id_pakan");
        if (idPakanParam !== null && idPakanParam !== "") {
          const idPakan = Number(idPakanParam);
          const { results } = await db
            .prepare(
              `SELECT l.id_log,
                      l.id_pakan,
                      p.nama_pakan,
                      l.stok_sebelum,
                      l.stok_sesudah,
                      l.keterangan,
                      l.tanggal
               FROM log_stok_pakan l
               JOIN pakan p ON p.id_pakan = l.id_pakan
               WHERE l.id_pakan = ?
               ORDER BY l.id_log DESC`
            )
            .bind(idPakan)
            .all();
          return success(results);
        }

        const { results } = await db
          .prepare(
            `SELECT l.id_log,
                    l.id_pakan,
                    p.nama_pakan,
                    l.stok_sebelum,
                    l.stok_sesudah,
                    l.keterangan,
                    l.tanggal
             FROM log_stok_pakan l
             JOIN pakan p ON p.id_pakan = l.id_pakan
             ORDER BY l.id_log DESC`
          )
          .all();
        return success(results);
      }

      return error("Endpoint tidak ditemukan", 404);
    } catch (e) {
      console.error(JSON.stringify({ event: "worker_error", message: String(e?.message || e) }));
      return error("Terjadi kesalahan pada server", 500);
    }
  },
};
