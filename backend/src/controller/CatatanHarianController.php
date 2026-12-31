<?php
class CatatanHarianController
{
    private CatatanHarianRepository $repo;

    private PakanRepository $pakanRepo;

    public function __construct()
    {
        $this->repo = new CatatanHarianRepository;
        $this->pakanRepo = new PakanRepository;
    }

    public function index(): void
    {
        Response::success($this->repo->all(Auth::id()));
    }

    private function bacaBody(): array
    {
        $raw = file_get_contents('php://input');
        $body = [];

        if ($raw !== false && trim($raw) !== '') {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $body = $json;
            }
        }

        return $body;
    }

    private function validasi(array $body): ?array
    {
        $validator = Validator::make($body)
            ->required('kandang', 'Kandang')
            ->maxLength('kandang', 'Kandang', 50)
            ->regex(
                'kandang',
                'Kandang',
                '/^[A-Za-z0-9 ._-]+$/u',
                'Kandang hanya boleh huruf, angka, spasi, titik, garis bawah, atau tanda hubung'
            )
            ->required('id_pakan', 'Pakan')
            ->integer('id_pakan', 'Pakan', 1)
            ->required('jumlah_pakan_kg', 'Jumlah pakan')
            ->number('jumlah_pakan_kg', 'Jumlah pakan', 0.01, 10000)
            ->required('jumlah_telur', 'Jumlah telur')
            ->integer('jumlah_telur', 'Jumlah telur', 0, 100000)
            ->required('berat_telur_kg', 'Berat telur')
            ->number('berat_telur_kg', 'Berat telur', 0, 1000)
            ->zeroTogether('jumlah_telur', 'Jumlah telur', 'berat_telur_kg', 'Berat telur')
            ->required('tanggal', 'Tanggal')
            ->date('tanggal', 'Tanggal')
            ->dateNotAfterToday('tanggal', 'Tanggal');

        if ($validator->fails()) {
            Response::error('Validasi gagal', 400, $validator->errors());
            return null;
        }

        return [
            'kandang' => trim((string) $body['kandang']),
            'id_pakan' => (int) $body['id_pakan'],
            'jumlah_pakan_kg' => (float) $body['jumlah_pakan_kg'],
            'jumlah_telur' => (int) $body['jumlah_telur'],
            'berat_telur_kg' => (float) $body['berat_telur_kg'],
            'tanggal' => (string) $body['tanggal'],
        ];
    }

    public function store(): void
    {
        $data = $this->validasi($this->bacaBody());
        if ($data === null) {
            return;
        }

        if ($this->pakanRepo->find(Auth::id(), $data['id_pakan']) === null) {
            Response::error('Pakan tidak ditemukan', 404);
            return;
        }

        try {
            $hasil = $this->repo->create(Auth::id(), $data);
        } catch (StokTidakCukupException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        Response::success($hasil, 'Catatan harian berhasil disimpan', 201);
    }

    public function update(int $id): void
    {
        if ($this->repo->find(Auth::id(), $id) === null) {
            Response::error('Catatan harian tidak ditemukan', 404);
            return;
        }

        $data = $this->validasi($this->bacaBody());
        if ($data === null) {
            return;
        }

        if ($this->pakanRepo->find(Auth::id(), $data['id_pakan']) === null) {
            Response::error('Pakan tidak ditemukan', 404);
            return;
        }

        try {
            $hasil = $this->repo->update(Auth::id(), $id, $data);
        } catch (StokTidakCukupException $e) {
            Response::error($e->getMessage(), 422);
            return;
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'pakan tidak ditemukan') {
                Response::error('Pakan tidak ditemukan', 404);
                return;
            }

            throw $e;
        }

        if ($hasil === null) {
            Response::error('Catatan harian tidak ditemukan', 404);
            return;
        }

        Response::success($hasil, 'Catatan harian berhasil diperbarui');
    }

    public function destroy(int $id): void
    {
        if (!$this->repo->delete(Auth::id(), $id)) {
            Response::error('Catatan harian tidak ditemukan', 404);
            return;
        }

        Response::success(null, 'Catatan harian berhasil dihapus');
    }
}