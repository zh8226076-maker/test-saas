<?php

namespace App\Imports;

use App\Enums\BotBroadcast\BotBroadcastStatusEnum;
use App\Repositories\BotBroadcastRepository;
use App\Repositories\BotChannelRepository;
use App\Repositories\TagRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;

HeadingRowFormatter::default(HeadingRowFormatter::FORMATTER_NONE);

class BroadcastImport implements ToCollection
{
    protected BotBroadcastRepository $botBroadcastRepository;
    protected BotChannelRepository $botChannelRepository;
    protected TagRepository $tagRepository;
    protected array $errors = [];
    protected int $successCount = 0;
    protected int $failedCount = 0;

    public function __construct()
    {
        $this->botBroadcastRepository = app(BotBroadcastRepository::class);
        $this->botChannelRepository = app(BotChannelRepository::class);
        $this->tagRepository = app(TagRepository::class);
    }

    /**
     * @param Collection $rows
     */
    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 1; // Excel 行號從 1 開始

            // 跳過空行
            if ($row->filter()->isEmpty()) {
                continue;
            }

            // 檢查是否為說明行（包含「必填」）
            $firstCell = strtolower($row->first() ?? '');
            if (str_contains($firstCell, '必填')) {
                continue;
            }

            // 檢查是否為標題列（包含「推播名稱」）
            $rowString = strtolower($row->implode(''));
            if (str_contains($rowString, '推播名稱')) {
                continue;
            }

            try {
                $this->processRow($row, $rowNumber);
            } catch (\Exception $e) {
                $this->failedCount++;
                $this->errors[] = [
                    'line' => $rowNumber,
                    'message' => $e->getMessage(),
                    'data' => [
                        '推播名稱' => $this->getValue($row, 0) ?? '(空)',
                        '發送平台' => $this->getValue($row, 1) ?? '(空)',
                        '標籤名稱' => $this->getValue($row, 2) ?? '(空)',
                    ],
                ];
            }
        }
    }

    /**
     * 處理單行資料
     */
    protected function processRow(Collection $row, int $rowNumber): void
    {
        // 檢查欄位數量
        if ($row->count() < 7) {
            throw new \Exception("欄位數量不足，應有 7 個欄位，目前只有 {$row->count()} 個。請確認 Excel 格式是否正確");
        }

        // 解析 Excel 資料
        // 格式：推播名稱,發送平台(多個用空格或逗號分隔，可用名稱或ID),標籤名稱(多個用空格或逗號分隔，可選，可用名稱或ID),手機號碼(可選),電子郵件(可選),發送時間(立即發送留空，格式：YYYY-MM-DD HH:mm),訊息內容
        $name = trim($this->getValue($row, 0) ?? '');
        $platformInput = trim($this->getValue($row, 1) ?? '');
        $tagInput = trim($this->getValue($row, 2) ?? '');
        $phoneNumber = trim($this->getValue($row, 3) ?? '');
        $email = trim($this->getValue($row, 4) ?? '');
        $scheduledAt = trim($this->getValue($row, 5) ?? '');
        $messageText = trim($this->getValue($row, 6) ?? '');

        // 處理訊息內容中的佔位符替換（例如 {{H}}, {{I}}, {{J}} 等）
        $messageText = $this->replacePlaceholders($messageText, $row);

        // 解析平台（多個用空格或逗號分隔）
        $platformInputs = array_filter(array_map('trim', preg_split('/[\s,]+/', $platformInput)));

        // 解析標籤（多個用空格或逗號分隔）
        $tagInputs = !empty($tagInput) ? array_filter(array_map('trim', preg_split('/[\s,]+/', $tagInput))) : [];

        // 驗證必填欄位（提供更詳細的錯誤訊息）
        if (empty($name)) {
            throw new \Exception('推播名稱不能為空（第 1 欄）');
        }
        if (empty($platformInput)) {
            throw new \Exception('發送平台不能為空（第 2 欄）。請填入平台名稱或 ID，多個平台請用空格或逗號分隔');
        }
        if (empty($platformInputs)) {
            throw new \Exception('發送平台格式錯誤（第 2 欄）。請確認平台名稱或 ID 是否正確');
        }
        if (empty($messageText)) {
            throw new \Exception('訊息內容不能為空（第 7 欄）');
        }

        // 將平台名稱/ID 轉換為平台 ID
        $platformIds = [];
        $notFoundPlatforms = [];
        foreach ($platformInputs as $platformInputItem) {
            // 先嘗試作為 ID 查找
            $channel = $this->botChannelRepository->find($platformInputItem);

            // 如果找不到，嘗試作為名稱查找
            if (!$channel) {
                $channel = $this->botChannelRepository->where('name', $platformInputItem)->first();
            }

            if (!$channel) {
                $notFoundPlatforms[] = $platformInputItem;
                continue;
            }

            $platformIds[] = $channel->id;
        }

        if (!empty($notFoundPlatforms)) {
            $availableChannels = $this->botChannelRepository->get()->pluck('name', 'id')->toArray();
            $channelList = implode('、', array_slice($availableChannels, 0, 5));
            throw new \Exception("找不到以下平台：" . implode('、', $notFoundPlatforms) . "。可用平台：" . $channelList . (count($availableChannels) > 5 ? '...' : ''));
        }

        // 將標籤名稱/ID 轉換為標籤 ID
        $tagIds = [];
        $notFoundTags = [];
        foreach ($tagInputs as $tagInputItem) {
            // 先嘗試作為 ID 查找
            $tag = $this->tagRepository->find($tagInputItem);

            // 如果找不到，嘗試作為名稱查找（支援多語言）
            if (!$tag) {
                // 查詢 JSON 欄位中的名稱（支援 zh_TW 和 en）
                $tag = $this->tagRepository
                    ->where(function ($query) use ($tagInputItem) {
                        $query->whereJsonContains('name->zh_TW', $tagInputItem)
                            ->orWhereJsonContains('name->en', $tagInputItem)
                            ->orWhere('name', 'like', "%{$tagInputItem}%");
                    })
                    ->first();
            }

            if (!$tag) {
                $notFoundTags[] = $tagInputItem;
                continue;
            }

            $tagIds[] = $tag->id;
        }

        if (!empty($notFoundTags)) {
            throw new \Exception("找不到以下標籤（第 3 欄）：" . implode('、', $notFoundTags) . "。請確認標籤名稱或 ID 是否正確，或下載 ID 對照表查看可用標籤");
        }

        // 建立 criteria
        $criteria = [];
        if (!empty($tagIds)) {
            $criteria[] = [
                'key' => 'tag',
                'value' => $tagIds,
            ];
        }
        if (!empty($phoneNumber)) {
            $criteria[] = [
                'key' => 'userMetas',
                'value' => 'phone_number',
                'phone_number' => $phoneNumber,
            ];
        }
        if (!empty($email)) {
            $criteria[] = [
                'key' => 'userMetas',
                'value' => 'email',
                'email' => $email,
            ];
        }

        // 如果沒有任何條件，使用預設條件
        if (empty($criteria)) {
            $criteria = [['key' => 'tag', 'value' => []]];
        }

        // 處理發送時間
        $scheduledAtValue = null;
        if (!empty($scheduledAt)) {
            try {
                $scheduledAtValue = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $scheduledAt);
                if ($scheduledAtValue->isPast()) {
                    throw new \Exception('發送時間不能是過去時間');
                }
            } catch (\Exception $e) {
                throw new \Exception('發送時間格式錯誤，應為 YYYY-MM-DD HH:mm');
            }
        }

        DB::beginTransaction();
        try {
            // 建立推播
            $record = $this->botBroadcastRepository->create([
                'name' => $name,
                'platform' => array_values($platformIds),
                'criteria' => $criteria,
                'scheduled_at' => $scheduledAtValue,
                'status' => $scheduledAtValue === null ? BotBroadcastStatusEnum::進行中 : BotBroadcastStatusEnum::已排定,
            ]);

            // 建立訊息模組
            $this->botBroadcastRepository->proccesRelationWithRequest($record->eventMessages(), [[
                'type' => 'text',
                'value' => ['text' => $messageText],
                'sort_order' => 0,
            ]]);

            DB::commit();
            $this->successCount++;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 獲取欄位值
     */
    protected function getValue(Collection $row, int $index): ?string
    {
        $value = $row->get($index);
        return $value !== null && $value !== '' ? (string) trim($value) : null;
    }

    /**
     * 將 Excel 欄位字母轉換為數字索引
     * 例如：A=0, B=1, ..., H=7, I=8, J=9, K=10, L=11, M=12, N=13, ...
     */
    protected function columnLetterToIndex(string $letter): int
    {
        $letter = strtoupper(trim($letter));
        $index = 0;
        $length = strlen($letter);

        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($letter[$i]) - ord('A') + 1);
        }

        return $index - 1; // 轉換為 0-based 索引
    }

    /**
     * 替換訊息內容中的佔位符
     * 支援格式：{{A}}, {{B}}, {{H}}, {{I}}, {{J}}, {{K}}, {{L}}, {{N}} 等
     * 佔位符會替換為對應 Excel 欄位的值
     */
    protected function replacePlaceholders(string $messageText, Collection $row): string
    {
        // 使用正則表達式找出所有 {{字母}} 格式的佔位符
        return preg_replace_callback('/\{\{([A-Z]+)\}\}/i', function ($matches) use ($row) {
            $columnLetter = strtoupper($matches[1]);
            $columnIndex = $this->columnLetterToIndex($columnLetter);

            // 獲取對應欄位的值
            $value = $this->getValue($row, $columnIndex);

            // 如果欄位值為空，保留原始佔位符或替換為空字串
            return $value ?? '';
        }, $messageText);
    }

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
     * 獲取失敗數量
     */
    public function getFailedCount(): int
    {
        return $this->failedCount;
    }
}

