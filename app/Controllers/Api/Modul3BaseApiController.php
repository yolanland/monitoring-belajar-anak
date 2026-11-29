<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Filters\ApiAuthFilter;
use App\Models\AspekPerkembanganModel;
use App\Models\IndikatorPerkembanganModel;
use App\Models\KegiatanModel;
use App\Models\PenilaianUmumModel;
use App\Models\PeriodePenilaianModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Modul3BaseApiController
 *
 * Kelas dasar bersama untuk seluruh controller REST API Modul 3
 * agar parsing input, respons JSON, resolusi foto, dan autentikasi aktor tidak terduplikasi.
 */
abstract class Modul3BaseApiController extends BaseController
{
    protected BaseConnection $db;
    protected AspekPerkembanganModel $aspekModel;
    protected IndikatorPerkembanganModel $indikatorModel;
    protected PeriodePenilaianModel $periodeModel;
    protected PenilaianUmumModel $penilaianModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->db             = \Config\Database::connect();
        $this->aspekModel     = new AspekPerkembanganModel();
        $this->indikatorModel = new IndikatorPerkembanganModel();
        $this->periodeModel   = new PeriodePenilaianModel();
        $this->penilaianModel = new PenilaianUmumModel();
    }

    /**
     * Ambil payload input dari JSON body, $_POST, maupun raw input (PUT/PATCH).
     *
     * @return array<string, mixed>
     */
    protected function getJsonOrPostInput(): array
    {
        try {
            $json = $this->request->getJSON(true);
            if (is_array($json) && ! empty($json)) {
                return $json;
            }
        } catch (\Throwable $e) {
            // Abaikan error parse JSON jika request berupa form-data
        }

        try {
            $rawBody = (string) $this->request->getBody();
            if ($rawBody !== '') {
                $decoded = json_decode($rawBody, true);
                if (is_array($decoded) && ! empty($decoded)) {
                    return $decoded;
                }
            }
        } catch (\Throwable $e) {
        }

        $post = $this->request->getPost();
        if (is_array($post) && ! empty($post)) {
            return $post;
        }

        if (method_exists($this->request, 'getRawInput')) {
            $raw = $this->request->getRawInput();

            return is_array($raw) ? $raw : [];
        }

        return [];
    }

    /**
     * Kembalikan respons sukses JSON terstruktur yang konsisten dengan kontrak API SPA.
     *
     * @param array<string, mixed> $data
     */
    protected function jsonSuccess(array $data = [], string $message = 'OK', int $statusCode = 200): ResponseInterface
    {
        $payload = array_merge($data, [
            'status'  => 'success',
            'message' => $message,
            'data'    => $data,
        ]);

        return $this->response->setStatusCode($statusCode)->setJSON($payload);
    }

    /**
     * Kembalikan respons error JSON terstruktur.
     *
     * @param array<string, mixed> $extra
     */
    protected function jsonError(string $message, int $statusCode = 400, array $extra = []): ResponseInterface
    {
        $payload = array_merge($extra, [
            'status'  => 'error',
            'message' => $message,
        ]);

        return $this->response->setStatusCode($statusCode)->setJSON($payload);
    }

    protected function resolveAnakFotoUrl(?string $foto): string
    {
        $nama = trim((string) $foto);
        if ($nama === '' || $nama === 'default-avatar.jpg') {
            return base_url('assets/img/default-avatar.jpg');
        }

        return base_url('assets/img/anak/' . $nama);
    }

    protected function parseBoolFlag(mixed $val): bool
    {
        if (is_bool($val)) {
            return $val;
        }
        if (is_int($val)) {
            return $val === 1;
        }
        if (is_string($val)) {
            return in_array(strtolower(trim($val)), ['1', 'true', 'yes', 'on'], true);
        }

        return false;
    }

    protected function getActorIdFromToken(string $primaryKey, string $sessionFallbackKey): int
    {
        $curr = ApiAuthFilter::$currentUser ?? [];

        return (int) (
            $curr[$primaryKey]
            ?? $curr['id']
            ?? session($sessionFallbackKey)
            ?? session('user_id')
            ?? 0
        );
    }

    protected function kegiatanModel(): KegiatanModel
    {
        return new KegiatanModel();
    }
}

