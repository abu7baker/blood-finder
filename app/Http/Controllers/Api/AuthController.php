<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // ================================
    // 🔥 تسجيل مستخدم جديد
    // ================================
    public function register(Request $request)
{
    $data = $request->validate([
        'full_name' => 'required|string|max:255',
        'email'     => 'nullable|email|unique:users,email',
        'phone'     => 'required|string|max:20|unique:users,phone',
        'age'       => 'nullable|integer|min:18|max:70',
        'gender'    => 'nullable|in:male,female',
        'city'      => 'nullable|string|max:255',
        'blood_type'=> 'nullable|string|max:10',
        'chronic_disease'   => 'nullable|string|max:255',
        'emergency_phone'   => 'nullable|string|max:20',
        'password'  => 'required|string|min:6',
    ]);

    $data['password'] = Hash::make($data['password']);
    $data['role_id'] = 3;
    $data['is_verified'] = true;     // نخلي المستخدم مفعّل مباشرة
    $data['otp'] = null;

    // إنشاء المستخدم
    $user = User::create($data);

    // ⭐ توليد التوكن الجديد مباشرة
    $token = $user->createToken('auth')->plainTextToken;

    return response()->json([
        'success' => true,
        'message' => 'تم إنشاء الحساب بنجاح',
        'token'   => $token,      // ⭐ مهم جداً للفلاتر
        'user'    => $user        // ⭐ يرجّع البيانات مباشرة
    ]);
}


    // ================================
    // 🔥 تسجيل الدخول
    // ================================
    public function login(Request $request)
{
    $request->validate([
        'phone'    => 'required',
        'password' => 'required',
    ]);

    $user = User::where('phone', $request->phone)->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json([
            'status'  => false,
            'message' => 'رقم الهاتف أو كلمة المرور غير صحيحة',
        ], 401);
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'status'  => true,
        'message' => 'تم تسجيل الدخول بنجاح',
        'token'   => $token,
        'user'    => $user,
    ]);
}


    // ================================
    // 🔥 بيانات المستخدم
    // ================================
    public function me(Request $request)
    {
        return response()->json([
            'success' => true,
            'user'   => $request->user(),
        ]);
    }

    // ================================
    // 🔥 تسجيل الخروج
    // ================================
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الخروج بنجاح',
        ]);
    }

    // ================================
    // 🔥 التحقق من كود OTP
    // ================================
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required',
            'otp'   => 'required',
        ]);

        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'المستخدم غير موجود'
            ], 404);
        }

        if ($user->otp != $request->otp) {
            return response()->json([
                'success' => false,
                'message' => 'كود التحقق غير صحيح'
            ], 400);
        }

        // تفعيل الحساب
        $user->is_verified = true;
        $user->otp = null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'تم تفعيل الحساب بنجاح'
        ], 200);
    }

   public function updateProfile(Request $request)
{
    $user = $request->user();

    $user->update([
        'full_name' => $request->full_name,
        'phone' => $request->phone,
        'email' => $request->email,
        'city' => $request->city,
        'blood_type' => $request->blood_type,
        'chronic_disease' => $request->chronic_disease,
        'emergency_phone' => $request->emergency_phone,
        'age' => $request->age,
    ]);

    return response()->json([
        'success' => true,
        'message' => "تم تحديث البيانات",
        'user' => $user
    ]);
}




 public function googleLogin(Request $request)
{
    $request->validate([
        'name'      => 'required|string',
        'email'     => 'required|email',
        'google_id' => 'required|string',
    ]);

    $user = User::where('email', $request->email)->first();

    if (!$user) {

        // مستخدم جديد
        $user = User::create([
            'full_name'   => $request->name,
            'email'       => $request->email,
            'google_id'   => $request->google_id,
            'phone'       => null,
            'password'    => bcrypt('google_' . rand(1000,9999)),
            'role_id'     => 3,
            'is_verified' => 1,
            'status'      => 'active',
        ]);

        $needsCompletion = true;  // ❗ يحتاج يكمل بياناته
    } 
    else {
        // مستخدم موجود
        $needsCompletion = $user->phone == null; // ❗ لو ما عنده هاتف → يحتاج إكمال

        if (!$user->google_id) {
            $user->update(['google_id' => $request->google_id]);
        }
    }

    $token = $user->createToken("auth_token")->plainTextToken;

    return response()->json([
        'success'          => true,
        'token'            => $token,
        'user'             => $user,
        'needs_completion' => $needsCompletion
    ]);
}




public function facebookLogin(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'name'  => 'required',
        'facebook_id' => 'required',
    ]);

    $user = User::where('email', $request->email)->first();

    if (!$user) {
        $user = User::create([
            'full_name' => $request->name,
            'email' => $request->email,
            'phone' => null,
            'password' => Hash::make('fb-login-'.$request->facebook_id),
            'role_id' => 3,
            'is_verified' => true,
        ]);
    }

    $token = $user->createToken("facebook")->plainTextToken;

    return response()->json([
        'status' => true,
        'message' => 'تم تسجيل الدخول عبر Facebook',
        'token' => $token,
        'user' => $user,
    ]);
}

}
