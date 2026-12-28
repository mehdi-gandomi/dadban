<?php

use App\Services\DocumentExtractor;
use Illuminate\Http\UploadedFile;

function dadbanTestPdf(string $contentStream): string
{
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length '.strlen($contentStream)." >>\nstream\n".$contentStream."\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $i => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }
    $pdf .= 'trailer'."\n".'<< /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\n".'startxref'."\n".$xref."\n%%EOF";
    $path = tempnam(sys_get_temp_dir(), 'pdf');
    file_put_contents($path, $pdf);

    return $path;
}

function dadbanFakeTools(array $scripts): string
{
    $dir = sys_get_temp_dir().'/dadban-fake-tools-'.bin2hex(random_bytes(4));
    mkdir($dir, 0700, true);
    foreach ($scripts as $name => $body) {
        file_put_contents($dir.'/'.$name, "#!/bin/sh\n".$body."\n");
        chmod($dir.'/'.$name, 0755);
    }

    return $dir;
}

test('persian pdf text is extracted via pdftotext', function () {
    // Real Persian law PDFs are CID/hex encoded; pdftotext decodes them via
    // ToUnicode. Fake it here so CI needs no poppler install.
    $tools = dadbanFakeTools([
        'pdftotext' => "printf '%s' 'ماده ۳ قانون روابط موجر و مستأجر متن کامل قانون است'",
    ]);
    $oldPath = getenv('PATH');
    putenv('PATH='.$tools);
    try {
        $path = dadbanTestPdf('BT /F1 12 Tf 72 720 Td <000100020003> Tj ET');
        $file = new UploadedFile($path, 'قانون.pdf', 'application/pdf', null, true);
        expect(app(DocumentExtractor::class)->extract($file)['body'])->toContain('ماده ۳');
    } finally {
        putenv('PATH='.$oldPath);
    }
});

test('scanned pdf falls back to persian ocr', function () {
    $tools = dadbanFakeTools([
        'pdftotext' => 'exit 0',
        'pdftoppm' => 'for last; do :; done; printf x > "$last-1.png"',
        'tesseract' => "printf '%s' 'متن اسکن شده قانون آیین دادرسی کیفری ماده یک'",
    ]);
    $oldPath = getenv('PATH');
    putenv('PATH='.$tools);
    try {
        // Image-only page: no Tj text at all, like a scanned law PDF.
        $path = dadbanTestPdf('q 612 0 0 792 0 0 cm /Im1 Do Q');
        $file = new UploadedFile($path, 'نسخه چاپی قانون آیین دادرسی کیفری.pdf', 'application/pdf', null, true);
        expect(app(DocumentExtractor::class)->extract($file)['body'])->toContain('آیین دادرسی کیفری');
    } finally {
        putenv('PATH='.$oldPath);
    }
});

test('scanned pdf without ocr tools gives a clear persian error', function () {
    $tools = dadbanFakeTools([]);
    $oldPath = getenv('PATH');
    putenv('PATH='.$tools);
    try {
        $path = dadbanTestPdf('q 612 0 0 792 0 0 cm /Im1 Do Q');
        $file = new UploadedFile($path, 'اسکن.pdf', 'application/pdf', null, true);
        app(DocumentExtractor::class)->extract($file);
        $this->fail('expected a Persian scanned-pdf error');
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toContain('اسکن')
            ->and($e->getMessage())->not->toContain('No readable UTF-8');
    } finally {
        putenv('PATH='.$oldPath);
    }
});
