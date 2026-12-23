<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\RfidCard;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RfidAttendanceController extends Controller
{
    // =====================================
    // REGISTRASI KARTU RFID
    // Khusus Admin
    // =====================================

    public function registerCard(Request $request): JsonResponse
    {
        $request->merge([
            'uid' => strtoupper(trim((string) $request->input('uid', '')))
        ]);

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'uid' => ['required', 'string', 'max:100', 'unique:rfid_cards,uid'],
            'card_name' => ['nullable', 'string', 'max:255'],
        ]);

        $employee = Employee::where('id', $validated['employee_id'])
            ->where('is_active', true)
            ->first();

        if (!$employee) {
            return response()->json([
                'message' => 'Karyawan tidak aktif atau tidak ditemukan.'
            ], 422);
        }

        $card = RfidCard::create([
            'employee_id' => $employee->id,
            'uid' => $validated['uid'],
            'card_name' => $validated['card_name'] ?? null,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Kartu RFID berhasil didaftarkan.',
            'data' => $card,
        ], 201);
    }


    // =====================================
    // TAP IN / ABSENSI MASUK
    // =====================================

    public function tapIn(Request $request): JsonResponse
    {
        if (!$this->authorizeRfidDevice($request)) {
            return response()->json([
                'message' => 'Unauthorized RFID device.'
            ], 401);
        }

        $request->merge([
            'uid' => strtoupper(trim((string) $request->input('uid', '')))
        ]);

        $validated = $request->validate([
            'uid' => ['required', 'string', 'max:100'],
        ]);

        $now = now('Asia/Jakarta');
        $date = $now->toDateString();

        $result = DB::transaction(function () use ($validated, $now, $date) {

            $card = RfidCard::where('uid', $validated['uid'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$card) {
                return [
                    'error' => 'Kartu RFID tidak terdaftar atau tidak aktif.',
                    'status' => 404,
                ];
            }

            $employee = Employee::where('id', $card->employee_id)
                ->where('is_active', true)
                ->first();

            if (!$employee) {
                return [
                    'error' => 'Karyawan tidak aktif.',
                    'status' => 403,
                ];
            }

            $existing = Attendance::where('employee_id', $employee->id)
                ->where('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [
                    'error' => 'Absensi hari ini sudah tercatat. Tap in tidak dapat diulang.',
                    'status' => 409,
                ];
            }

            $attendance = Attendance::create([
                'employee_id' => $employee->id,
                'attendance_date' => $date,
                'check_in_at' => $now,
                'check_out_at' => null,
            ]);

            return [
                'employee' => $employee,
                'attendance' => $attendance,
            ];
        });

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error']
            ], $result['status']);
        }

        return response()->json([
            'message' => 'Tap in berhasil.',
            'data' => [
                'employee_name' => $result['employee']->name,
                'employee_code' => $result['employee']->employee_code,
                'attendance_id' => $result['attendance']->id,
                'check_in_at' => $now->toDateTimeString(),
            ],
        ], 201);
    }


    // =====================================
    // TAP OUT / ABSENSI PULANG
    // =====================================

    public function tapOut(Request $request): JsonResponse
    {
        if (!$this->authorizeRfidDevice($request)) {
            return response()->json([
                'message' => 'Unauthorized RFID device.'
            ], 401);
        }

        $request->merge([
            'uid' => strtoupper(trim((string) $request->input('uid', '')))
        ]);

        $validated = $request->validate([
            'uid' => ['required', 'string', 'max:100'],
        ]);

        $now = now('Asia/Jakarta');
        $date = $now->toDateString();

        $result = DB::transaction(function () use ($validated, $now, $date) {

            $card = RfidCard::where('uid', $validated['uid'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$card) {
                return [
                    'error' => 'Kartu RFID tidak terdaftar atau tidak aktif.',
                    'status' => 404,
                ];
            }

            $employee = Employee::where('id', $card->employee_id)
                ->where('is_active', true)
                ->first();

            if (!$employee) {
                return [
                    'error' => 'Karyawan tidak aktif.',
                    'status' => 403,
                ];
            }

            $attendance = Attendance::where('employee_id', $employee->id)
                ->where('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            if (!$attendance) {
                return [
                    'error' => 'Belum ada data tap in hari ini.',
                    'status' => 409,
                ];
            }

            if ($attendance->check_out_at !== null) {
                return [
                    'error' => 'Karyawan sudah melakukan tap out.',
                    'status' => 409,
                ];
            }

            $attendance->update([
                'check_out_at' => $now,
            ]);

            return [
                'employee' => $employee,
                'attendance' => $attendance,
            ];
        });

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error']
            ], $result['status']);
        }

        return response()->json([
            'message' => 'Tap out berhasil.',
            'data' => [
                'employee_name' => $result['employee']->name,
                'employee_code' => $result['employee']->employee_code,
                'attendance_id' => $result['attendance']->id,
                'check_in_at' => $result['attendance']->check_in_at,
                'check_out_at' => $now->toDateTimeString(),
            ],
        ], 200);
    }


    // =====================================
    // VALIDASI AUTENTIKASI PERANGKAT RFID
    // =====================================

    private function authorizeRfidDevice(Request $request): bool
    {
        $expectedToken = (string) config('rfid.device_token');
        $providedToken = (string) $request->header('X-RFID-TOKEN', '');

        if ($expectedToken === '' || $providedToken === '') {
            return false;
        }

        return hash_equals($expectedToken, $providedToken);
    }
}
