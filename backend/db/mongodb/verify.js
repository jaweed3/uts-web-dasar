/**
 * Verifikasi struktur database SiKandang lewat mongo-go (read-only).
 *
 *   mongo-go "mongodb://127.0.0.1:27017/sikandang" --quiet \
 *     -f backend/db/mongodb/verify.js
 *
 * Yang dicek: koleksi + validator, indeks, isi dokumen (seed pakan, panen
 * ter-embed, hash user, counter), dan pipeline $lookup nama pakan.
 * Exit code 1 kalau ada yang tidak sesuai.
 */

const gagal = [];

function cek(nama, ok, detail) {
  print((ok ? 'OK   ' : 'GAGAL') + ' ' + nama + (detail ? ' (' + detail + ')' : ''));
  if (!ok) {
    gagal.push(nama);
  }
}

// --- koleksi + validator ---

const infos = db.getCollectionInfos();
const koleksi = {};
for (let i = 0; i < infos.length; i++) {
  koleksi[infos[i].name] = !!(infos[i].options && infos[i].options.validator);
}

const wajibValidator = ['pakan', 'catatan_harian', 'log_stok_pakan', 'users'];
for (let i = 0; i < wajibValidator.length; i++) {
  const nama = wajibValidator[i];
  cek('koleksi ' + nama + ' ada + validator', koleksi[nama] === true);
}
cek('koleksi counters ada', 'counters' in koleksi);

// --- indeks ---

function indeks(nama, key, unik) {
  const daftar = db[nama].getIndexes();
  for (let i = 0; i < daftar.length; i++) {
    if (JSON.stringify(daftar[i].key) === JSON.stringify(key)) {
      return unik ? daftar[i].unique === true : true;
    }
  }
  return false;
}

cek('indeks unik pakan.nama_pakan', indeks('pakan', { nama_pakan: 1 }, true));
cek('indeks unik users.username', indeks('users', { username: 1 }, true));
cek('indeks catatan_harian.id_pakan', indeks('catatan_harian', { id_pakan: 1 }, false));
cek('indeks catatan_harian.tanggal', indeks('catatan_harian', { tanggal: -1 }, false));
cek('indeks log_stok_pakan(id_pakan, _id)', indeks('log_stok_pakan', { id_pakan: 1, _id: -1 }, false));

// --- isi dokumen ---

cek('seed pakan minimal 3 jenis', db.pakan.countDocuments({}) >= 3);
cek('tidak ada stok negatif', db.pakan.countDocuments({ stok_kg: { $lt: 0 } }) === 0);

const panenHilang = db.catatan_harian.countDocuments({
  $or: [{ panen: { $exists: false } }, { 'panen.jumlah_telur': { $exists: false } }],
});
cek('catatan_harian selalu punya panen ter-embed', panenHilang === 0);

const admin = db.users.findOne({ role: 'admin' }, { password_hash: 1 });
cek('user admin ada dengan hash bcrypt', !!admin && /^\$2[aby]\$/.test(admin.password_hash));
cek('users tidak simpan password polos', db.users.countDocuments({ password: { $exists: true } }) === 0);

const logTanpaNominal = db.log_stok_pakan.countDocuments({
  $or: [{ stok_sebelum: { $exists: false } }, { stok_sesudah: { $exists: false } }],
});
cek('log_stok_pakan selalu punya nominal', logTanpaNominal === 0);

const counterRusak = db.counters.countDocuments({ seq: { $not: { $type: 'number' } } });
cek('counters.seq semuanya angka', counterRusak === 0, db.counters.countDocuments({}) + ' counter');

// --- pipeline $lookup nama pakan (sama dengan PakanLookup::stages) ---

const baris = db.catatan_harian.aggregate([
  { $sort: { _id: -1 } },
  { $lookup: { from: 'pakan', localField: 'id_pakan', foreignField: '_id', as: 'pakan' } },
  { $addFields: { nama_pakan: { $ifNull: [{ $arrayElemAt: ['$pakan.nama_pakan', 0] }, ''] } } },
  { $project: { nama_pakan: 1 } },
]).toArray();

let lookupOk = true;
for (let i = 0; i < baris.length; i++) {
  if (typeof baris[i].nama_pakan !== 'string' || baris[i].nama_pakan === '') {
    lookupOk = false;
  }
}
cek('$lookup menempelkan nama_pakan', lookupOk, baris.length + ' catatan');

// --- hasil ---

if (gagal.length > 0) {
  throw new Error(gagal.length + ' pemeriksaan gagal: ' + gagal.join(', '));
}

print('Semua pemeriksaan database lolos.');
