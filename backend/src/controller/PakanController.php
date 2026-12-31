<?php

class PakanController
{
    private PakanRepository $repo;

    public function __construct()
    {
        $this->repo = new PakanRepository();
    }

    public function index(): void
    {
        Response::success($this->repo->all(Auth::id()));
    }

    public function store(): void
    {
        $raw  = file_get_contents('php://input');
        $body = json_decode((string) $raw, true);

        if (!is_array($body)) {
            $body = [];
        }

        $validator = Validator::make($body)
            ->required('nama_pakan', 'Nama pakan')
            ->maxLength('nama_pakan', 'Nama pakan', 100)
            ->regex(
                'nama_pakan',
                'Nama pakan',
                '/^[A-Za-z0-9 ._()-]+$/u',
                'Nama pakan hanya boleh huruf, angka, spasi, titik, garis bawah, tanda hubung, atau kurung'
            )
            ->required('stok_kg', 'Stok awal')
            ->number('stok_kg', 'Stok awal', 0, 100000);

        if ($validator->fails()) {
            Response::error('Validasi gagal', 400, $validator->errors());
            return;
        }

        try {
            $pakan = $this->repo->create(
                Auth::id(),
                trim((string) $body['nama_pakan']),
                (float) $body['stok_kg']
            );
        } catch (MongoDB\Driver\Exception\BulkWriteException $e) {
            // 11000 = duplicate key dari indeks unik nama_pakan.
            if ($e->getCode() === 11000) {
                Response::error('Nama pakan sudah ada', 422, ['nama_pakan' => 'Nama pakan sudah ada']);
                return;
            }

            throw $e;
        }

        Response::success($pakan, 'Pakan berhasil ditambahkan', 201);
    }

    public function show(int $id): void
    {
        $pakan = $this->repo->find(Auth::id(), $id);

        if ($pakan === null) {
            Response::error('Pakan tidak ditemukan', 404);
        }

        Response::success($pakan);
    }

    public function update(int $id): void
    {
        if ($this->repo->find(Auth::id(), $id) === null) {
            Response::error('Pakan tidak ditemukan', 404);
            return;
        }

        $raw  = file_get_contents('php://input');
        $body = json_decode((string) $raw, true);

        if (!is_array($body)) {
            $body = [];
        }

        $namaPakan = null;

        if (array_key_exists('nama_pakan', $body)) {
            $namaPakan = trim((string) $body['nama_pakan']);

            if ($namaPakan === '') {
                Response::error('Validasi gagal', 400, ['nama_pakan' => 'Nama pakan tidak boleh kosong']);
                return;
            }

            if (mb_strlen($namaPakan) > 100) {
                Response::error('Validasi gagal', 400, ['nama_pakan' => 'Nama pakan maksimal 100 karakter']);
                return;
            }

            if (preg_match('/^[A-Za-z0-9 ._()-]+$/u', $namaPakan) !== 1) {
                Response::error('Validasi gagal', 400, [
                    'nama_pakan' => 'Nama pakan hanya boleh huruf, angka, spasi, titik, garis bawah, tanda hubung, atau kurung',
                ]);
                return;
            }
        }

        $tambahStok = null;

        if (array_key_exists('stok_kg', $body)) {
            if (!is_numeric($body['stok_kg'])) {
                Response::error('Validasi gagal', 400, ['stok_kg' => 'Stok harus berupa angka']);
                return;
            }

            $tambahStok = (float) $body['stok_kg'];

            if (!is_finite($tambahStok)) {
                Response::error('Validasi gagal', 400, ['stok_kg' => 'Stok harus berupa angka yang wajar']);
                return;
            }

            if ($tambahStok <= 0) {
                Response::error('Validasi gagal', 400, ['stok_kg' => 'Penambahan stok harus lebih dari 0']);
                return;
            }

            if ($tambahStok > 100000) {
                Response::error('Validasi gagal', 400, ['stok_kg' => 'Penambahan stok maksimal 100000']);
                return;
            }
        }

        if ($namaPakan === null && $tambahStok === null) {
            Response::error('Tidak ada data yang diubah', 400);
            return;
        }

        try {
            $this->repo->update(Auth::id(), $id, $namaPakan, $tambahStok);
        } catch (MongoDB\Driver\Exception\BulkWriteException $e) {
            if ($e->getCode() === 11000) {
                Response::error('Nama pakan sudah ada', 422, ['nama_pakan' => 'Nama pakan sudah ada']);
                return;
            }

            throw $e;
        }

        Response::success($this->repo->find(Auth::id(), $id), 'Data pakan berhasil diperbarui');
    }


    public function destroy(int $id): void
    {
        if ($this->repo->find(Auth::id(), $id) === null) {
            Response::error('Pakan tidak ditemukan', 404);
            return;
        }

        // Pengganti foreign key constraint: cek manual sebelum hapus.
        if ($this->repo->dipakaiDiCatatan(Auth::id(), $id)) {
            Response::error('pakan sudah dipakai di catatan, tidak bisa dihapus', 422);
            return;
        }

        $this->repo->delete(Auth::id(), $id);

        Response::success(null, 'Pakan berhasil dihapus');
    }
}