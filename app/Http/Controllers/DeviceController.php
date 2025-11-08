<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Device;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class DeviceController extends Controller
{
    public function create(Request $req)
    {
        $mac = $req->mac;
        $email = $req->email;
        $ip = $req->ip();

        if (!$mac || !$email) {
            return response()->json(['error' => 'missing_fields'], 400);
        }

        // 1. Tạo hoặc tìm user
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => explode('@', $email)[0],
                'password' => Hash::make(Str::random(10)),
            ]
        );

        $user->refresh(); // đảm bảo có id

        // 2. Tạo hoặc cập nhật thiết bị
        $device = Device::updateOrCreate(
            ['mac' => $mac],
            [
                'user_id' => $user->id,
                'code' => strtoupper(Str::random(8)),
                'last_ip' => $ip,
            ]
        );

        // 3. Gửi mail thông báo
        Mail::raw(
            "Thiết bị mới của bạn đã được thêm vào hệ thống với mã: {$device->code}",
            fn($m) => $m->to($user->email)->subject('Thiết bị mới đã được thêm vào hệ thống')
        );

        return response()->json([
            'code' => $device->code,
            'user_email' => $user->email,
        ]);
    }

    public function update(Request $req)
    {
        $device = Device::where('code', $req->code)->first();
        if ($device) {
            $device->update([
                'mac' => $req->mac,
                'last_ip' => $req->ip()
            ]);
            return response()->json(['ok' => true]);
        }
        return response()->json(['ok' => false, 'error' => 'not_found']);
    }

    public function check(Request $req)
    {
        $code = $req->input('code');
        $device = Device::where('code', $code)->first();

        if ($device) {
            return response()->json([
                'valid' => true,
                'mac' => $device->mac,
                'ip' => $device->last_ip,
            ]);
        }

        return response()->json(['valid' => false]);
    }
}
