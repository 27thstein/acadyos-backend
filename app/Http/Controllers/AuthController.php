<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\School;
use App\Models\User;
use App\Models\LoginActivity;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AuthController extends Controller
{
    // -----------------------------
    // Register a new School
    // -----------------------------
    public function registerSchool(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:50|unique:schools,domain',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:8|confirmed',
        ]);

        $school = School::create([
            'id' => Str::uuid(),
            'name' => $request->name,
            'domain' => $request->domain,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
        ]);

        $admin = User::create([
            'id' => Str::uuid(),
            'school_id' => $school->id,
            'name' => $request->admin_name,
            'email' => $request->admin_email,
            'password' => Hash::make($request->admin_password),
            'role' => 'admin',
        ]);

        $token = $admin->createToken('auth_token')->plainTextToken;

        // Log login activity
        LoginActivity::create([
            'id' => Str::uuid(),
            'school_id' => $school->id,
            'user_id' => $admin->id,
            'status' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'logged_in_at' => Carbon::now(),
        ]);

        return response()->json([
            'message' => 'School registered successfully.',
            'school' => $school,
            'admin' => $admin,
            'token' => $token
        ], 201);
    }

    // -----------------------------
    // Login (Any user)
    // -----------------------------
    public function login(Request $request)
    {
        $request->validate([
            'school_domain' => 'required|string|exists:schools,domain',
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $school = School::where('domain', $request->school_domain)->first();

        $user = User::where('school_id', $school->id)
                    ->where('email', $request->email)
                    ->first();

        $status = 'failed';

        if (! $user || ! Hash::check($request->password, $user->password)) {
            // Log failed attempt
            LoginActivity::create([
                'id' => Str::uuid(),
                'school_id' => $school->id,
                'user_id' => $user?->id ?? null,
                'status' => 'failed',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'logged_in_at' => Carbon::now(),
            ]);

            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $status = 'success';
        $token = $user->createToken('auth_token')->plainTextToken;

        // Log successful login
        LoginActivity::create([
            'id' => Str::uuid(),
            'school_id' => $school->id,
            'user_id' => $user->id,
            'status' => $status,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'logged_in_at' => Carbon::now(),
        ]);

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token
        ]);
    }

    // -----------------------------
    // Logout (Invalidate Token)
    // -----------------------------
    public function logout(Request $request)
    {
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

    // -----------------------------
    // Get current user
    // -----------------------------
    public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
