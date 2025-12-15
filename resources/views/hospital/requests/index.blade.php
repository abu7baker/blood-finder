@extends('hospital.layouts.hospital')

@section('title', 'طلبات الدم')

@section('content')
<main id="mainContent" class="main-content">
 <div class="content-wrapper">

        {{-- ========================= إحصائيات ========================= --}}
        <div class="row g-4 mb-4">

            <div class="col-md-4">
                <div class="stat-card shadow-sm">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted">الطلبات الحرجة</small>
                            <h3 class="fw-bold text-danger">{{ $stats['critical'] ?? 0 }}</h3>
                        </div>
                        <div class="stat-icon bg-danger">
                            <i class="fas fa-heart-pulse"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card shadow-sm">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted">قيد المراجعة</small>
                            <h3 class="fw-bold text-warning">{{ $stats['pending'] ?? 0 }}</h3>
                        </div>
                        <div class="stat-icon bg-warning">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card shadow-sm">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted">مكتملة</small>
                            <h3 class="fw-bold text-success">{{ $stats['completed'] ?? 0 }}</h3>
                        </div>
                        <div class="stat-icon bg-success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- ========================= جدول الطلبات ========================= --}}
        <div class="card custom-card shadow-sm">

            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="fw-bold">
                    <i class="fas fa-file-medical text-danger ms-2"></i>
                    طلبات الدم
                </h5>

                <form method="GET" class="d-flex gap-2">

                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all">كل الحالات</option>
                        <option value="pending">قيد المراجعة</option>
                        <option value="approved">مقبول</option>
                        <option value="rejected">مرفوض</option>
                        <option value="completed">مكتمل</option>
                    </select>

                    <select name="priority" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all">كل الأولويات</option>
                        <option value="normal">عادي</option>
                        <option value="urgent">عاجل</option>
                        <option value="critical">حرج</option>
                    </select>

                </form>
            </div>

            <div class="card-body">

                <div class="mb-3">
                    <input type="text" id="searchBox" class="form-control" placeholder="🔍 البحث عن طلب...">
                </div>

                <div class="table-responsive">
                    <table class="table data-table table-hover" id="requestsTable">

                        <thead>
                            <tr>
                                <th>#</th>
                                <th>المريض</th>
                                <th>الفصيلة</th>
                                <th>الوحدات</th>
                                <th>الأولوية</th>
                                <th>الحالة</th>
                                <th>تاريخ الطلب</th>
                                <th>إجراءات</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($requests as $req)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>

                                    <td class="fw-bold">{{ $req->patient_name }}</td>

                                    <td>
                                        <span class="badge bg-danger">{{ $req->blood_type }}</span>
                                    </td>

                                    <td>{{ $req->units_requested }}</td>

                                    <td>
                                        @if($req->priority == 'critical')
                                            <span class="badge bg-danger">حرج</span>
                                        @elseif($req->priority == 'urgent')
                                            <span class="badge bg-warning text-dark">عاجل</span>
                                        @else
                                            <span class="badge bg-secondary">عادي</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($req->status == 'pending')
                                            <span class="badge bg-warning text-dark">قيد المراجعة</span>
                                        @elseif($req->status == 'approved')
                                            <span class="badge bg-info text-dark">مقبول</span>
                                        @elseif($req->status == 'rejected')
                                            <span class="badge bg-danger">مرفوض</span>
                                        @else
                                            <span class="badge bg-success">مكتمل</span>
                                        @endif
                                    </td>

                                    <td>{{ $req->created_at->format('Y-m-d') }}</td>

                                    <td>
                                        <div class="btn-group btn-group-sm">

                                            {{-- تفاصيل --}}
                                            <button class="btn btn-outline-primary" onclick="viewRequest({{ $req->id }})">
                                                <i class="fas fa-eye"></i>
                                            </button>

                                            {{-- تحديث الحالة --}}
                                            <button class="btn btn-outline-warning"
                                                onclick="openStatusModal({{ $req->id }}, '{{ $req->status }}')">
                                                <i class="fas fa-sync"></i>
                                            </button>

                                        </div>
                                    </td>

                                </tr>
                            @endforeach
                        </tbody>

                    </table>
                </div>
            </div>
        </div>

        {{-- ========================= مودال التفاصيل ========================= --}}
        <div class="modal fade" id="viewModal">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content rounded-4 shadow">

                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">تفاصيل الطلب</h5>
                        <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="text-muted small">اسم المريض</label>
                                <div class="fw-bold" id="v_name"></div>
                            </div>

                            <div class="col-md-3">
                                <label class="text-muted small">العمر</label>
                                <div class="fw-bold" id="v_age"></div>
                            </div>

                            <div class="col-md-3">
                                <label class="text-muted small">الجنس</label>
                                <div class="fw-bold" id="v_gender"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">الفصيلة</label>
                                <div class="fw-bold" id="v_blood"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">الوحدات</label>
                                <div class="fw-bold" id="v_units"></div>
                            </div>

                            <div class="col-md-12">
                                <label class="text-muted small">التشخيص</label>
                                <div class="fw-bold" id="v_diag"></div>
                            </div>

                            <div class="col-md-12">
                                <label class="text-muted small">ملاحظات</label>
                                <div class="fw-bold" id="v_notes"></div>
                            </div>

                        </div>

                    </div>

                </div>
            </div>
        </div>


        {{-- ========================= مودال تحديث الحالة ========================= --}}
        <div class="modal fade" id="statusModal">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <form method="POST" id="statusForm">
                        @csrf

                        <div class="modal-header bg-warning text-white">
                            <h5 class="modal-title">تحديث الحالة</h5>
                            <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>

                        <div class="modal-body">
                            <input type="hidden" name="id" id="status_id">

                            <label class="form-label">الحالة الجديدة</label>
                            <select name="status" id="status_select" class="form-select">
                                <option value="pending">قيد المراجعة</option>
                                <option value="approved">مقبول</option>
                                <option value="rejected">مرفوض</option>
                                <option value="completed">مكتمل</option>
                            </select>
                        </div>

                        <div class="modal-footer bg-light">
                            <button class="btn btn-warning text-white w-100">حفظ التحديث</button>
                        </div>

                    </form>

                </div>
            </div>
        </div>

    </div>
</main>
   

@endsection

@push('scripts')
    <script>

        // ========================= البحث داخل الجدول =========================
        document.getElementById("searchBox").addEventListener("keyup", function () {
            let term = this.value.toLowerCase();
            let rows = document.querySelectorAll("#requestsTable tbody tr");
            rows.forEach(r => {
                r.style.display = r.innerText.toLowerCase().includes(term) ? "" : "none";
            });
        });


        // ========================= عرض التفاصيل =========================
        function viewRequest(id) {
            fetch(`/hospital/requests/show/${id}`)
                .then(res => res.json())
                .then(req => {
                    document.getElementById("v_name").innerText = req.patient_name;
                    document.getElementById("v_age").innerText = req.patient_age;
                    document.getElementById("v_gender").innerText = req.patient_gender;
                    document.getElementById("v_blood").innerText = req.blood_type;
                    document.getElementById("v_units").innerText = req.units_requested;
                    document.getElementById("v_diag").innerText = req.diagnosis ?? "—";
                    document.getElementById("v_notes").innerText = req.notes ?? "لا توجد ملاحظات";

                    new bootstrap.Modal(document.getElementById("viewModal")).show();
                });
        }


        // ========================= فتح مودال تعديل الحالة =========================
        function openStatusModal(id, currentStatus) {
            document.getElementById("status_id").value = id;
            document.getElementById("status_select").value = currentStatus;

            // اجعل الفورم يرسل للـ Route الصحيح
            document.getElementById("statusForm").action =
                `/hospital/requests/${id}/status`;

            new bootstrap.Modal(document.getElementById("statusModal")).show();
        }

    </script>
@endpush