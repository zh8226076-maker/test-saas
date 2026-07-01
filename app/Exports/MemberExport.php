<?php

namespace App\Exports;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Models\BotMember;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class MemberExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths
{
    protected Collection $members;
    protected array $metaKeys = [];

    public function __construct(Collection $members)
    {
        $this->members = $members;
        $this->collectMetaKeys();
    }

    /**
     * 收集開放的 meta 欄位
     */
    protected function collectMetaKeys(): void
    {
        $publicOptions = BotMemberMetaKeyEnum::publicOptions();
        foreach ($publicOptions as $option) {
            $this->metaKeys[] = $option['value'];
        }
    }

    /**
     * @return Collection
     */
    public function collection()
    {
        return $this->members;
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        $headers = [
            'ID',
            '平台',
            '渠道名稱',
            '帳號名稱',
            '狀態',
            '加入時間',
        ];

        // 添加開放的 meta 欄位標題
        $publicOptions = BotMemberMetaKeyEnum::publicOptions();
        foreach ($publicOptions as $option) {
            $headers[] = $option['label'];
        }

        return $headers;
    }

    /**
     * @param BotMember $member
     * @return array
     */
    public function map($member): array
    {
        $meta = $member->getMeta();

        $row = [
            $member->id,
            $member->channel?->platform?->value ?? '',
            $member->channel?->name ?? '',
            $member->name ?? '',
            $member->status?->value ?? '',
            $member->created_at ? $member->created_at->format('Y-m-d H:i:s') : '',
        ];

        // 添加開放的 meta 欄位值
        foreach ($this->metaKeys as $metaKey) {
            $row[] = $meta->get($metaKey, '');
        }

        return $row;
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E0E0E0'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    /**
     * @return array
     */
    public function columnWidths(): array
    {
        $widths = [
            'A' => 25,  // ID
            'B' => 15,  // 平台
            'C' => 20,  // 渠道名稱
            'D' => 20,  // 帳號名稱
            'E' => 15,  // 狀態
            'F' => 20,  // 加入時間
        ];

        // 為 meta 欄位設定寬度（從 G 開始）
        $baseColumn = 5; // F 是第 6 欄（0-based: A=0, B=1, ..., F=5）
        foreach ($this->metaKeys as $index => $metaKey) {
            $columnIndex = $baseColumn + $index + 1; // +1 因為從 G 開始
            $column = $this->getColumnLetter($columnIndex);
            $widths[$column] = 25;
        }

        return $widths;
    }

    /**
     * 將數字轉換為 Excel 欄位字母（A-Z, AA-ZZ, ...）
     */
    private function getColumnLetter(int $columnIndex): string
    {
        $letter = '';
        while ($columnIndex >= 0) {
            $letter = chr(65 + ($columnIndex % 26)) . $letter;
            $columnIndex = intval($columnIndex / 26) - 1;
        }
        return $letter;
    }

}

