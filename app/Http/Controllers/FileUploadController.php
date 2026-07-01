<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Image\Enums\Fit;

class FileUploadController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        $attributes = $request->validate([
            'file'      => 'required',
            'folder'    => 'nullable',
        ]);

        if (!($file = $request->file('file')) instanceof \Illuminate\Http\UploadedFile) throw new \Exception('不是有效的檔案');

        $uploadPath = $attributes['folder'] ?? 'upload';

        if (!$success = \Illuminate\Support\Facades\Storage::cloud()->putFile($uploadPath, $file, ['visibility' => 'public'])) throw new \Exception('圖片上傳失敗');

        $url = \Illuminate\Support\Facades\Storage::cloud()->url($success);

        return ['location' => str_replace('\\', '/', $url)];
    }

    public function imagemap(Request $request)
    {
        $attributes = $request->validate([
            'file'      => 'required',
        ]);

        if (!($file = $request->file('file')) instanceof \Illuminate\Http\UploadedFile) throw new \Exception('不是有效的檔案');

        $sizes = [240, 300, 460, 700, 1040];

        $uploadPath = 'upload/imagemap/' . str()->random(40);

        foreach ($sizes as $size) {
            // 使用 spatie/image 調整圖片大小
            $base64 = \Spatie\Image\Image::load($file->getRealPath())->fit(Fit::Fill, $size, $size)->base64($file->getClientOriginalExtension(), false);

            // 上傳至 S3
            if (!\Illuminate\Support\Facades\Storage::cloud()->put("{$uploadPath}/{$size}", base64_decode($base64), ['visibility' => 'public'])) throw new \Exception("圖片上傳失敗: {$size}px");
        }

        $url = \Illuminate\Support\Facades\Storage::cloud()->url($uploadPath);

        return ['location' => str_replace('\\', '/', $url . '/1040'), 'base_url' => str_replace('\\', '/', $url)];
    }
}
