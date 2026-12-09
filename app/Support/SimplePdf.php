<?php

namespace App\Support;

/**
 * Minimal table-oriented PDF writer used for treasury reports. It deliberately
 * avoids a PDF package: the report is plain text on a Letter page.
 */
class SimplePdf
{
    private const WIDTH = 612.0;

    private const HEIGHT = 792.0;

    private const MARGIN = 36.0;

    /** @var list<string> */
    private array $pages = [];

    private string $current = '';

    private float $y = self::HEIGHT - self::MARGIN;

    public function addPage(): void
    {
        if ($this->current !== '') {
            $this->pages[] = $this->current;
        }

        $this->current = '';
        $this->y = self::HEIGHT - self::MARGIN;
    }

    public function heading(string $text, float $size = 14): void
    {
        $this->ensure(28);
        $this->textAt(self::MARGIN, $this->y, $text, $size, true);
        $this->y -= $size + 10;
    }

    public function text(string $text, float $size = 10, bool $bold = false): void
    {
        $this->ensure($size + 8);
        $this->textAt(self::MARGIN, $this->y, $text, $size, $bold);
        $this->y -= $size + 6;
    }

    public function gap(float $space = 8): void
    {
        $this->y -= $space;
    }

    /** @param list<string> $cells */
    public function row(array $cells, array $widths, bool $bold = false, float $size = 8): void
    {
        $this->ensure($size + 6);
        $x = self::MARGIN;
        $remaining = self::WIDTH - (self::MARGIN * 2);

        foreach ($cells as $index => $cell) {
            $width = $widths[$index] ?? ($remaining / max(1, count($cells)));
            $characters = max(4, (int) floor($width / ($size * 0.52)));
            $text = mb_substr((string) $cell, 0, $characters);
            $this->textAt($x, $this->y, $text, $size, $bold);
            $x += $width;
        }

        $this->y -= $size + 4;
    }

    public function table(array $headers, array $rows, array $widths): void
    {
        $this->row($headers, $widths, true, 8);
        $this->rule();

        foreach ($rows as $row) {
            $this->row($row, $widths, false, 8);
        }
    }

    public function rule(): void
    {
        $this->current .= sprintf("0.5 w\n%.2F %.2F m %.2F %.2F l S\n", self::MARGIN, $this->y + 2, self::WIDTH - self::MARGIN, $this->y + 2);
        $this->y -= 4;
    }

    public function output(): string
    {
        if ($this->current !== '') {
            $this->pages[] = $this->current;
            $this->current = '';
        }

        $pageCount = max(1, count($this->pages));
        $kids = [];
        for ($i = 0; $i < $pageCount; $i++) {
            $kids[] = (5 + ($i * 2)).' 0 R';
        }

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        ];

        foreach ($this->pages as $page) {
            $stream = $page;
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.(count($objects) + 2).' 0 R >>';
            $objects[] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream";
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";

        return $pdf;
    }

    private function ensure(float $space): void
    {
        if ($this->y - $space < self::MARGIN) {
            $this->addPage();
        }
    }

    private function textAt(float $x, float $y, string $text, float $size, bool $bold): void
    {
        $font = $bold ? 'F2' : 'F1';
        $this->current .= sprintf(
            "BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $size,
            $x,
            $y,
            $this->escape($text),
        );
    }

    private function escape(string $text): string
    {
        $text = str_replace(['₱', '—', '–'], ['PHP', '-', '-'], $text);
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($encoded === false) {
            $encoded = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? $text;
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
    }
}