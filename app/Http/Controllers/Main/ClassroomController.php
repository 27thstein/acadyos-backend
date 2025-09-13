<?php

namespace App\Http\Controllers\Main;

use App\Http\Controllers\Controller;
use App\Http\Requests\Classroom\ClassroomStoreRequest;
use App\Http\Requests\Classroom\ClassroomUpdateRequest;
use App\Models\Classroom;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClassroomController extends Controller
{
    public function index(): JsonResponse
    {
        $classrooms = Classroom::with('school')->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $classrooms
        ]);
    }

    public function store(ClassroomStoreRequest $request): JsonResponse
    {
        $request->headers->set('Accept', 'application/json');
        $validated = $request->validated();

        $classroom = DB::transaction(function () use ($validated) {
            return Classroom::create(array_merge($validated, [
                'id' => Str::uuid(),
            ]));
        });

        return response()->json([
            'success' => true,
            'message' => 'Classroom created successfully',
            'data' => $classroom
        ], 201);
    }

    public function show(Classroom $classroom): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $classroom->load('school')
        ]);
    }

    public function update(ClassroomUpdateRequest $request, Classroom $classroom): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($classroom, $validated) {
            $classroom->update($validated);
        });

        return response()->json([
            'success' => true,
            'message' => 'Classroom updated successfully',
            'data' => $classroom->fresh()
        ]);
    }

    public function destroy(Classroom $classroom): JsonResponse
    {
        $classroom->delete();

        return response()->json([
            'success' => true,
            'message' => 'Classroom deleted successfully'
        ]);
    }
}
