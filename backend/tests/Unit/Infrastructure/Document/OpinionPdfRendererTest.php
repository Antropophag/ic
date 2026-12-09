<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Document;

use App\Infrastructure\Document\OpinionPdfRenderer;
use PHPUnit\Framework\TestCase;

final class OpinionPdfRendererTest extends TestCase
{
    /** @return array{opinionNumber: int, requestDate: string, number: int, productName: string, manufacturer: string, supplier: string, expertName: string, expertPosition: string, body: string, date: string} */
    private function documentData(): array
    {
        return [
            'opinionNumber' => 1, 'requestDate' => '27.07.2026', 'number' => 42, 'productName' => '<b>Лифт</b>', 'manufacturer' => 'Завод',
            'supplier' => 'Поставщик', 'expertName' => 'Анна Смирнова',
            'expertPosition' => 'Эксперт', 'body' => '<script>alert(1)</script> Безопасное заключение',
            'date' => '28.07.2026',
        ];
    }

    public function testRendersStyledHtmlWithoutInterpretingUserMarkup(): void
    {
        $html = (new OpinionPdfRenderer())->renderHtml($this->documentData());
        $normalizedHtml = preg_replace('/\s+/', '', $html);

        self::assertNotNull($normalizedHtml);

        self::assertStringContainsString('Экспертное заключение № 1', $html);
        self::assertStringContainsString('№ заявки: 42', $html);
        self::assertStringContainsString('Дата формирования заявки: 27.07.2026', $html);
        self::assertStringContainsString('Наименование и тип:', $html);
        self::assertStringContainsString('Должность', $html);
        self::assertStringContainsString('Подпись', $html);
        self::assertStringContainsString('ФИО', $html);
        self::assertStringContainsString('&lt;b&gt;Лифт&lt;/b&gt;', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    public function testEmbedsSignatureAndRejectsExternalImageSources(): void
    {
        $data = $this->documentData();
        $data['signature'] = 'data:image/png;base64,iVBORw0KGgo=';
        self::assertStringContainsString('alt="Подпись" src="data:image/png;base64,iVBORw0KGgo="', (new OpinionPdfRenderer())->renderHtml($data));
        $data['signature'] = 'https://example.invalid/signature.png';
        $this->expectException(\InvalidArgumentException::class);
        (new OpinionPdfRenderer())->renderHtml($data);
    }

    public function testRendersPdf(): void
    {
        $result = (new OpinionPdfRenderer())->render($this->documentData());

        self::assertStringStartsWith('%PDF-', $result);
        self::assertGreaterThan(1000, strlen($result));
    }
}
