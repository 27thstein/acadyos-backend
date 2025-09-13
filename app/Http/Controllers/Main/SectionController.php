<?php

namespace App\Http\Controllers\Main;

use App\Http\Controllers\Controller;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\Section\SectionStoreRequest;
use App\Http\Requests\Section\SectionUpdateRequest;
use Illuminate\Support\Str;

class SectionController extends Controller
{
    public function index(): JsonResponse
    {
        $sections = Section::with(['school', 'classroom'])->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $sections
        ]);
    }

    public function store(SectionStoreRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $section = DB::transaction(function () use ($validated) {
            return Section::create(array_merge($validated, [
                'id' => Str::uuid(),
            ]));
        });

        return response()->json([
            'success' => true,
            'message' => 'Section created successfully',
            'data' => $section
        ], 201);
    }

    public function show(Section $section): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $section->load(['school', 'classroom'])
        ]);
    }

    public function update(SectionUpdateRequest $request, Section $section): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($section, $validated) {
            $section->update($validated);
        });

        return response()->json([
            'success' => true,
            'message' => 'Section updated successfully',
            'data' => $section->fresh()
        ]);
    }

    public function destroy(Section $section): JsonResponse
    {
        $section->delete();

        return response()->json([
            'success' => true,
            'message' => 'Section deleted successfully'
        ]);
    }
}