<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Modul3PenilaianSeeder
 *
 * Mengisi data rancangan awal Modul 3 secara idempotent:
 * - 7 Aspek Perkembangan Wajib (kognitif, motorik_halus, motorik_kasar, bahasa, sosial_emosional, seni, keagamaan_moral)
 *   dengan status_validasi = 'tervalidasi' agar Guru dapat langsung mengelola rubrik dan melakukan penilaian.
 * - Contoh indikator awal per aspek (status_persetujuan = 'disetujui', status_validasi = 'tervalidasi').
 * - 1 Periode awal jika tabel periode_penilaian masih kosong.
 *
 * Aman dijalankan berulang kali (tidak menduplikasi atau menimpa data yang sudah ada).
 */
class Modul3PenilaianSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $aspekSeed = $this->getAspekSeedData();
        $aspekIds  = [];

        foreach ($aspekSeed as $row) {
            $existing = $this->db->table('ref_aspek_perkembangan')
                ->where('kode_aspek', $row['kode_aspek'])
                ->get()
                ->getRowArray();

            if ($existing) {
                $aspekIds[$row['kode_aspek']] = (int) $existing['id_aspek'];
                continue;
            }

            $this->db->table('ref_aspek_perkembangan')->insert([
                'kode_aspek'        => $row['kode_aspek'],
                'nama_aspek'        => $row['nama_aspek'],
                'deskripsi'         => $row['deskripsi'],
                'pedoman_penilaian' => $row['pedoman_penilaian'],
                'rubrik_json'       => json_encode($row['rubrik'], JSON_UNESCAPED_UNICODE),
                'status_validasi'   => 'tervalidasi',
                'urutan'            => $row['urutan'],
                'is_wajib'          => 1,
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            $aspekIds[$row['kode_aspek']] = (int) $this->db->insertID();
        }

        // Seed indikator awal per aspek hanya jika aspek tersebut belum memiliki indikator master disetujui.
        foreach ($aspekSeed as $row) {
            $idAspek = $aspekIds[$row['kode_aspek']] ?? 0;
            if ($idAspek <= 0) {
                continue;
            }

            $existingCount = $this->db->table('indikator_perkembangan')
                ->where('id_aspek', $idAspek)
                ->where('status_persetujuan', 'disetujui')
                ->countAllResults();

            if ($existingCount > 0) {
                continue;
            }

            $urutan = 1;
            foreach ($row['indikator'] as $ind) {
                $this->db->table('indikator_perkembangan')->insert([
                    'id_aspek'           => $idAspek,
                    'nama_indikator'     => $ind['nama'],
                    'contoh_kegiatan'    => $ind['kegiatan'],
                    'kriteria_rubrik'    => $ind['kriteria'],
                    'urutan'             => $urutan++,
                    'status_persetujuan' => 'disetujui',
                    'status_validasi'    => 'tervalidasi',
                    'is_active'          => 1,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
            }
        }

        // Seed periode awal hanya jika tabel periode_penilaian masih kosong.
        $periodeCount = $this->db->table('periode_penilaian')->countAllResults();
        if ($periodeCount === 0) {
            $tahunSetting = $this->db->table('settings')
                ->where('key', 'tahun_ajaran')
                ->get()
                ->getRowArray();

            $tahunAjaran = ! empty($tahunSetting['value']) ? (string) $tahunSetting['value'] : '2026/2027';

            $this->db->table('periode_penilaian')->insert([
                'nama_periode'    => 'Semester Ganjil ' . $tahunAjaran,
                'tahun_ajaran'    => $tahunAjaran,
                'semester'        => 'Ganjil',
                'jenis_periode'   => 'Semester',
                'tanggal_mulai'   => '2026-07-01',
                'tanggal_selesai' => '2026-12-31',
                'keterangan'      => 'Periode awal rancangan sistem. Admin dapat menambah atau menyesuaikan periode bulanan/mingguan/semester sesuai kalender lembaga.',
                'is_active'       => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }

        echo "Modul3PenilaianSeeder: 7 aspek wajib, indikator rancangan awal, dan periode awal siap (idempotent).\n";
    }

    /**
     * Definisi rancangan awal 7 aspek, panduan rubrik deskriptif (tanpa ambang nilai baku sepihak),
     * dan contoh indikator awal per aspek.
     *
     * @return list<array<string, mixed>>
     */
    private function getAspekSeedData(): array
    {
        $catatanStandar = 'Pedoman rancangan awal tanpa standar rentang nilai baku. Nilai 1-100 ditetapkan oleh Guru berdasarkan pengamatan langsung dan rubrik yang divalidasi lembaga.';

        return [
            [
                'urutan'            => 1,
                'kode_aspek'        => 'kognitif',
                'nama_aspek'        => 'Kognitif',
                'deskripsi'         => 'Menilai kemampuan berpikir, mengenali, memahami, mengingat, mengelompokkan, dan memecahkan masalah sederhana.',
                'pedoman_penilaian' => 'Amati ketepatan anak memahami konsep angka, bentuk, warna, ukuran, pola sederhana, serta kemandirian memecahkan masalah.',
                'rubrik'            => [
                    'catatan_standar'   => $catatanStandar,
                    'dimensi_observasi' => [
                        ['kriteria' => 'Pemahaman Konsep', 'panduan' => 'Ketepatan mengenali angka, bentuk, warna, ukuran, dan pola sederhana.'],
                        ['kriteria' => 'Pengelompokan & Logika', 'panduan' => 'Kemampuan mengelompokkan, mengurutkan, mencocokkan, serta memahami sebab akibat sederhana.'],
                        ['kriteria' => 'Kemandirian Berpikir', 'panduan' => 'Tingkat kemandirian anak menyelesaikan tantangan (mandiri, perlu pancingan, atau pendampingan penuh).'],
                    ],
                ],
                'indikator' => [
                    ['nama' => 'Mengenali angka dan bentuk.', 'kegiatan' => 'Mencocokkan angka dengan jumlah gambar.', 'kriteria' => 'Amati konsistensi anak menunjuk dan menyebutkan angka serta bentuk dasar.'],
                    ['nama' => 'Mengelompokkan benda berdasarkan warna, bentuk, atau ukuran.', 'kegiatan' => 'Mengelompokkan gambar hewan; mengurutkan benda berdasarkan ukuran.', 'kriteria' => 'Amati ketepatan anak memilah dan mengklasifikasikan objek.'],
                    ['nama' => 'Mencocokkan gambar dengan jumlah.', 'kegiatan' => 'Mencocokkan angka dengan jumlah gambar.', 'kriteria' => 'Amati kemampuan membilang dan memasangkan jumlah benda secara tepat.'],
                    ['nama' => 'Mengenali pola sederhana.', 'kegiatan' => 'Menyusun puzzle sederhana.', 'kriteria' => 'Amati kemampuan meneruskan urutan pola atau menyusun bagian menjadi utuh.'],
                    ['nama' => 'Memahami hubungan sebab dan akibat sederhana.', 'kegiatan' => 'Diskusi dan tanya jawab kegiatan eksplorasi sederhana.', 'kriteria' => 'Amati pemahaman anak tentang akibat logis dari suatu tindakan sederhana.'],
                ],
            ],
            [
                'urutan'            => 2,
                'kode_aspek'        => 'motorik_halus',
                'nama_aspek'        => 'Motorik Halus',
                'deskripsi'         => 'Menilai kemampuan koordinasi otot kecil, terutama tangan dan jari, serta koordinasi mata dan tangan.',
                'pedoman_penilaian' => 'Amati kontrol jari-jemari, koordinasi mata-tangan, keluwesan menggunakan alat aman, dan kerapian saat beraktivitas.',
                'rubrik'            => [
                    'catatan_standar'   => $catatanStandar,
                    'dimensi_observasi' => [
                        ['kriteria' => 'Kontrol Otot Jari', 'panduan' => 'Keluwesan dan kekuatan genggaman jari dalam menjepit, meremas, atau meronce.'],
                        ['kriteria' => 'Koordinasi Mata dan Tangan', 'panduan' => 'Ketepatan mengarahkan gerakan tangan mengikuti pola atau garis.'],
                        ['kriteria' => 'Kemandirian & Keamanan Media', 'panduan' => 'Kemampuan menggunakan media (clay, manik-manik, gunting aman) dengan/tanpa bantuan fisik guru.'],
                    ],
                ],
                'indikator' => [
                    ['nama' => 'Menggunakan jari untuk mengambil benda kecil.', 'kegiatan' => 'Memindahkan biji/manik-manik dengan jari secara terarah.', 'kriteria' => 'Amati kekuatan jepitan jari (pincer grasp) dan koordinasi mengambil benda kecil.'],
                    ['nama' => 'Meremas dan membentuk plastisin.', 'kegiatan' => 'Meremas dan membentuk clay.', 'kriteria' => 'Amati kelenturan jari dalam menekan, memilin, dan membentuk adonan lunak.'],
                    ['nama' => 'Memasukkan manik-manik ke tali.', 'kegiatan' => 'Meronce manik-manik.', 'kriteria' => 'Amati koordinasi dua tangan serta fokus mata dalam memasukkan tali ke lubang manik.'],
                    ['nama' => 'Menggunakan gunting dengan pengawasan.', 'kegiatan' => 'Menggunting pola sederhana.', 'kriteria' => 'Amati cara memegang gunting aman serta ketepatan menggunting mengikuti garis sederhana.'],
                    ['nama' => 'Menebalkan garis dan menggambar bentuk sederhana.', 'kegiatan' => 'Menebalkan garis lurus dan lengkung; menjahit pola sederhana dengan media aman.', 'kriteria' => 'Amati kestabilan tarikan garis dan kontrol alat tulis.'],
                ],
            ],
            [
                'urutan'            => 3,
                'kode_aspek'        => 'motorik_kasar',
                'nama_aspek'        => 'Motorik Kasar',
                'deskripsi'         => 'Menilai kemampuan koordinasi gerakan tubuh, keseimbangan, kekuatan, dan kelincahan.',
                'pedoman_penilaian' => 'Amati kestabilan postur, keseimbangan statis/dinamis, koordinasi gerak anggota tubuh, serta ketangkasan.',
                'rubrik'            => [
                    'catatan_standar'   => $catatanStandar,
                    'dimensi_observasi' => [
                        ['kriteria' => 'Keseimbangan Tubuh', 'panduan' => 'Kemampuan menjaga postur tetap stabil saat berdiri, berjalan mengikuti garis, atau melompat.'],
                        ['kriteria' => 'Koordinasi & Kelincahan', 'panduan' => 'Keselarasan gerak tangan, kaki, dan tubuh saat berlari, senam, atau lempar tangkap bola.'],
                        ['kriteria' => 'Kepercayaan Gerak', 'panduan' => 'Antusiasme dan keberanian melakukan aktivitas fisik tanpa rasa cemas berlebihan.'],
                    ],
                ],
                'indikator' => [
                    ['nama' => 'Berjalan dan berlari dengan koordinasi.', 'kegiatan' => 'Berjalan mengikuti garis.', 'kriteria' => 'Amati ritme langkah dan keseimbangan saat berjalan terarah maupun berlari ringan.'],
                    ['nama' => 'Melompat menggunakan dua kaki.', 'kegiatan' => 'Melompat melewati rintangan rendah.', 'kriteria' => 'Amati tolakan kedua kaki bersamaan dan posisi mendarat yang seimbang.'],
                    ['nama' => 'Menjaga keseimbangan tubuh.', 'kegiatan' => 'Permainan keseimbangan.', 'kriteria' => 'Amati ketahanan anak menjaga keseimbangan tanpa mudah terjatuh.'],
                    ['nama' => 'Melempar dan menangkap bola.', 'kegiatan' => 'Bermain lempar tangkap bola.', 'kriteria' => 'Amati arah lemparan serta kesiapan kedua tangan menangkap bola.'],
                    ['nama' => 'Mengikuti gerakan senam sederhana.', 'kegiatan' => 'Senam ceria.', 'kriteria' => 'Amati kemampuan meniru dan mengoordinasikan gerakan tubuh sesuai contoh.'],
                ],
            ],
            [
                'urutan'            => 4,
                'kode_aspek'        => 'bahasa',
                'nama_aspek'        => 'Bahasa',
                'deskripsi'         => 'Menilai kemampuan memahami bahasa, menyampaikan pendapat, berkomunikasi, dan mengenali simbol atau bunyi bahasa.',
                'pedoman_penilaian' => 'Amati kemampuan menyimak instruksi, keluasan kosakata, kejelasan pengucapan, serta keterbukaan berkomunikasi lisan.',
                'rubrik'            => [
                    'catatan_standar'   => $catatanStandar,
                    'dimensi_observasi' => [
                        ['kriteria' => 'Pemahaman Reseptif', 'panduan' => 'Ketepatan menyimak dan memahami pertanyaan atau instruksi sederhana.'],
                        ['kriteria' => 'Bahasa Ekspresif', 'panduan' => 'Kejelasan pengucapan, susunan kata, dan ketepatan menyampaikan keinginan/pengalaman.'],
                        ['kriteria' => 'Keaktifan Komunikasi', 'panduan' => 'Keberanian merespons cerita, bertanya, dan berinteraksi lisan bersama guru/teman.'],
                    ],
                ],
                'indikator' => [
                    ['nama' => 'Memahami instruksi sederhana.', 'kegiatan' => 'Permainan instruksi langkah sederhana.', 'kriteria' => 'Amati kesesuaian tindakan anak setelah mendengar instruksi 1-2 tahap.'],
                    ['nama' => 'Menyebutkan nama benda atau gambar.', 'kegiatan' => 'Menyebutkan nama hewan; bermain tebak gambar.', 'kriteria' => 'Amati ketepatan kosakata dalam menamai objek atau gambar.'],
                    ['nama' => 'Menceritakan pengalaman sederhana.', 'kegiatan' => 'Bercerita menggunakan gambar.', 'kriteria' => 'Amati alur penyampaian dan kejelasan kalimat sederhana saat bercerita.'],
                    ['nama' => 'Menjawab pertanyaan.', 'kegiatan' => 'Menjawab pertanyaan dari cerita.', 'kriteria' => 'Amati relevansi jawaban terhadap pertanyaan guru dari isi cerita.'],
                    ['nama' => 'Mengungkapkan keinginan dan perasaan secara lisan.', 'kegiatan' => 'Bernyanyi bersama dan percakapan bebas terbimbing.', 'kriteria' => 'Amati keberanian anak mengutarakan pendapat/keinginan dengan kata-kata sopan.'],
                ],
            ],
            [
                'urutan'            => 5,
                'kode_aspek'        => 'sosial_emosional',
                'nama_aspek'        => 'Sosial-Emosional',
                'deskripsi'         => 'Menilai kemampuan berinteraksi, mengelola emosi, bekerja sama, dan menunjukkan kemandirian.',
                'pedoman_penilaian' => 'Amati interaksi bersama teman sebaya, kesabaran menunggu giliran, pengendalian emosi, kepatuhan aturan, dan kemandirian.',
                'rubrik'            => [
                    'catatan_standar'   => $catatanStandar,
                    'dimensi_observasi' => [
                        ['kriteria' => 'Interaksi & Kerja Sama', 'panduan' => 'Kesediaan bermain kelompok, berbagi mainan, dan berempati kepada teman.'],
                        ['kriteria' => 'Regulasi Emosi & Disiplin', 'panduan' => 'Kemampuan menunggu giliran, mengikuti aturan permainan, serta meredakan emosi dengan wajar.'],
                        ['kriteria' => 'Kemandirian', 'panduan' => 'Inisiatif mengurus perlengkapan pribadi dan berpartisipasi tanpa terlalu bergantung pada guru.'],
                    ],
                ],
                'indikator' => [
                    ['nama' => 'Mau bermain bersama teman.', 'kegiatan' => 'Bermain kelompok.', 'kriteria' => 'Amati keterlibatan aktif dan keramahan saat bermain bersama teman sebaya.'],
                    ['nama' => 'Bersedia berbagi mainan.', 'kegiatan' => 'Kegiatan berbagi alat permainan.', 'kriteria' => 'Amati kerelaan meminjamkan atau memakai alat permainan secara bergantian.'],
                    ['nama' => 'Mampu menunggu giliran.', 'kegiatan' => 'Permainan bergiliran.', 'kriteria' => 'Amati kesabaran anak saat mengantre atau menunggu giliran bermain.'],
                    ['nama' => 'Mengungkapkan perasaan.', 'kegiatan' => 'Mengenali dan menyebutkan ekspresi emosi.', 'kriteria' => 'Amati kemampuan mengenali emosi diri serta mengekspresikannya secara wajar.'],
                    ['nama' => 'Mengikuti aturan permainan sederhana.', 'kegiatan' => 'Bermain peran.', 'kriteria' => 'Amati kepatuhan anak pada kesepakatan atau tata tertib permainan.'],
                    ['nama' => 'Menunjukkan kemandirian dalam kegiatan.', 'kegiatan' => 'Merapikan kembali alat bermain dan kegiatan rutin kelas.', 'kriteria' => 'Amati inisiatif kemandirian melakukan tugas harian sesuai arahan ringan.'],
                ],
            ],
            [
                'urutan'            => 6,
                'kode_aspek'        => 'seni',
                'nama_aspek'        => 'Seni',
                'deskripsi'         => 'Menilai kemampuan mengekspresikan kreativitas melalui seni, musik, gerak, warna, dan karya sederhana.',
                'pedoman_penilaian' => 'Amati minat artistik, eksplorasi warna/media, keselarasan gerak dengan irama lagu, dan ekspresi kreativitas karya.',
                'rubrik'            => [
                    'catatan_standar'   => $catatanStandar,
                    'dimensi_observasi' => [
                        ['kriteria' => 'Eksplorasi Warna & Media', 'panduan' => 'Ketepatan mengenali warna serta kreativitas memanfaatkan berbagai media karya seni.'],
                        ['kriteria' => 'Ritme & Ekspresi Gerak', 'panduan' => 'Keserasian menyanyi mengikuti irama lagu atau menari dengan gerakan ekspresif.'],
                        ['kriteria' => 'Orisinalitas Karya', 'panduan' => 'Antusiasme menuntaskan karya gambar, kolase, atau bentuk seni sederhana versi dirinya sendiri.'],
                    ],
                ],
                'indikator' => [
                    ['nama' => 'Mengenali dan menggunakan warna.', 'kegiatan' => 'Mewarnai gambar.', 'kriteria' => 'Amati ketepatan membedakan warna dasar dan pilihan warna dalam karya.'],
                    ['nama' => 'Membuat karya gambar atau hasil kreativitas.', 'kegiatan' => 'Menggambar bebas.', 'kriteria' => 'Amati imajinasi dan keberanian menuangkan bentuk melalui coretan/gambar.'],
                    ['nama' => 'Mengikuti irama lagu.', 'kegiatan' => 'Bernyanyi dan mengikuti irama.', 'kriteria' => 'Amati kepekaan menyesuaikan tepukan atau suara dengan tempo lagu.'],
                    ['nama' => 'Mengekspresikan diri melalui gerakan.', 'kegiatan' => 'Menari dengan gerakan sederhana.', 'kriteria' => 'Amati keluwesan dan kegembiraan berekspresi mengikuti musik.'],
                    ['nama' => 'Menggunakan berbagai media seni.', 'kegiatan' => 'Membuat kolase.', 'kriteria' => 'Amati ketekunan menyusun dan menempel beragam bahan kolase secara kreatif.'],
                ],
            ],
            [
                'urutan'            => 7,
                'kode_aspek'        => 'keagamaan_moral',
                'nama_aspek'        => 'Keagamaan dan Moral',
                'deskripsi'         => 'Menilai perkembangan nilai agama, kebiasaan ibadah, akhlak, dan perilaku baik dalam kehidupan sehari-hari.',
                'pedoman_penilaian' => 'Amati pembiasaan doa, salam, adab terhadap guru dan teman, pengenalan ibadah, serta perilaku jujur dan santun.',
                'rubrik'            => [
                    'catatan_standar'   => $catatanStandar,
                    'dimensi_observasi' => [
                        ['kriteria' => 'Pembiasaan Doa & Ibadah', 'panduan' => 'Partisipasi melafalkan doa harian dan mengenal gerakan praktik ibadah sederhana.'],
                        ['kriteria' => 'Adab & Kesopanan', 'panduan' => 'Kebiasaan mengucapkan salam, berkata santun, dan menghormati guru serta teman.'],
                        ['kriteria' => 'Akhlak & Perilaku Terpuji', 'panduan' => 'Pemahaman baik/buruk serta praktik perilaku jujur, amanah, dan saling membantu.'],
                    ],
                ],
                'indikator' => [
                    ['nama' => 'Mengenal doa-doa harian.', 'kegiatan' => 'Menghafalkan doa harian.', 'kriteria' => 'Amati kelancaran dan kesungguhan sikap anak saat berdoa bersama.'],
                    ['nama' => 'Mengucapkan salam.', 'kegiatan' => 'Membiasakan mengucapkan salam dan berdoa.', 'kriteria' => 'Amati inisiatif mengucapkan dan menjawab salam saat datang/bertemu guru & teman.'],
                    ['nama' => 'Mengenal perilaku baik dan buruk.', 'kegiatan' => 'Bercerita tentang perilaku terpuji.', 'kriteria' => 'Amati pemahaman anak membedakan sikap yang patut ditiru dan yang dihindari.'],
                    ['nama' => 'Menunjukkan sikap sopan kepada guru dan teman.', 'kegiatan' => 'Mempraktikkan adab sehari-hari.', 'kriteria' => 'Amati tutur kata halus, sikap mendengarkan, dan cara meminta izin atau berterima kasih.'],
                    ['nama' => 'Mengenal kebiasaan ibadah sesuai pembelajaran.', 'kegiatan' => 'Mengenal gerakan salat.', 'kriteria' => 'Amati ketertiban anak menirukan gerakan dan adab ibadah dasar.'],
                    ['nama' => 'Membiasakan perilaku jujur, santun, dan saling membantu.', 'kegiatan' => 'Praktik berbagi dan menolong teman di kelas.', 'kriteria' => 'Amati keikhlasan membantu teman dan mengakui tindakan secara jujur.'],
                ],
            ],
        ];
    }
}

