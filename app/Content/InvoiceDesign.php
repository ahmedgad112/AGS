<?php

namespace App\Content;

/**
 * The layout of a printed invoice: things placed freely on an A4 sheet. All words are plain text the
 * person can change; a name in braces, such as {amount}, is filled from the invoice it is shown for.
 */
class InvoiceDesign
{
    /** The sheet in CSS pixels, A4 at 96 dots per inch. */
    public const int WIDTH = 794;

    public const int HEIGHT = 1123;

    /** How the sheet is printed: as designed, black and white, or small (A5). */
    public const array STYLES = ['colorful', 'classic', 'compact'];

    public const array TYPES = ['text', 'box', 'line', 'logo', 'payments'];

    public const array FONTS = ['Cairo', 'Tajawal', 'Amiri', 'Inter', 'Tahoma', 'Arial', 'Times New Roman', 'Georgia', 'Courier New'];

    public const array ALIGNMENTS = ['right', 'center', 'left', 'justify'];

    /** What a brace name may stand for. */
    public const array VALUES = [
        'code', 'project', 'client', 'client_company', 'client_phone', 'client_email', 'amount', 'paid', 'remaining',
        'issued_on', 'due_on', 'notes', 'status', 'company', 'company_phone', 'company_email', 'company_address',
    ];

    /** @return array{elements: list<array<string, mixed>>} */
    public static function default(): array
    {
        $white = '#ffffff';
        $grey = '#71717a';

        return ['elements' => [
            self::box(32, 32, 730, 150, '#4f46e5'),
            ['type' => 'logo', 'x' => 648, 'y' => 62, 'w' => 90, 'h' => 90],
            self::text(360, 66, 270, '{company}', 22, $white, true),
            self::text(360, 104, 270, "{company_address}\n{company_phone}\n{company_email}", 12, $white),
            self::text(56, 62, 240, 'فاتورة', 30, $white, true, 'left'),
            self::text(56, 112, 260, "رقم: {code}\nالتاريخ: {issued_on}\nالاستحقاق: {due_on}", 13, $white, false, 'left'),
            self::text(432, 215, 330, 'فاتورة إلى', 12, $grey),
            self::text(432, 236, 330, '{client}', 18, '#18181b', true),
            self::text(432, 266, 330, "{client_company}\n{client_phone}\n{client_email}", 12, '#3f3f46'),
            ['type' => 'line', 'x' => 32, 'y' => 345, 'w' => 730, 'h' => 2, 'background' => '#4f46e5'],
            self::text(432, 318, 330, 'البيان', 14, '#18181b', true),
            self::text(32, 318, 200, 'المبلغ', 14, '#18181b', true, 'left'),
            self::text(262, 362, 500, "{project}\n{notes}", 14),
            self::text(32, 362, 200, '{amount}', 14, '#18181b', false, 'left'),
            ['type' => 'payments', 'x' => 32, 'y' => 470, 'w' => 730, 'h' => 200, 'font' => 'Cairo', 'size' => 13, 'color' => '#18181b',
                'title' => 'الدفعات', 'date_label' => 'التاريخ', 'method_label' => 'الطريقة', 'amount_label' => 'المبلغ'],
            self::box(32, 700, 230, 120, '#eef2ff'),
            [...self::text(48, 712, 200, 'الإجمالي:', 15, '#18181b', true), 'value' => 'amount'],
            [...self::text(48, 744, 200, 'المدفوع:', 15, '#18181b', true), 'value' => 'paid'],
            [...self::text(48, 776, 200, 'الباقي:', 15, '#18181b', true), 'value' => 'remaining'],
            self::text(132, 1040, 530, 'شكرًا لتعاملكم معنا', 14, $grey, false, 'center'),
        ]];
    }

    /** @return array<string, mixed> */
    private static function text(int $x, int $y, int $w, string $text, int $size, string $color = '#18181b', bool $bold = false, string $align = 'right'): array
    {
        return ['type' => 'text', 'x' => $x, 'y' => $y, 'w' => $w, 'text' => $text, 'font' => 'Cairo', 'size' => $size, 'color' => $color, 'bold' => $bold, 'italic' => false, 'align' => $align];
    }

    /** @return array<string, mixed> */
    private static function box(int $x, int $y, int $w, int $h, string $background): array
    {
        return ['type' => 'box', 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'background' => $background, 'radius' => 14];
    }
}
