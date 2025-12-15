<?php

namespace App\Http\Controllers\Hospital;

use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class HospitalRequestsController extends Controller
{
    /**
     * عرض كل الطلبات الخاصة بالمستشفى
     */
    public function index()
    {
        $stats = [
            'critical' => BloodRequest::where('priority', 'critical')->count(),
            'pending' => BloodRequest::where('status', 'pending')->count(),
            'completed' => BloodRequest::where('status', 'completed')->count(),
        ];

        $hospital = auth()->user()->hospital;


        if (!$hospital) {
            abort(403, 'هذا الحساب غير مرتبط بأي مستشفى.');
        }

        $requests = BloodRequest::with(['requester'])
            ->where('hospital_id', $hospital->id)
            ->orderBy('created_at', 'DESC')
            ->get();


        return view('hospital.requests.index', compact('requests'));
    }


    /**
     * عرض تفاصيل الطلب داخل المودال
     */
    public function showJson($id)
    {
        $request = BloodRequest::with(['requester', 'hospital'])->findOrFail($id);
        return response()->json($request);
    }


    /**
     * تحديث حالة الطلب
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected,completed'
        ]);

        $bloodRequest = BloodRequest::with('requester')->findOrFail($id);

        // تحديث الحالة
        $bloodRequest->status = $request->status;
        $bloodRequest->save();

        /**
         * إذا تمت الموافقة → أرسل إشعار لكل المتبرعين المطابقين
         */
        if ($request->status === 'approved') {

            $donors = User::where('blood_type', $bloodRequest->blood_type)
                ->where('donation_eligibility', 1)
                ->where('role_id', 3)
                ->get();

            foreach ($donors as $donor) {
                Notification::create([
                    'user_id' => $donor->id,
                    'title' => "طلب تبرع بالدم",
                    'body' => "هناك حالة تحتاج فصيلة {$bloodRequest->blood_type}.  
                                   الرجاء مراجعة المستشفى: {$bloodRequest->hospital->name}",
                    'type' => 'blood_alert',
                ]);
            }
        }

        /**
         * إشعار لصاحب الطلب الأصلي
         */
        Notification::create([
            'user_id' => $bloodRequest->requester_id,
            'title' => "تحديث حالة طلب الدم",
            'body' => "تم تحديث حالة طلبك إلى: " . $request->status,
            'type' => 'blood_request',
        ]);

        return redirect()
            ->back()
            ->with('success', 'تم تحديث حالة الطلب بنجاح');
    }
}
