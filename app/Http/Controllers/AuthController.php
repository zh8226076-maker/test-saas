<?php

namespace App\Http\Controllers;

use App\Enums\PermissionNameEnum;
use App\Repositories\UserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Response;

class AuthController extends Controller
{
    public function __construct(protected UserRepository $userRepository) {}

    /**
     * 登入獲得 token
     *
     * @param  mixed $request
     * @return void
     */
    public function login(Request $request)
    {
        $attributes = $request->validate([
            'email'     => 'required|string|email|max:255',
            'password'  => 'required|string|min:6',
        ]);

        try {
            if (!$user = \App\Models\User::query()->where('email', $attributes['email'])->first()) throw new \Exception('帳號或密碼錯誤');

            if (!Hash::check($attributes['password'], $user?->password)) throw new \Exception('帳號或密碼錯誤');

            $data = [
                'user_data'     => $user->toArray(), // 用戶資料
                'access_token'  => $user->createToken('backend-token')->plainTextToken, // 產生 token
            ];

            return Response::make(['message' => '登入成功', 'data' => $data], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * 使用者資料
     *
     * @param  mixed $request
     * @return void
     */
    public function user(Request $request)
    {
        $attributes = $request->validate([
            //
        ]);

        try {
            // 預設給予的權限
            $permissions = ['read'];

            // 身分為管理員時，擁有所有權限
            if (\Illuminate\Support\Facades\Gate::check(PermissionNameEnum::所有權限->value)) {
                $permissions[] = 'manage';
            }

            $data = [
                'user'          => $request->user(),
                'permissions'   => $permissions ?? null,
            ];

            return Response::make(['message' => '獲取成功', 'data' => $data], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function permissions(Request $request)
    {
        $attributes = $request->validate([
            //
        ]);

        try {
            $data = PermissionNameEnum::getPermissioTree();

            return Response::make(['message' => '獲取成功', 'data' => $data], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function verify(Request $request)
    {
        $attributes = $request->validate([
            'token'         => 'required|exists:email_verifications,token',
            'username'      => 'required|string|max:20',
            'organization'  => 'required|string|max:20',
            'password'      => 'required|string|min:6',
        ], [
            'token.*'       => '驗證連結已失效',
        ]);

        try {
            $verification = \App\Models\EmailVerification::where('token', $request->token)->firstOrFail();

            $user = \App\Models\User::create([
                'name' => $attributes['username'],
                'email' => $verification->email,
                'password' => bcrypt($attributes['password']),
                'email_verified_at' => now(),
            ]);

            $role = app(\Spatie\Permission\PermissionRegistrar::class)->getRoleClass()::findOrCreate(PermissionNameEnum::getDefaultTenantRole(), '*');

            if ($role->wasRecentlyCreated) $role->syncPermissions(PermissionNameEnum::getDefaultTenantPermissions());

            $verification->delete();

            $data = [
                'user_data'     => $user->toArray(), // 用戶資料
                'access_token'  => $user->createToken('backend-token')->plainTextToken, // 產生 token
            ];

            return Response::make(['message' => '驗證成功', 'data' => $data], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function send(Request $request)
    {
        $attributes = $request->validate([
            'email'             => 'required|email|unique:users',
            'social_platform'   => 'nullable|string|in:facebook',
            'access_token'      => 'required_if:social_platform,facebook',
            'signed_request'    => 'required_if:social_platform,facebook',
        ], [
            'email.unique'      => '此信箱已被註冊',
            'email.required'    => '請輸入信箱',
            'email.email'       => '信箱格式錯誤',
        ]);

        try {
            if (isset($attributes['social_platform']) && $attributes['social_platform'] === 'facebook') {
                list($encoded_sig, $payload) = explode('.', $attributes['signed_request'], 2);

                $result = json_decode(base64_decode($payload), true);

                $response = Http::get('https://graph.facebook.com/me', [
                    'fields' => 'id,name,email',
                    'access_token' => $attributes['access_token'],
                ]);

                if ($response->json('id') !== $result['user_id']) throw new \Exception('Facebook 驗證失敗');

                if ($response->json('email') !== $request->email) throw new \Exception('Facebook 信箱與輸入信箱不符');
            }

            $token = str()->random(60);

            $record = \App\Models\EmailVerification::updateOrCreate([
                'email' => $request->email,
            ], [
                'token' => $token,
            ]);

            if (isset($attributes['social_platform'])) return Response::make(['message' => '進行帳號驗證', 'data' => $record->token], 200);

            \Illuminate\Support\Facades\Mail::to($request->email)->send(new \App\Mail\VerifyEmail($token));

            return Response::make(['message' => '驗證郵件已傳送，請檢查您的信箱'], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
