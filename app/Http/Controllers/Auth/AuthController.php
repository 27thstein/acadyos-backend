<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\School;
use App\Models\User;
use App\Models\LoginActivity;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // -----------------------------
    // Register a new School
    // -----------------------------
    public function registerSchool(Request $request)
    {
        $request->headers->set('Accept', 'application/json');

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'subdomain' => 'required|string|max:50|unique:schools,subdomain',
                'email' => 'nullable|email|max:255',
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:255',
                'admin_name' => 'required|string|max:255',
                'admin_email' => 'required|email|unique:users,email',
                'admin_password' => 'required|string|min:8|confirmed',
                'msisdn' => 'required|string|max:10',
            ]);

            DB::beginTransaction();

            // Create school
            $school = School::create([
                'id' => Str::uuid(),
                'name' => $validated['name'],
                'subdomain' => $validated['subdomain'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
            ]);

            $msisdn = $request->msisdn;

            // Append 233 to msisdn
            if (!Str::startsWith($msisdn, "233")) {
                $msisdn = "233" . substr($msisdn, 1);
            }

            // Create admin user
            $admin = User::create([
                'id' => Str::uuid(),
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'msisdn' => $msisdn,
                'status' => 'active',
                'password' => Hash::make($validated['admin_password']),
                'role' => 'admin',
            ]);

            $school->users()->attach($admin->id, [
                'role' => 'admin',
                'id' => Str::uuid()
            ]);

            // Send email verification notification
            $admin->sendEmailVerificationNotification();

            DB::commit();

            // Create token for immediate login (optional)
            $token = $admin->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'School registered successfully. Please check your email to verify your account.',
                'school' => $school,
                'admin' => $admin,
                'token' => $token,
                'requires_verification' => true
            ], 201);

        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Registration failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * Verify email endpoint
     */
    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return response()->json([
                'message' => 'Invalid verification link'
            ], 400);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email already verified'
            ], 200);
        }

        $user->markEmailAsVerified();

        return response()->json([
            'message' => 'Email verified successfully'
        ], 200);
    }

    /**
     * Resend verification email
     */
    public function resendVerificationEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email already verified'
            ], 400);
        }

        $user->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'Verification email sent successfully'
        ], 200);
    }


    public function me(Request $request)
    {
        Log::info('Me endpoint called', ['user_id' => $request->user()->id]);

        $user = $request->user()->makeHidden(['password', 'remember_token']);

        // Fetch selected school
        $selectedSchool = $this->getUserSchools($request->user())->first();

        return response()->json([
            'user' => $user,
            'school' => $selectedSchool,
            'schools' => $this->getUserSchools($request->user()),
            'requires_verification' => !$request->user()->hasVerifiedEmail(),
            'requires_school_selection' => $this->getUserSchools($request->user())->count() > 1
        ]);
    }


    // -----------------------------
    // Login (Any user)
    // -----------------------------
    /**
     * Get CSRF cookie for Sanctum with tenant awareness
     */
    public function getCsrfToken(Request $request)
    {
        $subdomain = $this->getSubdomainFromRequest($request);

        // For database sessions, ensure session is started with proper domain
        if (config('session.driver') === 'database') {
            session()->start();
        }

        return response()->json([
            'message' => 'CSRF cookie set',
            'subdomain' => $subdomain,
            'session' => session()->getId()
        ]);
    }


    // public function login(Request $request)
    // {
    //     Log::info('Login api called');

    //     $validator = Validator::make($request->all(), [
    //         'email' => 'required|email',
    //         'password' => 'required|string',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'message' => 'Validation failed',
    //             'errors' => $validator->errors()
    //         ], 422);
    //     }

    //     $user = User::where('email', $request->email)->first();

    //     if (!$user) {
    //         // Log failed attempt
    //         Log::warning('Failed login attempt - user not found', [
    //             'email' => $request->email,
    //             'ip' => $request->ip()
    //         ]);

    //         return response()->json([
    //             'message' => 'Invalid credentials.'
    //         ], 401);
    //     }

    //     if (!Hash::check($request->password, $user->password)) {
    //         LoginActivity::create([
    //             'id' => Str::uuid(),
    //             'school_id' => $user->school_id,
    //             'user_id' => $user->id,
    //             'status' => 'failed',
    //             'ip_address' => $request->ip(),
    //             'user_agent' => $request->userAgent(),
    //         ]);

    //         return response()->json([
    //             'message' => 'Invalid credentials.'
    //         ], 401);
    //     }
    //      Log::info('Login successful!');

    //     if (method_exists($user, 'hasVerifiedEmail') && !$user->hasVerifiedEmail()) {
    //         return response()->json([
    //             'message' => 'Please verify your email address first.',
    //             'requires_verification' => true
    //         ], 403);
    //     }

    //     $token = $user->createToken(
    //         'auth_token',
    //         ['*'],
    //         now()->addWeek()
    //     )->plainTextToken;

    //     LoginActivity::create([
    //         'id' => Str::uuid(),
    //         'school_id' => $user->school_id,
    //         'user_id' => $user->id,
    //         'status' => 'success',
    //         'ip_address' => $request->ip(),
    //         'user_agent' => $request->userAgent(),
    //         'logged_in_at' => Carbon::now(),
    //     ]);

    //     return response()->json([
    //         'serviceToken' => $token,
    //         'user' => $user->makeHidden(['password', 'remember_token']),
    //         'requires_school_selection'=> $user->role === 'admin' ? false : true,
    //     ], 200);
    // }

    public function login(Request $request)
    {
        Log::info('Login api called');

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            Log::warning('Failed login attempt - user not found', [
                'email' => $request->email,
                'ip' => $request->ip()
            ]);

            return response()->json([
                'message' => 'Invalid credentials.'
            ], 401);
        }

        if (!Hash::check($request->password, $user->password)) {
            LoginActivity::create([
                'id' => Str::uuid(),
                'user_id' => $user->id,
                'status' => 'failed',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'message' => 'Invalid credentials.'
            ], 401);
        }



        // Email verification check - RETURN 200 WITH FLAG, NOT 403
        if (method_exists($user, 'hasVerifiedEmail') && !$user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Please verify your email address first.',
                'requires_verification' => true,
                'user' => $user->makeHidden(['password', 'remember_token'])
            ], 200); // ← Change from 403 to 200
        }

        // Check if user needs school selection (users linked to multiple schools)
        $userSchools = $this->getUserSchools($user); // You need to implement this

        if ($userSchools->count() > 1) {
            return response()->json([
                'requires_school_selection' => true,
                'user' => $user->makeHidden(['password', 'remember_token']),
                'schools' => $userSchools // ← Return actual schools array
            ], 200);
        }

        // Single school - direct login
        $school = $userSchools->first(); // Get the first (or only) school

        $token = $user->createToken(
            'auth_token',
            ['*'],
            now()->addWeek()
        )->plainTextToken;

        Log::info('Login successful!');

        LoginActivity::create([
            'id' => Str::uuid(),
            'user_id' => $user->id,
            'status' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'logged_in_at' => Carbon::now(),
        ]);

        return response()->json([
            'serviceToken' => $token,
            'user' => $user->makeHidden(['password', 'remember_token']),
            'school' => $school, // ← Add school object
            'requires_school_selection' => false
        ], 200);
    }

    // Add this method to your controller
    protected function getUserSchools($user)
    {
        // Get all schools the user belongs to with their roles
        return $user->schools()->get();
    }

    public function selectSchool(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'school_id' => 'required|uuid|exists:schools,id',
            'user_id' => 'required|uuid|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        // Verify user has access to this school
        $user = User::where('id', $request->user_id)
            ->where('school_id', $request->school_id)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'Access denied for this school'], 403);
        }

        // Generate token for the selected school
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'serviceToken' => $token,
            'user' => $user->makeHidden('password'),
            'school' => $user->school
        ], 200);
    }

    // -----------------------------
    // Logout (Invalidate Token)
    // -----------------------------
    public function logout(Request $request)
    {

        $request->headers->set('Accept', 'application/json');

        $user = $request->user();
        $school_id = $user->school_id;

        // Revoke current token only
        $request->user()->currentAccessToken()->delete();

        // Log logout
        LoginActivity::create([
            'id' => Str::uuid(),
            'school_id' => $school_id,
            'user_id' => $user->id,
            'status' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'logged_out_at' => Carbon::now(),
        ]);

        return response()->json(['message' => 'Logged out successfully']);
    }

    private function getSubdomainFromRequest(Request $request)
    {
        $host = $request->getHost();
        $parts = explode('.', $host);

        if (count($parts) >= 2 && $parts[1] === 'localhost') {
            return $parts[0];
        } elseif (count($parts) >= 3) {
            return $parts[0];
        }

        return null;
    }
}
