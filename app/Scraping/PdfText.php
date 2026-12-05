<?php

namespace App\Scraping;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Текст из PDF: сначала текстовый слой (pdftotext), а если его нет (скан) — распознавание (tesseract).
 */
class PdfText
{
    /** Меньше стольких символов на страницу — считаем, что это скан. */
    private const MIN_CHARS_PER_PAGE = 100;

    /**
     * @return array{text: string, pages: int, ocr: bool}
     */
    public function extract(string $path): array
    {
        $pages = $this->pageCount($path);

        $result = Process::timeout(300)->run(['pdftotext', '-enc', 'UTF-8', $path, '-']);
        if (! $result->successful()) {
            throw new RuntimeException('pdftotext: '.trim($result->errorOutput()));
        }
        $text = $result->output();

        $chars = mb_strlen(preg_replace('/\s+/u', '', $text));
        if ($chars >= self::MIN_CHARS_PER_PAGE * max(1, $pages) || ! config('cardio.scrape.ocr')) {
            return ['text' => $text, 'pages' => $pages, 'ocr' => false];
        }

        return ['text' => $this->ocr($path, $pages), 'pages' => $pages, 'ocr' => true];
    }

    private function pageCount(string $path): int
    {
        $info = Process::timeout(60)->run(['pdfinfo', $path]);

        return preg_match('/^Pages:\s+(\d+)/m', $info->output(), $m) ? (int) $m[1] : 1;
    }

    private function ocr(string $path, int $pages): string
    {
        $dir = storage_path('app/tmp/ocr-'.bin2hex(random_bytes(6)));
        File::ensureDirectoryExists($dir);
        $last = min($pages, (int) config('cardio.scrape.ocr_max_pages', 150));
        $lang = (string) config('cardio.scrape.ocr_lang', 'rus');

        try {
            $out = [];
            for ($page = 1; $page <= $last; $page++) {
                $png = $dir.'/p';
                Process::timeout(120)->run(['pdftoppm', '-r', '300', '-gray', '-png', '-f', (string) $page, '-l', (string) $page, '-singlefile', $path, $png])->throw();
                $r = Process::timeout(180)->run(['tesseract', $png.'.png', '-', '-l', $lang, '--psm', '1']);
                $out[] = $r->successful() ? $r->output() : '';
            }

            return implode("\n\f", $out);
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
