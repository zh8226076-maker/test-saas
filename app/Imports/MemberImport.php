<?php

namespace App\Imports;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Models\BotMember;
use App\Repositories\BotMemberRepository;
use App\Repositories\TeamUserRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;

HeadingRowFormatter::default(HeadingRowFormatter::FORMATTER_NONE);

class MemberImport implements ToCollection, WithHeadingRow
{
    protected BotMemberRepository $botMemberRepository;
    protected TeamUserRepository $teamUserRepository;
    protected array $errors = [];
    protected int $successCount = 0;
    protected int $errorCount = 0;

    public function __construct()
    {
        $this->botMemberRepository = app(BotMemberRepository::class);
        $this->teamUserRepository = app(TeamUserRepository::class);
    }

    /**
     * @param Collection $rows
     */
    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            try {
                $this->processRow($row, $index + 2); // +2 因為有標題行，且索引從 1 開始
            } catch (\Exception $e) {
                $this->errorCount++;
                $this->errors[] = [
                    'row' => $index + 2,
                    'message' => $e->getMessage(),
                ];
            }
        }
    }

    /**
     * 處理單行資料
     */
    protected function processRow(Collection $row, int $rowNumber): void
    {
        // 獲取 ID（必填）
        $id = $this->getValue($row, 'ID');
        if (empty($id)) {
            throw new \Exception('ID 欄位為必填');
        }

        // 查找會員
        $member = $this->botMemberRepository->find($id);
        if (!$member) {
            throw new \Exception("找不到 ID 為 {$id} 的會員");
        }

        DB::beginTransaction();
        try {
            // 更新基本欄位
            if ($this->hasValue($row, '帳號名稱') || $this->hasValue($row, 'name') || $this->hasValue($row, '帳號名稱')) {
                $name = $this->getValue($row, '帳號名稱') ?: $this->getValue($row, 'name');
                if ($name) {
                    $member->name = $name;
                }
            }

            if ($this->hasValue($row, '狀態') || $this->hasValue($row, 'status')) {
                $status = $this->getValue($row, '狀態') ?: $this->getValue($row, 'status');
                if ($status) {
                    $member->status = $status;
                }
            }

            // 更新開放的 meta 欄位
            $publicOptions = BotMemberMetaKeyEnum::publicOptions();
            foreach ($publicOptions as $option) {
                $label = $option['label'];
                $metaValue = $this->getValue($row, $label);

                if ($metaValue !== null) {
                    if ($metaValue === '') {
                        // 空值則清除該 meta
                        $member->unsetMeta($option['value']);
                    } else {
                        // 有值則設定該 meta
                        $member->setMeta($option['value'], $metaValue);
                    }
                }
            }

            $member->save();
            DB::commit();

            $this->successCount++;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 獲取欄位值（處理不同的欄位名稱格式）
     */
    protected function getValue(Collection $row, string $key): ?string
    {
        // 嘗試不同的欄位名稱格式
        $variations = [
            $key,
            str_replace('_', ' ', $key),
            str_replace(' ', '_', $key),
            strtolower($key),
            strtolower(str_replace('_', ' ', $key)),
        ];

        foreach ($variations as $variation) {
            if ($row->has($variation)) {
                $value = $row->get($variation);
                return $value !== null && $value !== '' ? (string) $value : null;
            }
        }

        return null;
    }

    /**
     * 檢查欄位是否有值
     */
    protected function hasValue(Collection $row, string $key): bool
    {
        $value = $this->getValue($row, $key);
        return $value !== null && $value !== '';
    }

    /**
     * 驗證規則
     */
    // public function rules(): array
    // {
    //     return [
    //         'id' => 'required',
    //     ];
    // }

    /**
     * 獲取錯誤訊息
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * 獲取成功數量
     */
    public function getSuccessCount(): int
    {
        return $this->successCount;
    }

    /**
     * 獲取錯誤數量
     */
    public function getErrorCount(): int
    {
        return $this->errorCount;
    }
}

