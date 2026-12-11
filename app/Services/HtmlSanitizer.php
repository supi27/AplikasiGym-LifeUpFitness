<?php

namespace App\Services;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = '<p><br><b><strong><i><em><u><s><strike><span><font><div><ul><ol><li><h1><h2><h3><h4>';

    /**
     * Bersihkan HTML dari tag/atribut berbahaya (XSS) sambil mempertahankan
     * styling teks (bold, warna, highlight, ukuran, perataan, daftar).
     */
    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Hapus isi script/style/iframe terlebih dahulu
        $clean = preg_replace('/<(script|style|iframe|object|embed)[^>]*>.*?<\/\1>/is', '', $html) ?? '';
        $clean = strip_tags($clean, self::ALLOWED_TAGS);

        // Hapus event handler inline seperti onclick=, onerror=, dll.
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? '';

        // Hapus protokol javascript: atau data: pada atribut
        $clean = preg_replace('/(?:javascript|vbscript|data)\s*:/i', '', $clean) ?? '';

        return trim($clean);
    }
}
