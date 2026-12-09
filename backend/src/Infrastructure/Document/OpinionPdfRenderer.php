<?php

declare(strict_types=1);

namespace App\Infrastructure\Document;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * @phpstan-type OpinionData array{number: int, opinionNumber?: int, requestDate?: string, signature?: ?string,
 *     productName: string, manufacturer: string, supplier: string, expertName: string,
 *     expertPosition: string, body: string, date: string}
 */
final class OpinionPdfRenderer
{
    /** @param OpinionData $data */
    public function render(array $data): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($this->renderHtml($data), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        return $pdf->output();
    }

    /**
     * @param OpinionData $data
     * @internal Public to verify the template without parsing a PDF binary.
     */
    public function renderHtml(array $data): string
    {
        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $logo = file_get_contents(__DIR__ . '/../../../resources/documents/shlz-logo.png');
        if ($logo === false) {
            throw new OpinionDocumentException('Cannot read document logo.');
        }
        $title = 'Экспертное заключение' . (isset($data['opinionNumber']) ? ' № ' . $data['opinionNumber'] : '');
        $signature = $data['signature'] ?? null;
        if ($signature !== null && preg_match('~\Adata:image/png;base64,[A-Za-z0-9+/=]+\z~D', $signature) !== 1) {
            throw new \InvalidArgumentException('Signature must be an embedded PNG.');
        }
        // Split paragraphs so long opinions can flow between pages in Dompdf.
        $paragraphs = explode("\n", str_replace(["\r\n", "\r"], "\n", $data['body']));
        $body = implode('', array_map(static fn (string $line): string => '<p>' . ($line === '' ? '&#160;' : $escape($line)) . '</p>', $paragraphs));

        return '<!doctype html><html lang="ru"><head><meta charset="utf-8"><style>'
            . '@page{margin:48mm 15mm 20mm 30mm}'
            . 'body{margin:0;color:#000;font-family:"DejaVu Sans",sans-serif;font-size:11pt;line-height:1.25;overflow-wrap:break-word}'
            . '.logo{position:fixed;top:-35.5mm;left:0;width:75.4mm;height:28.9mm}'
            . 'h1{text-align:center;font-size:14pt;margin:0 0 7mm;font-weight:bold}'
            . 'p{margin:0 0 3mm;white-space:pre-wrap;orphans:2;widows:2}'
            . '.opinion{margin-bottom:8mm}.opinion p{margin-bottom:3mm}'
            . '.signoff{width:100%;border-collapse:collapse;page-break-inside:avoid;table-layout:fixed}'
            . '.signoff td{width:33.33%;text-align:center;vertical-align:bottom;padding:0 3mm}'
            . '.signoff .value{border-bottom:1px solid #000;padding-bottom:2mm}'
            . '.signoff td.signature{height:17mm}.signoff img{width:40mm;height:auto;max-height:23mm}.signoff .label{font-size:8pt;padding-top:1mm}'
            . '</style></head><body><img class="logo" alt="АО ЩЛЗ" src="data:image/png;base64,' . base64_encode($logo) . '">'
            . '<h1>' . $title . '</h1>'
            . '<p>№ заявки: ' . $data['number'] . '</p>'
            . '<p>Дата формирования заявки: ' . $escape($data['requestDate'] ?? $data['date']) . '</p>'
            . '<p>Наименование и тип: ' . $escape($data['productName']) . '</p>'
            . '<p>Производитель: ' . $escape($data['manufacturer']) . '</p>'
            . '<p>Поставщик: ' . $escape($data['supplier']) . '</p>'
            . '<p>Заключение:</p><div class="opinion">' . $body . '</div>'
            . '<table class="signoff"><tr><td><div class="value">' . $escape($data['expertPosition']) . '</div></td>'
            . '<td class="signature"><div class="value">' . ($signature === null ? '&#160;' : '<img alt="Подпись" src="' . $signature . '">') . '</div></td>'
            . '<td><div class="value">' . $escape($data['expertName']) . '</div></td></tr>'
            . '<tr><td class="label">Должность</td><td class="label">Подпись</td><td class="label">ФИО</td></tr></table>'
            . '</body></html>';
    }
}
