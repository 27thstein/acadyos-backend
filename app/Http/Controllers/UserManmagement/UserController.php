<?php

namespace App\Http\Controllers\UserManmagement;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserMgt\Staff\StaffRecordStoreRequest;
use App\Http\Requests\UserMgt\Student\ParentRecordStoreRequest;
use App\Http\Requests\UserMgt\Student\StudentRecordStoreRequest;
use App\Http\Requests\UserMgt\Teacher\TeacherRecordStoreRequest;
use App\Http\Requests\UserMgt\UserRequest;
use App\Http\Requests\UserMgt\UserStoreRequest;
use App\Http\Requests\UserMgt\UserUpdateRequest;
use App\Http\Resources\UserMgt\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

use function Pest\Laravel\json;

class UserController extends Controller
{
    //


    /**
     * List users (scoped to active school via global scope).
     */
    public function index(Request $request): JsonResponse
    {
        Log::info('users index api called, request: ' . json_encode($request->all()));
        $perPage = (int) $request->get('per_page', 15);
        $role = $request->get('role');   // pivot role in school_user
        $search = $request->get('q');    // optional search

        // Get school_id from request or fallback to session
        $schoolId = $request->get('school_id', session('current_school_id'));
        Log::info($schoolId);

        // Ensure the authenticated user belongs to this school
        $userSchoolIds = $request->user()->schools()->pluck('schools.id')->toArray();
        if (!in_array($schoolId, $userSchoolIds)) {
            return response()->json([
                'message' => 'Unauthorized school access.'
            ], 403);
        }

        $query = User::query()
            ->with([
                'schools' => function ($q) use ($schoolId) {
                    $q->where('schools.id', $schoolId);
                }
            ]);

        // Filter by pivot role
        if ($role) {
            $query->whereHas('schools', function ($q) use ($schoolId, $role) {
                $q->where('schools.id', $schoolId)
                    ->where('school_user.role', $role);
            });
        }

        // Optional search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('msisdn', 'like', "%{$search}%");
            });
        }

        // Cursor paginate for scalability
        $users = $query->orderByDesc('created_at')->cursorPaginate($perPage);

        return response()->json([
            'data' => UserResource::collection($users),
            'meta' => [
                'next_cursor' => $users->nextCursor()?->encode(),
                'prev_cursor' => $users->previousCursor()?->encode(),
            ],
        ]);
    }


    /**
     * Store a new user and attach to school with role.
     */
    public function store(UserRequest $request): JsonResponse
    {
        $request->headers->set('Accept', 'application/json');
        Log::info('user store endpoint called');
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $request) {
            // Base user

            $profileImageUrl = null;

            if ($request->hasFile('profile_image')) {
                $profileImageUrl = FileHelper::uploadFile(
                    $request->file('profile_image'),
                    'users/profile-images',
                    'public' //:TODO Change to 's3' when ready
                );
            }
            $user = User::create([
                'id' => Str::uuid(),
                'name' => $validated['name'],
                'email' => $validated['email'],
                'msisdn' => $validated['msisdn'],
                'role' => $validated['role'],
                'status' => $validated['status'],
                'nationality' => $validated['nationality'],
                'gender' => $validated['gender'],
                'dob' => $validated['dob'],
                'profile_image' => $profileImageUrl,
                'password' => Hash::make($validated['password']),
            ]);

            // Attach school + role
            $user->schools()->attach(
                $validated['school_id'],
                ['role' => $validated['role']]
            );
            Log::info("user attached to school");

            // Role-specific record creation
            switch ($validated['role']) {
                case 'student':
                    $studentData = app(StudentRecordStoreRequest::class)->validated();
                    Log::info(json_encode($studentData));
                    $user->studentRecord()->create($studentData);
                    break;

                case 'teacher':
                    $teacherData = app(TeacherRecordStoreRequest::class)->validated();
                    $user->teacherRecord()->create($teacherData);
                    break;

                case 'parent':
                    $parentData = app(ParentRecordStoreRequest::class)->validated();
                    $user->parentRecord()->create($parentData);
                    break;

                case 'staff':
                    $staffData = app(StaffRecordStoreRequest::class)->validated();
                    $user->staffRecord()->create($staffData);
                    break;
            }

            return $user->load(['schools', 'studentRecord', 'teacherRecord', 'parentRecord', 'staffRecord']);
            // return true;
        });

        return response()->json(new UserResource($user), 201);
    }

    /**
     * Show a single user (scoped to current school).
     */
    public function show(User $user): JsonResponse
    {
        $user->load([
            'schools' => function ($q) {
                $q->where('schools.id', session('current_school_id'));
            }
        ]);

        return response()->json(new UserResource($user));
    }

    /**
     * Update user details and pivot role.
     */
    public function update(UserUpdateRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $user) {
            if (isset($validated['name'])) {
                $user->name = $validated['name'];
            }

            if (isset($validated['email'])) {
                $user->email = $validated['email'];
            }

            if (isset($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();

            // Handle pivot role update
            if (isset($validated['school_id'], $validated['role'])) {
                $user->schools()->updateExistingPivot(
                    $validated['school_id'],
                    ['role' => $validated['role']]
                );
            }

            return $user->load('schools');
        });

        return response()->json(new UserResource($user));
    }

    /**
     * Delete user (detaches from school, then deletes).
     */
    public function destroy(User $user): JsonResponse
    {
        DB::transaction(function () use ($user) {
            $user->schools()->detach();
            $user->delete();
        });

        return response()->json(null, 204);
    }
}
