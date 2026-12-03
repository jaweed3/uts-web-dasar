CREATE TABLE IF NOT EXISTS pakan (
  id_pakan INTEGER PRIMARY KEY AUTOINCREMENT,
  nama_pakan TEXT NOT NULL,
  stok_kg REAL NOT NULL DEFAULT 0 CHECK (stok_kg >= 0)
);

CREATE TABLE IF NOT EXISTS pemberian_pakan (
  id_beri INTEGER PRIMARY KEY AUTOINCREMENT,
  id_pakan INTEGER NOT NULL,
  KANDANG TEXT NOT NULL,
  jumlah_pakan_kg REAL NOT NULL,
  tanggal TEXT NOT NULL,
  FOREIGN KEY (id_pakan) REFERENCES pakan(id_pakan) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS panen_telur (
  id_panen INTEGER PRIMARY KEY AUTOINCREMENT,
  id_beri INTEGER NOT NULL,
  jumlah_telur INTEGER NOT NULL,
  berat_telur_kg REAL NOT NULL,
  tanggal TEXT NOT NULL,
  FOREIGN KEY (id_beri) REFERENCES pemberian_pakan(id_beri) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS log_stok_pakan (
  id_log INTEGER PRIMARY KEY AUTOINCREMENT,
  id_pakan INTEGER NOT NULL,
  stok_sebelum REAL NOT NULL,
  stok_sesudah REAL NOT NULL,
  keterangan TEXT,
  tanggal TEXT NOT NULL DEFAULT (datetime('now', '+7 hours')),
  FOREIGN KEY (id_pakan) REFERENCES pakan(id_pakan) ON DELETE RESTRICT
);

DROP TRIGGER IF EXISTS trg_cek_pakan;
CREATE TRIGGER trg_cek_pakan
BEFORE INSERT ON pemberian_pakan
FOR EACH ROW
BEGIN
  SELECT CASE
    WHEN (SELECT stok_kg FROM pakan WHERE id_pakan = NEW.id_pakan) IS NULL THEN
      RAISE(ABORT, 'pakan tidak ditemukan')
    WHEN NEW.jumlah_pakan_kg > (SELECT stok_kg FROM pakan WHERE id_pakan = NEW.id_pakan) THEN
      RAISE(ABORT, 'stok pakan tidak mencukupi')
  END;
END;

DROP TRIGGER IF EXISTS trg_mutasi_pakan;
CREATE TRIGGER trg_mutasi_pakan
AFTER INSERT ON pemberian_pakan
FOR EACH ROW
BEGIN
  INSERT INTO log_stok_pakan (id_pakan, stok_sebelum, stok_sesudah, keterangan)
  SELECT
    NEW.id_pakan,
    stok_kg,
    stok_kg - NEW.jumlah_pakan_kg,
    'Pemberian #' || NEW.id_beri || ' - Kandang ' || NEW.KANDANG
  FROM pakan
  WHERE id_pakan = NEW.id_pakan;

  UPDATE pakan
  SET stok_kg = stok_kg - NEW.jumlah_pakan_kg
  WHERE id_pakan = NEW.id_pakan;
END;

INSERT INTO pakan (id_pakan, nama_pakan, stok_kg)
SELECT 1, 'Konsentrat', 100
WHERE NOT EXISTS (SELECT 1 FROM pakan WHERE id_pakan = 1);

INSERT INTO pakan (id_pakan, nama_pakan, stok_kg)
SELECT 2, 'Bekatul', 40
WHERE NOT EXISTS (SELECT 1 FROM pakan WHERE id_pakan = 2);

INSERT INTO pakan (id_pakan, nama_pakan, stok_kg)
SELECT 3, 'Jagung Giling', 75
WHERE NOT EXISTS (SELECT 1 FROM pakan WHERE id_pakan = 3);
