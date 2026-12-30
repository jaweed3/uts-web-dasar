<?php

class CuacaController
{
    private const LATITUDE = -7.8654;
    private const LONGITUDE = 111.4645;
    private const CACHE_TTL = 600;

    public function index(): void
    {
        $cache = $this->bacaCache();

        if ($cache !== null) {
            Response::success($cache);
            return;
        }

        $url = 'https://api.open-meteo.com/v1/forecast?' . http_build_query([
            'latitude' => self::LATITUDE,
            'longitude' => self::LONGITUDE,
            'current' => 'temperature_2m,relative_humidity_2m,precipitation,weather_code,wind_speed_10m',
            'timezone' => 'Asia/Jakarta',
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_USERAGENT => 'SiKandang/1.0',
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $status !== 200) {
            error_log('[CUACA] gagal ambil data: ' . ($error ?: "HTTP $status"));
            Response::error('Gagal mengambil data cuaca dari Open-Meteo', 502);
            return;
        }

        $json = json_decode($raw, true);
        $sekarang = $json['current'] ?? null;

        if (!is_array($sekarang)) {
            Response::error('Format respons cuaca tidak dikenali', 502);
            return;
        }

        $kode = (int) ($sekarang['weather_code'] ?? 0);
        $data = [
            'lokasi' => 'Ponorogo',
            'suhu_c' => (float) ($sekarang['temperature_2m'] ?? 0),
            'kelembapan' => (int) ($sekarang['relative_humidity_2m'] ?? 0),
            'curah_hujan_mm' => (float) ($sekarang['precipitation'] ?? 0),
            'kecepatan_angin_kmj' => (float) ($sekarang['wind_speed_10m'] ?? 0),
            'kondisi' => self::kondisi($kode),
            'kode_cuaca' => $kode,
            'waktu' => (string) ($sekarang['time'] ?? ''),
            'sumber' => 'Open-Meteo (open-meteo.com)',
        ];

        $this->tulisCache($data);

        Response::success($data);
    }

    private static function kondisi(int $kode): string
    {
        if ($kode === 0) {
            return 'Cerah';
        }
        if (in_array($kode, [1, 2], true)) {
            return 'Cerah berawan';
        }
        if ($kode === 3) {
            return 'Berawan';
        }
        if (in_array($kode, [45, 48], true)) {
            return 'Berkabut';
        }
        if (in_array($kode, [51, 53, 55, 56, 57], true)) {
            return 'Gerimis';
        }
        if (in_array($kode, [61, 63, 65, 66, 67, 80, 81, 82], true)) {
            return 'Hujan';
        }
        if (in_array($kode, [71, 73, 75, 77, 85, 86], true)) {
            return 'Salju';
        }
        if (in_array($kode, [95, 96, 99], true)) {
            return 'Badai petir';
        }

        return 'Tidak diketahui';
    }

    private function bacaCache(): ?array
    {
        $file = $this->fileCache();
        if (!is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        $data = $raw !== false ? json_decode($raw, true) : null;

        if (!is_array($data) || (time() - (int) ($data['cache_at'] ?? 0)) > self::CACHE_TTL) {
            return null;
        }

        unset($data['cache_at']);

        return $data;
    }

    private function tulisCache(array $data): void
    {
        $data['cache_at'] = time();
        @file_put_contents($this->fileCache(), json_encode($data));
    }

    private function fileCache(): string
    {
        return sys_get_temp_dir() . '/sikandang-cuaca.json';
    }
}