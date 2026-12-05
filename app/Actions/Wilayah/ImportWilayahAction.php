<?php

namespace App\Actions\Wilayah;

use App\Imports\WilayahImport;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ImportWilayahAction
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /** @return array{kecamatan: int, desa: int, rt: int, dilewati: int} */
    public function execute(UploadedFile $file): array
    {
        $import = new WilayahImport;

        DB::transaction(fn () => Excel::import($import, $file));

        $this->logger->log(ActivityLogger::IMPORT, 'Import wilayah dari Excel', properties: [
            'file' => $file->getClientOriginalName(),
            ...$import->created,
        ]);

        return $import->created;
    }
}
