<?php

namespace Database\Seeders;

use App\Models\Kecamatan;
use App\Models\Rt;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WilayahSeeder extends Seeder
{
    public const JUMLAH_RT_TPS = 50;

    /**
     * 212 desa dan 11 kelurahan Kabupaten Pemalang.
     * Sumber daftar: https://puspindes.pemalangkab.go.id/peta-desa-kabupaten-pemalang/
     * Pembaruan Belik: https://belik.pemalangkab.go.id/potensi-wilayah/
     * Diverifikasi 6 Desember 2026; desa/kelurahan disimpan pada master desas.
     */
    public const DATA = [
        'Ampelgading' => [
            'Ampelgading', 'Banglarangan', 'Blimbing', 'Cibiyuk', 'Jatirejo', 'Karangtalok',
            'Karangtengah', 'Kebagusan', 'Kemuning', 'Losari', 'Sidokare', 'Sokawati',
            'Tegalsari Barat', 'Tegalsari Timur', 'Ujunggede', 'Wonogiri',
        ],
        'Bantarbolang' => [
            'Banjarsari', 'Bantarbolang', 'Glandang', 'Karanganyar', 'Kebon Gede', 'Kuta',
            'Lenggerong', 'Pabuaran', 'Paguyangan', 'Pedagung', 'Pegiringan', 'Purana',
            'Sambeng', 'Sarwodadi', 'Sumurkidang', 'Suru', 'Wanarata',
        ],
        'Belik' => [
            'Badak', 'Belik', 'Beluk', 'Bulakan', 'Gombong', 'Gunungjaya', 'Gunungtiga',
            'Kalisaleh', 'Kuta', 'Mendelem', 'Sikasur', 'Simpur', 'Sodong Basari',
        ],
        'Bodeh' => [
            'Babakan', 'Bodeh', 'Cangak', 'Gunungbatu', 'Jatingarang', 'Jatiroyom', 'Jraganan',
            'Karangbrai', 'Kebandaran', 'Kebandungan', 'Kelangdepok', 'Kesesirejo', 'Kwasen',
            'Longkeyang', 'Muncang', 'Parunggalih', 'Pasir', 'Payung', 'Pendowo',
        ],
        'Comal' => [
            'Ambokulon', 'Gandu', 'Gedeg', 'Gintung', 'Kandang', 'Kauman', 'Kebojongan',
            'Klegen', 'Lowa', 'Pecangakan', 'Purwoharjo', 'Purwosari', 'Sarwodadi',
            'Sidorejo', 'Sikayu', 'Susukan', 'Tumbal', 'Wonokromo',
        ],
        'Moga' => [
            'Banyumudal', 'Gendowang', 'Kebanggan', 'Mandiraja', 'Moga', 'Pepedan',
            'Plakaran', 'Sima', 'Walangsanga', 'Wangkelang',
        ],
        'Pemalang' => [
            'Banjarmulya', 'Bojongbata', 'Bojongnangka', 'Danasari', 'Kebondalem', 'Kramat',
            'Lawangrejo', 'Mengori', 'Mulyoharjo', 'Paduraksa', 'Pegongsoran', 'Pelutan',
            'Saradan', 'Sewaka', 'Sugihwaras', 'Sungapan', 'Surajaya', 'Tambakrejo',
            'Wanamulya', 'Widuri',
        ],
        'Petarukan' => [
            'Bulu', 'Iser', 'Kalirandu', 'Karangasem', 'Kendaldoyong', 'Kendalrejo',
            'Kendalsari', 'Klareyan', 'Loning', 'Nyamplung Sari', 'Panjunan', 'Pegundan',
            'Pesucen', 'Petanjungan', 'Petarukan', 'Serang', 'Sirangkang', 'Tegalmlati',
            'Temuireng', 'Widodaren',
        ],
        'Pulosari' => [
            'Batursari', 'Cikendung', 'Clekatakan', 'Gambuhan', 'Gunungsari', 'Jurangmangu',
            'Karangsari', 'Nyalembeng', 'Pagenteran', 'Penakir', 'Pulosari', 'Siremeng',
        ],
        'Randudongkal' => [
            'Banjaranyar', 'Gembyang', 'Gongseng', 'Kalimas', 'Kalitorong', 'Karangmoncol',
            'Kecepit', 'Kejene', 'Kreyo', 'Lodaya', 'Mangli', 'Mejagong', 'Penusupan',
            'Randudongkal', 'Rembul', 'Semaya', 'Semingkir', 'Tanahbaya',
        ],
        'Taman' => [
            'Asemdoyong', 'Banjardawa', 'Banjaran', 'Beji', 'Cibelok', 'Gondang', 'Jebed Selatan',
            'Jebed Utara', 'Jrakah', 'Kabunan', 'Kaligelang', 'Kedungbanjar', 'Kejambon',
            'Pedurungan', 'Pener', 'Penggarit', 'Sitemu', 'Sokawangi', 'Taman',
            'Wanarejan Selatan', 'Wanarejan Utara',
        ],
        'Ulujami' => [
            'Ambowetan', 'Blendung', 'Botekan', 'Bumirejo', 'Kaliprau', 'Kertosari', 'Ketapang',
            'Limbangan', 'Mojo', 'Padek', 'Pagergunung', 'Pamutih', 'Pesantren', 'Rowosari',
            'Samong', 'Sukorejo', 'Tasikrejo', 'Wiyorowetan',
        ],
        'Warungpring' => [
            'Cibuyur', 'Datar', 'Karangdawa', 'Mereng', 'Pakembaran', 'Warungpring',
        ],
        'Watukumpul' => [
            'Bodas', 'Bongas', 'Cawet', 'Cikadu', 'Gapura', 'Jojogan', 'Majakerta', 'Majalangu',
            'Medayu', 'Pagelaran', 'Tambi', 'Tlagasana', 'Tundagan', 'Watukumpul', 'Wisnu',
        ],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::DATA as $kecamatan => $desas) {
                $kec = Kecamatan::firstOrCreate(['nama' => $kecamatan]);

                foreach ($desas as $desa) {
                    $d = $kec->desas()->firstOrCreate(['nama' => $desa]);
                    $now = now();
                    $rts = [];

                    for ($nomor = 1; $nomor <= self::JUMLAH_RT_TPS; $nomor++) {
                        $rts[] = [
                            'desa_id' => $d->id,
                            'nama' => sprintf('RT/TPS %02d', $nomor),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    Rt::insertOrIgnore($rts);
                }
            }
        });
    }
}
