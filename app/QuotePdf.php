<?php

namespace App;

use Illuminate\Support\Str;

final class QuotePdf
{
    /** A single-page quotation using the standard PDF Helvetica font. */
    public function render(array $quote): string
    {
        $content = "1 0.9 0 rg 0 740 595 102 re f 0 0 0 rg\n";
        $write = function (int $x, int $y, int $size, string $value) use (&$content) {
            $text = preg_replace('/[^\x20-\x7e]/', ' ', Str::ascii($value));
            $content .= "BT /F1 $size Tf $x $y Td <".bin2hex($text)."> Tj ET\n";
        };
        $write(34, 791, 25, 'GENZPC.    /    CUSTOM PC QUOTATION');
        $write(34, 759, 11, $quote['share'].'     '.strtoupper($quote['status']));
        $y = 700;
        foreach ($quote['parts'] as $part) {
            $write(34, $y, 10, strtoupper($part['category']).'   /   '.$part['sku']);
            $write(34, $y - 18, 12, Str::limit($part['name'].' - '.$part['option'], 55));
            $write(443, $y - 18, 11, 'INR '.number_format($part['price'] / 100, 2));
            $y -= 60;
        }
        $write(34, 192, 19, 'Total     INR '.number_format($quote['total'] / 100, 2));
        $write(34, 150, 11, 'Pricing valid until '.$quote['valid_until']->copy()->timezone('Asia/Kolkata')->format('d M Y, H:i').' IST. Stock is not reserved.');
        $write(34, 128, 11, 'Subject to final component verification. A 10% booking advance applies.');
        $objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream'];
        $pdf = "%PDF-1.4\n";
        $xref = "xref\n0 6\n0000000000 65535 f \n";
        foreach ($objects as $index => $obj) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($index + 1)." 0 obj\n".$obj."\nendobj\n";
        }

        return $pdf.$xref."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}
