<?php

namespace App\Http\Controllers;

use App\Models\Detection;
use App\Models\Camera;
use App\Models\PersonResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DetectionController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'camera_id' => 'required|integer|exists:cameras,id',
            'timestamp' => 'required|date',

            'person_count' => 'sometimes|integer|min:0',
            'helmet_count' => 'sometimes|integer|min:0',
            'vest_count' => 'sometimes|integer|min:0',
            'glove_count' => 'sometimes|integer|min:0',
            'eyeglasses_count' => 'sometimes|integer|min:0',

            'status' => 'required|string|in:SAFE,VIOLATION',
            'image_path' => 'nullable|string|max:2048',

            // Detail seluruh objek YOLO
            'details' => 'sometimes|array',
            'details.*.class_name' => 'required|in:person,helmet,vest,glove,eyeglasses',
            'details.*.confidence' => 'required|numeric|between:0,1',
            'details.*.x1' => 'nullable|numeric',
            'details.*.y1' => 'nullable|numeric',
            'details.*.x2' => 'nullable|numeric',
            'details.*.y2' => 'nullable|numeric',

            // Hasil pemeriksaan setiap person
            'person_results' => 'sometimes|array',
            'person_results.*.person_number' => 'required|integer|min:1',
            'person_results.*.status' => 'required|string|in:SAFE,VIOLATION',

            'person_results.*.detected_ppe' => 'present|array',
            'person_results.*.detected_ppe.*' => 'in:helmet,vest,glove,eyeglasses',

            'person_results.*.missing_ppe' => 'present|array',
            'person_results.*.missing_ppe.*' => 'in:helmet,vest,glove,eyeglasses',

            'person_results.*.x1' => 'required|numeric',
            'person_results.*.y1' => 'required|numeric',
            'person_results.*.x2' => 'required|numeric',
            'person_results.*.y2' => 'required|numeric',
        ]);

        $detection = DB::transaction(function () use ($validated) {
            $camera = Camera::where('id', $validated['camera_id'])
                ->where('is_active', 1)
                ->firstOrFail();

            $details = $validated['details'] ?? [];
            $personResults = $validated['person_results'] ?? [];

            $detection = Detection::create([
                'user_id' => $camera->user_id,
                'camera_id' => $camera->id,
                'timestamp' => $validated['timestamp'],
                'person_count' => $validated['person_count'] ?? 0,
                'helmet_count' => $validated['helmet_count'] ?? 0,
                'vest_count' => $validated['vest_count'] ?? 0,
                'glove_count' => $validated['glove_count'] ?? 0,
                'eyeglasses_count' => $validated['eyeglasses_count'] ?? 0,
                'status' => $validated['status'],
                'image_path' => $validated['image_path'] ?? null,
            ]);

            // Simpan detail objek YOLO
            if (!empty($details)) {
                $detection->details()->createMany($details);
            }

            // Simpan hasil pemeriksaan setiap person
            if (!empty($personResults)) {
                $detection->personResults()->createMany($personResults);
            }

            return $detection->load([
                'details',
                'personResults'
            ]);
        });

        return response()->json([
            'message' => 'Detection saved successfully',
            'data' => $detection,
        ], 201);
    }


    public function index(Request $request)
        {
            $query = Detection::with([
                'details',
                'personResults'
            ]);

            // User hanya dapat melihat data miliknya.
            // Admin dapat melihat seluruh data.
            if ($request->user()->role === 'user') {
                $query->where('user_id', $request->user()->id);
            }

            $detections = $query
                ->orderByDesc('timestamp')
                ->orderByDesc('id')
                ->paginate(20);

            return response()->json([
                'message' => 'Detection history retrieved successfully',
                'data' => $detections,
            ], 200);
        }


    public function summary(Request $request)
        {
            $detectionQuery = Detection::query();
            $personQuery = PersonResult::query();

            // Batasi data untuk User
            if ($request->user()->role === 'user') {

                $userId = $request->user()->id;

                $detectionQuery->where('user_id', $userId);

                $personQuery->whereHas('detection', function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                });
            }

            // Statistik deteksi
            $totalDetections = (clone $detectionQuery)->count();

            $safeDetections = (clone $detectionQuery)
                ->where('status', 'SAFE')
                ->count();

            $violationDetections = (clone $detectionQuery)
                ->where('status', 'VIOLATION')
                ->count();

            // Statistik pekerja
            $totalPersons = (clone $personQuery)->count();

            $safePersons = (clone $personQuery)
                ->where('status', 'SAFE')
                ->count();

            $violationPersons = (clone $personQuery)
                ->where('status', 'VIOLATION')
                ->count();

            return response()->json([
                'message' => 'Dashboard summary retrieved successfully',

                'data' => [
                    'detections' => [
                        'total' => $totalDetections,
                        'safe' => $safeDetections,
                        'violation' => $violationDetections,
                    ],

                    'person_results' => [
                        'total' => $totalPersons,
                        'safe' => $safePersons,
                        'violation' => $violationPersons,
                    ],
                ],
            ], 200);
        }
}
