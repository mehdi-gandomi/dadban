<?php
namespace App\Services;
use Illuminate\Http\UploadedFile;
use RuntimeException;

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

    /** Read one entry from a zip (docx/xlsx) without ext-zip. Store + deflate only. */
    private function zipEntries(string $path): array
    {
        $data = (string) file_get_contents($path);
        $entries = [];
        $offset = 0;
        $length = strlen($data);
        while ($offset + 30 <= $length && substr($data, $offset, 4) === "PK\x03\x04") {
            $header = unpack('Vsig/vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vsize/vnameLen/vextraLen', substr($data, $offset, 30));
            $name = substr($data, $offset + 30, $header['nameLen']);
            $start = $offset + 30 + $header['nameLen'] + $header['extraLen'];
            $compressed = substr($data, $start, $header['compressed']);
            $entries[$name] = $header['method'] === 8 ? (string) gzinflate($compressed) : $compressed;
            $offset = $start + $header['compressed'];
        }
        if (! $entries) {
            throw new RuntimeException('Invalid office document');
        }

        return $entries;
    }

    private function zipXml(string $path, string $entry): string
    {
        $entries = $this->zipEntries($path);
        if (! isset($entries[$entry])) {
            throw new RuntimeException('Invalid office document');
        }
        $xml = preg_replace('/<w:p[ >]/', "\n<w:p ", $entries[$entry]);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES, 'UTF-8');
    }

    private function xlsx(string $path): string
    {
        $entries = $this->zipEntries($path);
        $shared = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            preg_match_all('/<si>(.*?)<\/si>/s', $entries['xl/sharedStrings.xml'], $items);
            foreach ($items[1] as $item) {
                preg_match_all('/<t[^>]*>(.*?)<\/t>/s', $item, $parts);
                $shared[] = html_entity_decode(implode('', $parts[1]), ENT_QUOTES, 'UTF-8');
            }
        }
        $lines = [];
        foreach ($entries as $name => $xml) {
            if (! preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                continue;
            }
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
