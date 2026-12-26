<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class IndonesiaRegionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $contentDir = database_path('seeders/content');
        $now = now();

        DB::transaction(function () use ($contentDir, $now): void {
            $this->seedProvinces($contentDir.'/wilayah_provinces.csv', $now);

            $this->seedCsvChunks(
                $contentDir.'/wilayah_regencies.csv',
                'regencies',
                ['province_code', 'code', 'name', 'created_at', 'updated_at'],
                ['province_code', 'name', 'updated_at'],
                fn (array $row): array => [
                    'province_code' => trim((string) $row[0]),
                    'code' => trim((string) $row[1]),
                    'name' => trim((string) $row[2]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $this->seedCsvChunks(
                $contentDir.'/wilayah_districts.csv',
                'districts',
                ['regency_code', 'code', 'name', 'created_at', 'updated_at'],
                ['regency_code', 'name', 'updated_at'],
                fn (array $row): array => [
                    'regency_code' => trim((string) $row[0]),
                    'code' => trim((string) $row[1]),
                    'name' => trim((string) $row[2]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $this->seedCsvChunks(
                $contentDir.'/wilayah_villages.csv',
                'villages',
                ['district_code', 'code', 'name', 'created_at', 'updated_at'],
                ['district_code', 'name', 'updated_at'],
                fn (array $row): array => [
                    'district_code' => trim((string) $row[0]),
                    'code' => trim((string) $row[1]),
                    'name' => trim((string) $row[2]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        });
    }

    private function seedProvinces(string $path, mixed $now): void
    {
        $provinces = $this->readCsvRows($path, fn (array $row): array => [
            'code' => trim((string) $row[0]),
            'name' => trim((string) $row[1]),
        ]);

        if (! Schema::hasColumn('provinsis', 'code')) {
            return;
        }

        $synonyms = [
            'NANGGROE ACEH DARUSSALAM' => '11',
            'DKI JAKARTA' => '31',
            'DI YOGYAKARTA' => '34',
            'BANGKA BELITUNG' => '19',
        ];

        $existingByCode = DB::table('provinsis')->whereNotNull('code')->pluck('id', 'code')->all();
        $existingNullCodeByName = [];

        foreach (DB::table('provinsis')->whereNull('code')->get(['id', 'name']) as $row) {
            $normalized = mb_strtoupper(trim((string) $row->name));
            $existingNullCodeByName[$normalized] ??= $row->id;
        }

        foreach ($provinces as $province) {
            $code = $province['code'];
            $name = $province['name'];
            $normalized = mb_strtoupper($name);

            if (isset($existingByCode[$code])) {
                DB::table('provinsis')->where('id', $existingByCode[$code])->update([
                    'name' => $name,
                    'updated_at' => $now,
                ]);

                continue;
            }

            $matchedId = $existingNullCodeByName[$normalized] ?? null;

            if ($matchedId === null) {
                foreach ($synonyms as $alias => $targetCode) {
                    if ($targetCode === $code && isset($existingNullCodeByName[$alias])) {
                        $matchedId = $existingNullCodeByName[$alias];
                        break;
                    }
                }
            }

            if ($matchedId !== null) {
                DB::table('provinsis')->where('id', $matchedId)->update([
                    'code' => $code,
                    'name' => $name,
                    'updated_at' => $now,
                ]);
                $existingByCode[$code] = $matchedId;

                continue;
            }

            DB::table('provinsis')->insert([
                'code' => $code,
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, string>  $updateColumns
     * @param  callable(array<int, string|null>): array<string, mixed>  $mapper
     */
    private function seedCsvChunks(
        string $path,
        string $table,
        array $columns,
        array $updateColumns,
        callable $mapper,
        int $chunkSize = 1000
    ): void {
        if (! is_file($path)) {
            return;
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return;
        }

        try {
            $batch = [];
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if (count($row) < 3) {
                    continue;
                }

                $batch[] = $mapper($row);

                if (count($batch) >= $chunkSize) {
                    DB::table($table)->upsert($batch, ['code'], $updateColumns);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                DB::table($table)->upsert($batch, ['code'], $updateColumns);
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  callable(array<int, string|null>): array<string, mixed>  $mapper
     * @return array<int, array<string, mixed>>
     */
    private function readCsvRows(string $path, callable $mapper): array
    {
        if (! is_file($path)) {
            return [];
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        $rows = [];
        try {
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if (count($row) < 2) {
                    continue;
                }
                $rows[] = $mapper($row);
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }
}
