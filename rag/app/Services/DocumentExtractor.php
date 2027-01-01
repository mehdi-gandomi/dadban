<?php

namespace App\Services;

use App\Models\LegalSetting;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class DocumentExtractor
{
    /**
     * Extract with the bot's chosen mode (docs/engine-spec-fa.md):
     * auto (default) probes the document and picks the better engine,
     * laravel/mineru force one engine. Any MinerU/worker failure falls
     * back to the Laravel extractor and is recorded — upload never
     * breaks on engine. The choice and its Persian reason travel with
     * the result into the index report (legal_sources.extraction_*).
     */
    public function extractForBot(UploadedFile $file, ?LegalSetting $bot): array
    {
        $mode = EngineSettings::processing($bot);
        $ext = strtolower($file->getClientOriginalExtension());
        if (! $bot || $mode === 'laravel') {
            return $this->withReport($this->extract($file), 'laravel', $mode,
                __('engines.reason_manual_laravel'));
        }
        if ($mode === 'mineru' || $mode === 'python') {
            try {
                return $this->viaWorker($file, $bot, $mode, $mode,
                    __($mode === 'mineru' ? 'engines.reason_manual_mineru' : 'engines.reason_manual_python'));
            } catch (\Throwable $e) {
                return $this->fallback($file, $bot, $mode, $e);
            }
        }

        // auto: probe first, MinerU only where it actually wins.
        $probe = $this->probe($file, $ext);
        if ($probe['decision'] === 'laravel') {
            return $this->withReport($this->extract($file), 'laravel', 'auto', $probe['reason']);
        }
        if (! EngineSettings::mineruEnabled($bot)) {
            return $this->withReport($this->extract($file), 'laravel', 'auto',
                __('engines.reason_mineru_off').' '.$probe['reason']);
        }
        try {
            $mineru = $this->viaWorker($file, $bot, 'mineru', 'auto', $probe['reason']);
        } catch (\Throwable $e) {
            return $this->fallback($file, $bot, 'auto', $e, $probe['reason']);
        }
        if ($probe['decision'] !== 'compare') {
            return $mineru;
        }
        // Office/complex: both ran, keep the better text; ties keep the
        // current extractor (faster, page markers intact).
        try {
            $current = $this->extract($file);
        } catch (\Throwable) {
            return $mineru;
        }
        $mineruScore = $this->quality($mineru['body']);
        $currentScore = $this->quality($current['body']);
        if ($mineruScore > $currentScore * 1.05) {
            $mineru['extraction_reason'] = __('engines.reason_compare_mineru', [
                'mineru' => $mineruScore, 'current' => $currentScore]);

            return $mineru;
        }

        return $this->withReport($current, 'laravel', 'auto',
            __('engines.reason_compare_current', ['mineru' => $mineruScore, 'current' => $currentScore]));
    }

    private function viaWorker(UploadedFile $file, LegalSetting $bot, string $engine, string $mode, string $reason): array
    {
        $result = app(PythonWorker::class)->extract(
            $bot, $file->getClientOriginalName(), (string) file_get_contents($file->getRealPath()), $engine);
        $body = PersianText::clean((string) ($result['text'] ?? ''));
        if ($body === '') {
            throw new RuntimeException(__('knowledge.extract_no_text'));
        }

        return ['type' => strtolower($file->getClientOriginalExtension()),
            'body' => $body, 'engine_used' => $result['engine_used'] ?? $engine,
            'engine_mode' => $mode, 'extraction_reason' => $reason,
            'fallback_reason_fa' => $result['fallback_reason_fa'] ?? null];
    }

    private function fallback(UploadedFile $file, LegalSetting $bot, string $mode, \Throwable $e, ?string $probeReason = null): array
    {
        app(ErrorRecorder::class)->record('engine-extract', $e, $bot->id);
        if (! EngineSettings::fallback($bot)) {
            throw $e;
        }

        return $this->withReport($this->extract($file), 'laravel', $mode,
            trim(($probeReason ? $probeReason.' ' : '').__('engines.reason_fallback', ['error' => $e->getMessage()])));
    }

    private function withReport(array $result, string $engineUsed, string $mode, string $reason): array
    {
        $result['engine_used'] = $engineUsed;
        $result['engine_mode'] = $mode;
        $result['extraction_reason'] = $reason;

        return $result;
    }

    /**
     * Auto probe: healthy text layer -> current extractor; scan, image,
     * thin/garbled text -> MinerU; office/complex structure -> compare
     * both and keep the better text.
     *
     * @return array{decision: string, reason: string}
     */
    private function probe(UploadedFile $file, string $ext): array
    {
        if (in_array($ext, ['txt', 'md', 'csv'], true)) {
            return ['decision' => 'laravel', 'reason' => __('engines.reason_plain_text')];
        }
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'tiff', 'webp', 'bmp'], true)) {
            return ['decision' => 'mineru', 'reason' => __('engines.reason_image_scan')];
        }
        if ($ext === 'pdf') {
            $path = $file->getRealPath();
            $text = $this->runTool(['pdftotext', '-layout', '-enc', 'UTF-8', $path, '-'], 60) ?? '';
            $naive = $this->pdfNaive($path);
            if (mb_strlen($naive) > mb_strlen($text)) {
                $text = $naive;
            }
            $letters = mb_strlen(preg_replace('/[^\p{L}\p{N}]+/u', '', $text) ?? '');
            $pages = max(1, substr_count($text, "\f"));
            $garbage = mb_strlen($text) > 0
                ? substr_count($text, "\u{FFFD}") / max(1, mb_strlen($text)) : 1.0;
            if ($letters / $pages >= 100 && $garbage < 0.02) {
                return ['decision' => 'laravel', 'reason' => __('engines.reason_healthy_text_layer', [
                    'pages' => $pages, 'letters' => $letters])];
            }

            return ['decision' => 'mineru', 'reason' => __('engines.reason_scan_or_thin_text', [
                'pages' => $pages, 'letters' => $letters])];
        }
        if (in_array($ext, ['docx', 'xlsx', 'pptx', 'doc', 'xls', 'ppt', 'odt', 'ods', 'odp', 'epub', 'html', 'htm', 'rtf'], true)) {
            return ['decision' => 'compare', 'reason' => __('engines.reason_office_compare')];
        }

        return ['decision' => 'laravel', 'reason' => __('engines.reason_plain_text')];
    }

    /** Comparable text quality: letters + table/heading structure - garbage. */
    private function quality(string $text): int
    {
        $letters = mb_strlen(preg_replace('/[^\p{L}\p{N}]+/u', '', $text) ?? '');
        $tableRows = preg_match_all('/^\|.+\|$/m', $text);
        $headings = preg_match_all('/^#{1,6}\s/m', $text);
        $garbage = substr_count($text, "\u{FFFD}");

        return $letters + $tableRows * 40 + $headings * 20 - $garbage * 10;
    }

    /** Extract plain text from txt/md/csv/docx/xlsx/pdf uploads. */
    public function extract(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();
        $text = match ($ext) {
            'txt', 'md', 'csv' => (string) file_get_contents($path),
            'docx' => $this->zipXml($path, 'word/document.xml'),
            'xlsx' => $this->xlsx($path),
            'pptx' => $this->pptx($path),
            'pdf' => $this->pdf($path),
            default => throw new RuntimeException(__('knowledge.extract_unsupported')),
        };
        if (! mb_check_encoding($text, 'UTF-8')) {
            // Persian Windows files are often Windows-1256; convert instead of rejecting.
            $converted = mb_convert_encoding($text, 'UTF-8', 'Windows-1256');
            $text = is_string($converted) ? $converted : $text;
        }
        $text = PersianText::clean(str_replace("\f", "\n", $text));
        if ($text === '' || ! mb_check_encoding($text, 'UTF-8')) {
            throw new RuntimeException(__('knowledge.extract_no_text'));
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
            throw new RuntimeException(__('knowledge.extract_invalid_office'));
        }

        return $entries;
    }

    private function zipXml(string $path, string $entry): string
    {
        $entries = $this->zipEntries($path);
        if (! isset($entries[$entry])) {
            throw new RuntimeException(__('knowledge.extract_invalid_office'));
        }
        $xml = preg_replace('/<w:p(?=[ >])/', "\n<w:p", $entries[$entry]);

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

    private function pptx(string $path): string
    {
        $entries = $this->zipEntries($path);
        $slides = array_filter(array_keys($entries),
            fn ($n) => preg_match('#^ppt/slides/slide\d+\.xml$#', $n));
        sort($slides, SORT_NATURAL);
        if (! $slides) {
            throw new RuntimeException(__('knowledge.extract_invalid_office'));
        }
        $out = [];
        foreach ($slides as $name) {
            $xml = preg_replace('/<\/a:p>/', "\n", $entries[$name]);
            $out[] = html_entity_decode(strip_tags($xml), ENT_QUOTES, 'UTF-8');
        }

        return implode("\n\n", $out);
    }

    /**
     * PDF extraction: pdftotext (poppler) first — it honours ToUnicode maps,
     * which Persian law PDFs need (their text is CID/hex encoded, so a naive
     * Tj parser sees no readable text). Scanned PDFs with no text layer fall
     * back to OCR (pdftoppm + tesseract fas+eng) when those tools exist in
     * the image; otherwise a clear Persian error explains the scan.
     */
    private function pdf(string $path): string
    {
        $text = $this->runTool(['pdftotext', '-layout', '-enc', 'UTF-8', $path, '-']);
        if ($text !== null && $this->meaningful($text)) {
            return $text;
        }
        $naive = $this->pdfNaive($path);
        if ($this->meaningful($naive)) {
            return $naive;
        }
        $ocr = $this->pdfOcr($path);
        if ($ocr !== null && $this->meaningful($ocr)) {
            return $ocr;
        }
        throw new RuntimeException(__($ocr === null
            ? 'knowledge.extract_scanned_no_ocr'
            : 'knowledge.extract_scanned_failed'));
    }

    private function meaningful(string $text): bool
    {
        return mb_strlen(trim(preg_replace('/[^\p{L}\p{N}]+/u', '', $text) ?? '')) >= 10;
    }

    /** Run a CLI tool if present; null when missing or it fails. */
    private function runTool(array $command, int $timeoutSeconds = 120): ?string
    {
        $binary = $this->which($command[0]);
        if ($binary === null) {
            return null;
        }
        $command[0] = $binary;
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($process)) {
            return null;
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $out = '';
        $deadline = time() + $timeoutSeconds;
        while (true) {
            $out .= (string) stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            $status = proc_get_status($process);
            if (! $status['running']) {
                $out .= (string) stream_get_contents($pipes[1]);
                break;
            }
            if (time() > $deadline) {
                proc_terminate($process, 9);
                break;
            }
            usleep(50000);
        }
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        return $out;
    }

    private function which(string $name): ?string
    {
        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $dir) {
            $candidate = rtrim($dir, '/').'/'.$name;
            if ($dir !== '' && is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /** OCR a scanned PDF page by page; null when OCR tools are unavailable. */
    private function pdfOcr(string $path): ?string
    {
        if ($this->which('pdftoppm') === null || $this->which('tesseract') === null) {
            return null;
        }
        $dir = sys_get_temp_dir().'/dadban-ocr-'.bin2hex(random_bytes(6));
        if (! mkdir($dir, 0700, true)) {
            return '';
        }
        try {
            // 200 dpi is the accuracy/speed sweet spot for Persian print;
            // cap pages so one huge scan cannot hang the upload forever.
            $this->runTool(['pdftoppm', '-png', '-r', '200', '-f', '1', '-l', '200', $path, $dir.'/page'], 600);
            $pages = glob($dir.'/page*.png') ?: [];
            sort($pages, SORT_NATURAL);
            $out = [];
            foreach ($pages as $page) {
                $text = $this->runTool(['tesseract', $page, 'stdout', '-l', 'fas+eng', '--psm', '6'], 180);
                if ($text !== null && trim($text) !== '') {
                    $out[] = trim($text);
                }
            }

            return implode("\n\n", $out);
        } finally {
            foreach (glob($dir.'/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($dir);
        }
    }

    /** Minimal text-layer fallback (FlateDecode streams, Tj/TJ, hex strings). */
    private function pdfNaive(string $path): string
    {
        $raw = (string) file_get_contents($path);
        $out = [];
        if (preg_match_all('/stream\r?\n(.*?)endstream/s', $raw, $streams)) {
            foreach ($streams[1] as $stream) {
                $decoded = @gzuncompress(trim($stream));
                $content = $decoded === false ? $stream : $decoded;
                if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)\s*Tj|\[(.*?)\]\s*TJ|<([0-9A-Fa-f\s]+)>\s*Tj/s', $content, $parts, PREG_SET_ORDER)) {
                    foreach ($parts as $part) {
                        if (($part[2] ?? '') !== '') {
                            $line = $this->decodePdfHex($part[2]);
                        } else {
                            preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/', $part[0], $strings);
                            $line = '';
                            foreach ($strings[0] as $s) {
                                $line .= stripcslashes(substr($s, 1, -1));
                            }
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

    private function decodePdfHex(string $hex): string
    {
        $bytes = hex2bin(preg_replace('/\s+/', '', $hex) ?? '');
        if ($bytes === false || $bytes === '') {
            return '';
        }
        if (str_starts_with($bytes, "\xFE\xFF")) {
            return (string) mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
        }
        if (mb_check_encoding($bytes, 'UTF-8')) {
            return $bytes;
        }

        return (string) mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE');
    }
}
