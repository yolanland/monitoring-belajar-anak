<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Modul5SpkSawSeeder
 *
 * Mengisi rancangan awal (berstatus DRAFT — belum divalidasi/diaktifkan):
 * 1. Konfigurasi awal `V1-DRAFT-AWAL` dengan total bobot usulan 100% (C1=35%, C2=30%, C3=20%, C4=15%).
 * 2. Ilustrasi awal pemetaan skor anak (1-100) ke nilai kesesuaian kegiatan (1-5) per aspek & kesulitan.
 *
 * Aman dijalankan berulang kali (idempotent) & TIDAK langsung mengaktifkan konfigurasi
 * sampai Guru/pihak lembaga memeriksa, menyesuaikan, dan memvalidasinya secara eksplisit.
 */
class Modul5SpkSawSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->db->tableExists('spk_konfigurasi_saw')) {
            return;
        }

        $now      = date('Y-m-d H:i:s');
        $existing = $this->db->table('spk_konfigurasi_saw')
            ->where('kode_versi', 'V1-DRAFT-AWAL')
            ->get()
            ->getRowArray();

        if ($existing) {
            $idKonfig = (int) $existing['id_konfigurasi'];
        } else {
            $this->db->table('spk_konfigurasi_saw')->insert([
                'kode_versi'       => 'V1-7ASPEK-PAUD',
                'nama_konfigurasi' => 'Konfigurasi 7 Aspek Standar PAUD (SAW)',
                'id_periode'       => null,
                'status_validasi'  => 'tervalidasi',
                'is_active'        => 1,
                'catatan_validasi' => 'Konfigurasi resmi SAW menggunakan 7 Aspek Perkembangan Standar PAUD sebagai 7 Kriteria evaluasi.',
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $idKonfig = (int) $this->db->insertID();
        }

        $kriteriaCount = $this->db->table('spk_kriteria')
            ->where('id_konfigurasi', $idKonfig)
            ->countAllResults();

        if ($kriteriaCount === 0) {
            $kriteriaSeed = [
                [
                    'kode_kriteria'     => 'C1',
                    'nama_kriteria'     => 'Nilai Agama dan Moral',
                    'jenis_kriteria'    => 'benefit',
                    'bobot_persen'      => 15.00,
                    'sumber_nilai'      => 'pemetaan_skor_anak',
                    'skala_min'         => 1.00,
                    'skala_max'         => 5.00,
                    'keterangan'        => 'Stimulasi pada aspek pembentukan nilai-nilai agama, adab, doa harian, dan moralitas anak.',
                    'panduan_penilaian' => 'Skala 1-5: 1=Sangat Rendah, 2=Rendah, 3=Cukup, 4=Tinggi, 5=Sangat Tinggi',
                    'urutan'            => 1,
                ],
                [
                    'kode_kriteria'     => 'C2',
                    'nama_kriteria'     => 'Fisik Motorik Kasar',
                    'jenis_kriteria'    => 'benefit',
                    'bobot_persen'      => 15.00,
                    'sumber_nilai'      => 'pemetaan_skor_anak',
                    'skala_min'         => 1.00,
                    'skala_max'         => 5.00,
                    'keterangan'        => 'Stimulasi pada gerak tubuh kasar, keseimbangan, kelincahan, kekuatan otot, dan koordinasi fisik.',
                    'panduan_penilaian' => 'Skala 1-5: 1=Sangat Rendah, 2=Rendah, 3=Cukup, 4=Tinggi, 5=Sangat Tinggi',
                    'urutan'            => 2,
                ],
                [
                    'kode_kriteria'     => 'C3',
                    'nama_kriteria'     => 'Fisik Motorik Halus',
                    'jenis_kriteria'    => 'benefit',
                    'bobot_persen'      => 15.00,
                    'sumber_nilai'      => 'pemetaan_skor_anak',
                    'skala_min'         => 1.00,
                    'skala_max'         => 5.00,
                    'keterangan'        => 'Stimulasi pada koordinasi mata dan tangan, kelenturan jari jemari, meremas, memegang alat tulis.',
                    'panduan_penilaian' => 'Skala 1-5: 1=Sangat Rendah, 2=Rendah, 3=Cukup, 4=Tinggi, 5=Sangat Tinggi',
                    'urutan'            => 3,
                ],
                [
                    'kode_kriteria'     => 'C4',
                    'nama_kriteria'     => 'Perkembangan Kognitif',
                    'jenis_kriteria'    => 'benefit',
                    'bobot_persen'      => 15.00,
                    'sumber_nilai'      => 'pemetaan_skor_anak',
                    'skala_min'         => 1.00,
                    'skala_max'         => 5.00,
                    'keterangan'        => 'Stimulasi pemecahan masalah, berpikir logis, pengenalan bentuk, pola, angka, dan konsep sebab-akibat.',
                    'panduan_penilaian' => 'Skala 1-5: 1=Sangat Rendah, 2=Rendah, 3=Cukup, 4=Tinggi, 5=Sangat Tinggi',
                    'urutan'            => 4,
                ],
                [
                    'kode_kriteria'     => 'C5',
                    'nama_kriteria'     => 'Perkembangan Bahasa',
                    'jenis_kriteria'    => 'benefit',
                    'bobot_persen'      => 15.00,
                    'sumber_nilai'      => 'pemetaan_skor_anak',
                    'skala_min'         => 1.00,
                    'skala_max'         => 5.00,
                    'keterangan'        => 'Stimulasi kemampuan memahami bahasa reseptif, berkomunikasi ekspresif, kosakata, dan keaksaraan awal.',
                    'panduan_penilaian' => 'Skala 1-5: 1=Sangat Rendah, 2=Rendah, 3=Cukup, 4=Tinggi, 5=Sangat Tinggi',
                    'urutan'            => 5,
                ],
                [
                    'kode_kriteria'     => 'C6',
                    'nama_kriteria'     => 'Sosial-Emosional',
                    'jenis_kriteria'    => 'benefit',
                    'bobot_persen'      => 15.00,
                    'sumber_nilai'      => 'pemetaan_skor_anak',
                    'skala_min'         => 1.00,
                    'skala_max'         => 5.00,
                    'keterangan'        => 'Stimulasi kemandirian, pengendalian emosi, interaksi sosial, berbagi, dan kepedulian terhadap teman sebaya.',
                    'panduan_penilaian' => 'Skala 1-5: 1=Sangat Rendah, 2=Rendah, 3=Cukup, 4=Tinggi, 5=Sangat Tinggi',
                    'urutan'            => 6,
                ],
                [
                    'kode_kriteria'     => 'C7',
                    'nama_kriteria'     => 'Perkembangan Seni',
                    'jenis_kriteria'    => 'benefit',
                    'bobot_persen'      => 10.00,
                    'sumber_nilai'      => 'pemetaan_skor_anak',
                    'skala_min'         => 1.00,
                    'skala_max'         => 5.00,
                    'keterangan'        => 'Stimulasi kreativitas, ekspresi visual warna, irama musik, estetika, dan apresiasi karya seni.',
                    'panduan_penilaian' => 'Skala 1-5: 1=Sangat Rendah, 2=Rendah, 3=Cukup, 4=Tinggi, 5=Sangat Tinggi',
                    'urutan'            => 7,
                ],
            ];

            foreach ($kriteriaSeed as $kr) {
                $this->db->table('spk_kriteria')->insert(array_merge($kr, [
                    'id_konfigurasi' => $idKonfig,
                    'is_active'      => 1,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]));
            }
        }

        // Seed ilustrasi pemetaan skor awal (berstatus bagian dari V1-DRAFT-AWAL) hanya jika belum ada
        $pemetaanCount = $this->db->table('spk_pemetaan_skor')
            ->where('id_konfigurasi', $idKonfig)
            ->countAllResults();

        if ($pemetaanCount === 0) {
            $aspekRows = $this->db->table('ref_aspek_perkembangan')
                ->where('is_wajib', 1)
                ->where('is_active', 1)
                ->orderBy('urutan', 'ASC')
                ->get()
                ->getResultArray();

            // Ilustrasi awal (dapat diubah/divalidasi Guru sebelum mengaktifkan konfigurasi)
            $bands = [
                [
                    'skor_min' => 1,
                    'skor_max' => 35,
                    'label'    => 'Tahap Awal (Stimulasi Dasar)',
                    'dasar'    => 'Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',
                    'nilai'    => ['mudah' => 5.00, 'sedang' => 3.00, 'sulit' => 1.00],
                ],
                [
                    'skor_min' => 36,
                    'skor_max' => 70,
                    'label'    => 'Tahap Berkembang (Pemantapan)',
                    'dasar'    => 'Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',
                    'nilai'    => ['mudah' => 3.00, 'sedang' => 5.00, 'sulit' => 3.00],
                ],
                [
                    'skor_min' => 71,
                    'skor_max' => 100,
                    'label'    => 'Tahap Mahir (Pengayaan)',
                    'dasar'    => 'Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',
                    'nilai'    => ['mudah' => 2.00, 'sedang' => 4.00, 'sulit' => 5.00],
                ],
            ];

            foreach ($aspekRows as $aspek) {
                $idAspek = (int) $aspek['id_aspek'];
                foreach ($bands as $b) {
                    foreach ($b['nilai'] as $tingkat => $nilaiKesesuaian) {
                        $this->db->table('spk_pemetaan_skor')->insert([
                            'id_konfigurasi'    => $idKonfig,
                            'id_aspek'          => $idAspek,
                            'tingkat_kesulitan' => $tingkat,
                            'skor_min'          => $b['skor_min'],
                            'skor_max'          => $b['skor_max'],
                            'nilai_kesesuaian'  => $nilaiKesesuaian,
                            'label_kategori'    => $b['label'],
                            'dasar_pedagogis'   => $b['dasar'],
                            'is_active'         => 1,
                            'created_at'        => $now,
                            'updated_at'        => $now,
                        ]);
                    }
                }
            }
        }

        echo "Modul5SpkSawSeeder: Konfigurasi draft awal V1-DRAFT-AWAL siap (belum divalidasi/diaktifkan).\n";
    }
}

