<?php
namespace App\Services;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

class DocumentExtractor
{
    /** Extract plain text from txt/md/csv/docx/xlsx/pdf uploads. */
    public function extract(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();
        $text = match ($ext) {
            'txt', 'md', 'csv' => (string) file_get_contents($path),
            'docx' => $this->zipXml($path, 'word/document.xml'),
            'xlsx' => $this->xlsx($path),
            'pdf' => $this->pdf($path),
            default => throw new RuntimeException('Unsupported file type'),
        };
        $text = trim(preg_replace("/\n{3,}/", "\n\n", $text));
        if ($text === '' || ! mb_check_encoding($text, 'UTF-8')) {
            throw new RuntimeException('No readable UTF-8 text in file');
        }

        return ['type' => $ext, 'body' => $text];
    }

    private function zipXml(string $path, string $entry): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true || ($xml = $zip->getFromName($entry)) === false) {
            throw new RuntimeException('Invalid office document');
        }
        $zip->close();
        $xml = preg_replace('/<w:p[ >]/', "\n<w:p ", $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES, 'UTF-8');
    }

    private function xlsx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Invalid xlsx');
        }
        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            preg_match_all('/<si>(.*?)<\/si>/s', $xml, $items);
            foreach ($items[1] as $item) {
                preg_match_all('/<t[^>]*>(.*?)<\/t>/s', $item, $parts);
                $shared[] = html_entity_decode(implode('', $parts[1]), ENT_QUOTES, 'UTF-8');
            }
        }
        $lines = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                continue;
            }
            $xml = $zip->getFromName($name);
            preg_match_all('/<row[^>]*>(.*?)<\/row>/s', $xml, $rows);
            foreach ($rows[1] as $row) {
                preg_match_all('/<c\b([^>]*)>(.*?)<\/c>/s', $row, $cells, PREG_SET_ORDER);
                $values = [];
                foreach ($cells as $cell) {
                    if (preg_match('/<t[^>]*>(.*?)<\/t>/s', $cell[2], $m)) {
                        $values[] = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
                    } elseif (preg_match('/<v>(.*?)<\/v>/s', $cell[2], $m)) {
                        $values[] = str_contains($cell[1], 't="s"') ? ($shared[(int) $m[1]] ?? '') : $m[1];
                    }
                }
                if (array_filter($values)) {
                    $lines[] = implode(' | ', $values);
                }
            }
        }
        $zip->close();

        return implode("\n", $lines);
    }

    /** Minimal text-layer PDF extraction (FlateDecode streams, Tj/TJ). Scanned PDFs need OCR. */
    private function pdf(string $path): string
    {
        $raw = (string) file_get_contents($path);
        $out = [];
        if (preg_match_all('/stream\r?\n(.*?)endstream/s', $raw, $streams)) {
            foreach ($streams[1] as $stream) {
                $decoded = @gzuncompress(trim($stream));
                $content = $decoded === false ? $stream : $decoded;
                if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)\s*Tj|\[(.*?)\]\s*TJ/s', $content, $parts)) {
                    foreach ($parts[0] as $part) {
                        preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/', $part, $strings);
                        $line = '';
                        foreach ($strings[0] as $s) {
                            $line .= stripcslashes(substr($s, 1, -1));
                        }
                        if (trim($line) !== '') {
                            $out[] = $line;
                        }
                    }
                }
            }
        }

        return implode("\n", $out);
    }
}
