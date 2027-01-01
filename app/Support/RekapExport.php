<?php

namespace App\Support;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PharData;
use Throwable;

class RekapExport
{
    public function download(array $data, string $format): Response
    {
        $directory = storage_path('app/private/rekap/'.Str::uuid());
        File::ensureDirectoryExists($directory, 0700);
        try {
            $data['printed'] = now()->format('d/m/Y');
            $data['title'] ??= 'Rekap Kehadiran Sekolah';
            $data['tab'] ??= 'kehadiran';
            $individual = $data['individual'] ?? false;
            $filters = $individual ? [] : $data['filters'];
            $data['description'] = implode(' · ', array_filter([
                'SDN 115 Turangga', $data['period'],
                ($data['personal'] ?? false) ? $data['principal'] : null,
                $filters['q'] ?? null,
                ! empty($filters['nama']) ? 'Pencarian '.$filters['nama'] : null,
                $data['tab'] === 'penugasan' ? ($filters['jenis'] ?? null) : null,
                $filters['role'] ?? null,
                ! empty($filters['kelas']) ? 'Kelas '.$filters['kelas'] : null,
                ! empty($filters['status']) ? ($data['tab'] === 'kehadiran' ? ucfirst($filters['status']).' Upload' : $filters['status']) : null,
            ]));
            $data['summary'] = ($data['tab'] === 'kehadiran' && ! ($data['personal'] ?? false) ? 'Kepala sekolah dan guru · ' : '').collect($data['stats'] ?? [])->map(fn ($value, string $key): string => $key.' '.$value)->implode(' · ').(isset($data['progress']) ? ' · Progres '.$data['progress'].'%' : '');
            $body = $format === 'pdf' ? $this->pdf($directory, $data) : $this->excel($directory, $data);
            $name = Str::slug($data['title'].' '.$data['period'].($individual ? ' '.$data['id'] : '')).'.'.$format;

            return response($body, 200, [
                'Content-Type' => $format === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$name.'"',
                'Cache-Control' => 'private, no-store',
            ]);
        } catch (Throwable $error) {
            report($error);
            abort(503, 'Laporan gagal dibuat. Hubungi pengelola aplikasi.');
        } finally {
            File::deleteDirectory($directory);
        }
    }

    private function pdf(string $directory, array $data): string
    {
        $html = $directory.'/report.html';
        $file = $directory.'/report.pdf';
        File::put($html, view('kepsek.rekap.print', $data)->render());
        $url = 'file:///'.str_replace(['\\', ' '], ['/', '%20'], ltrim($html, '/'));
        Process::timeout(45)->run([config('services.presensi.chrome'), '--headless', '--disable-background-networking', '--disable-extensions', '--no-first-run', '--user-data-dir='.$directory.'/profile', '--no-pdf-header-footer', '--print-to-pdf='.$file, $url])->throw();

        return File::get($file);
    }

    private function excel(string $directory, array $data): string
    {
        $path = $directory.'/rekap.zip';
        $zip = new PharData($path);
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $prefix = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/';
        $zip['[Content_Types].xml'] = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>';
        $zip['_rels/.rels'] = $prefix.'officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $zip['xl/workbook.xml'] = '<workbook xmlns="'.$main.'" xmlns:r="'.$rel.'"><sheets><sheet name="'.ucfirst($data['tab']).'" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $zip['xl/_rels/workbook.xml.rels'] = $prefix.'worksheet" Target="worksheets/sheet1.xml"/></Relationships>';
        if ($data['tab'] === 'supel') {
            $personal = $data['personal'] ?? false;
            $headers = $personal ? ['Kelas'] : ['Nama guru', 'Kelas'];
            foreach (array_keys(SupelInstruments::COUNTS) as $key) {
                $headers[] = 'Tanggal '.$key;
                $headers[] = 'Nilai '.$key;
                $headers[] = 'Predikat '.$key;
            }
            $data['headers'] = [...$headers, 'Status'];
            $data['rows'] = $data['rows']->map(function (array $row) use ($personal): array {
                $cells = array_slice($row['cells'], 0, $personal ? 1 : 2);
                foreach ($row['stages'] as $stage) {
                    $cells[] = $stage['date'];
                    $cells[] = $stage['value'] === null ? $stage['display'] : (float) $stage['value'];
                    $cells[] = $stage['predicate']['grade'] ?? '—';
                }
                $cells[] = end($row['cells']);

                return ['cells' => $cells];
            });
        }
        $rows = [[$data['title']], [$data['description']], [$data['summary']], ['Dicetak '.$data['printed']], $data['headers'], ...$data['rows']->pluck('cells')->all()];
        $xml = '<worksheet xmlns="'.$main.'"><cols><col min="1" max="1" width="38" customWidth="1"/><col min="2" max="12" width="24" customWidth="1"/></cols><sheetData>';
        foreach ($rows as $index => $cells) {
            $xml .= '<row r="'.($index + 1).'">';
            foreach ($cells as $column => $value) {
                $ref = chr(65 + $column).($index + 1);
                $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
                $xml .= (is_int($value) || is_float($value)) ? '<c r="'.$ref.'"><v>'.$value.'</v></c>' : '<c r="'.$ref.'" t="inlineStr"><is><t>'.$text.'</t></is></c>';
            }
            $xml .= '</row>';
        }
        $zip['xl/worksheets/sheet1.xml'] = $xml.'</sheetData><autoFilter ref="A5:'.chr(64 + count($data['headers'])).count($rows).'"/></worksheet>';
        unset($zip);

        return File::get($path);
    }
}
