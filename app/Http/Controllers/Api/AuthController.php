<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'email'     => 'required|email|unique:users',
            'password'  => 'required|min:8',
            'name'      => 'required|string',
            'username'  => 'nullable|unique:users|alpha_dash',
            'phone'     => 'nullable|string',
            'gender'    => 'nullable|string',
            'birthdate' => 'nullable|date',
        ]);

        $user = User::create([
            'name'       => $request->name,
            'email'      => $request->email,
            'username'   => $request->username ?? explode('@', $request->email)[0] . rand(100, 999),
            'password'   => Hash::make($request->password),
            'role'       => 'student',
            'phone'      => $request->phone,
            'gender'     => $request->gender,
            'birth_date' => $request->birthdate,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'data'    => $user,
            'token'   => $token
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'login'    => 'required',
            'password' => 'required'
        ]);

        $loginType = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (!Auth::attempt([$loginType => $request->login, 'password' => $request->password])) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user  = Auth::user();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message'            => 'Logged in successfully',
            'data'               => $user,
            'token'              => $token,
            'is_profile_complete' => !is_null($user->birth_date),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }

    public function socialRedirect($provider)
    {
        return response()->json([
            'url' => Socialite::driver($provider)->stateless()->redirect()->getTargetUrl()
        ]);
    }

    public function socialCallback($provider)
    {
        try {
            $socialUser = Socialite::driver($provider)->stateless()->user();

            $user = User::updateOrCreate([
                'email' => $socialUser->getEmail(),
            ], [
                'name'       => $socialUser->getName(),
                'avatar_url' => $socialUser->getAvatar(),
                'password'   => Hash::make(\Str::random(16)),
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Social login successful',
                'token'   => $token,
                'user'    => $user
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Social Auth Failed'], 400);
        }
    }
}