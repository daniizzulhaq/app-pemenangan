<?php

namespace App\Support;

/**
 * Pilihan bank dan e-wallet untuk nomor rekening anggota.
 * Nilai yang tersimpan di database adalah teks pilihan apa adanya.
 */
final class BankEwallet
{
    /** @var array<string, list<string>> Bank, dikelompokkan untuk dropdown. */
    public const BANK = [
        'Bank BUMN' => [
            'BRI',
            'BNI',
            'Mandiri',
            'BTN',
        ],
        'Bank Swasta' => [
            'BCA',
            'CIMB Niaga',
            'Danamon',
            'Permata',
            'Maybank Indonesia',
            'OCBC',
            'Panin Bank',
            'Bank Mega',
            'SMBC Indonesia (BTPN / Jenius)',
            'UOB Indonesia',
            'KB Bank (Bukopin)',
            'Bank Sinarmas',
            'Bank Mayapada',
            'Bank Artha Graha',
            'Bank Victoria',
            'Bank Woori Saudara',
            'Bank Sahabat Sampoerna',
            'MNC Bank',
            'Hana Bank',
            'HSBC Indonesia',
            'Bank Ina',
            'Bank Capital',
        ],
        'Bank Syariah' => [
            'BSI (Bank Syariah Indonesia)',
            'Bank Muamalat',
            'BCA Syariah',
            'Bank Mega Syariah',
            'BTPN Syariah',
            'Panin Dubai Syariah',
            'Bank Victoria Syariah',
            'Bank Aladin Syariah',
        ],
        'Bank Daerah (BPD)' => [
            'Bank Jateng',
            'Bank Jateng Syariah',
            'BPD DIY (Bank BPD DIY)',
            'Bank BJB',
            'Bank BJB Syariah',
            'Bank DKI',
            'Bank Jatim',
            'Bank Banten',
            'Bank Lampung',
            'Bank Sumsel Babel',
            'Bank Nagari',
            'Bank Sumut',
            'Bank Riau Kepri Syariah',
            'Bank Jambi',
            'Bank Bengkulu',
            'Bank Aceh Syariah',
            'Bank Kalbar',
            'Bank Kalsel',
            'Bank Kalteng',
            'Bank Kaltimtara',
            'Bank Sulselbar',
            'Bank SulutGo',
            'Bank Sulteng',
            'Bank Sultra',
            'BPD Bali',
            'Bank NTB Syariah',
            'Bank NTT',
            'Bank Maluku Malut',
            'Bank Papua',
        ],
        'Bank Digital' => [
            'SeaBank',
            'Bank Jago',
            'blu by BCA Digital',
            'Allo Bank',
            'Bank Neo Commerce (neobank)',
            'Bank Raya',
            'Superbank',
            'Krom Bank',
            'Line Bank',
            'MotionBank (MNC)',
            'Nobu Bank',
            'Hibank',
        ],
        'Lainnya' => [
            'BPR / BPR Syariah',
            'Bank lainnya',
        ],
    ];

    /** @var list<string> */
    public const EWALLET = [
        'DANA',
        'OVO',
        'GoPay',
        'ShopeePay',
        'LinkAja',
        'i.saku',
        'AstraPay',
        'DOKU',
        'Sakuku (BCA)',
        'Paytren',
        'KasPro',
        'E-wallet lainnya',
    ];

    /** @return list<string> Semua nilai yang sah. */
    public static function all(): array
    {
        return [...array_merge(...array_values(self::BANK)), ...self::EWALLET];
    }
}
