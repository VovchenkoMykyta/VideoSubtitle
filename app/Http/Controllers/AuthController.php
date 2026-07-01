<?php

namespace App\Http\Controllers;

use App\Models\User;
use Faker\Factory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function registerAnon(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $faker = Factory::create();
            $data = $request->validate([
                'name' => 'sometimes|max:255',
                'email' => 'sometimes',
                'password' => 'sometimes|min:6',
                'ip_address' => 'required',
            ]);
            $defaultData = [
                'name' => $faker->unique()->name,
                'email' => $faker->unique()->safeEmail,
                'password' => bcrypt($faker->unique()->password),
                'ip_address' => $data['ip_address'],
            ];

            $user = User::create($defaultData);

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json(['access_token' => $token, 'token_type' => 'Bearer', 'status' => true], 201);
        }catch (ValidationException $exception){
            return response()->json(['errors' => $exception->errors(), 'status' => false], 422);
        }catch (QueryException $exception){
            if ($exception->errorInfo[1] == 1062) {
                return response()->json(['errors' => 'Duplicate entry for ip_address', 'status' => false], 409);
            }
            return response()->json(['errors' => $exception->getMessage(), 'status' => false], 422);
        }
    }

    public function getAnonUser(Request $request): \Illuminate\Http\JsonResponse
    {
        try{
            $data = $request->validate([
                'ip_address' => 'required',
            ]);
            $user = User::where('ip_address', $data['ip_address'])->first();

            if (!$user) {
                return response()->json(['message' => 'User not found', 'status' => false], 404);
            }

            return response()->json(['user_id' => $user->id, 'status' => true], 201);
        }catch (ValidationException $exception){
            return response()->json(['errors' => $exception->errors(), 'status' => false], 422);
        }
    }

    public function loginAnon(Request $request): \Illuminate\Http\JsonResponse
    {
        try{
            $data = $request->validate([
                'id' => 'required',
                'ip_address' => 'required|ip',
            ]);

            $user = User::where('id', $data['id'])->where('ip_address', $data['ip_address'])->first();

            if (!$user) {
                return response()->json(['message' => 'User not found', 'status' => false], 404);
            }

            Auth::login($user);
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json(['access_token' => $token, 'token_type' => 'Bearer', 'status' => true], 201);
        }catch (ValidationException $exception){
            return response()->json(['errors' => $exception->errors(), 'status' => false], 422);
        }
    }
    public function userUpdateAnon(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = Auth::user();

            $validatedData = $request->validate([
                'name' => 'sometimes|max:255',
                'email' => 'sometimes|email|unique:users,email,' . $user->id,
                'password' => 'sometimes|min:6|confirmed',
            ]);

            if (isset($validatedData['name'])) {
                $user->name = $validatedData['name'];
            }

            if (isset($validatedData['email'])) {
                $user->email = $validatedData['email'];
            }

            if (isset($validatedData['password'])) {
                $user->password = Hash::make($validatedData['password']);
            }

            $user->save();

            return response()->json(['message' => 'User updated successfully', 'user' => $user, 'status' => true], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors(),
                'message' => 'Validation failed',
                'status' => false
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update user',
                'error' => $e->getMessage(),
                'status' => false
            ], 500);
        }

    }
    public function register(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'name' => 'required|max:255',
                'email' => 'required|email|unique:users',
                'password' => 'required|min:6|confirmed',
            ]);

            $user = User::create([
                'name' => $validatedData['name'],
                'email' => $validatedData['email'],
                'password' => Hash::make($validatedData['password']),
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json(['access_token' => $token, 'token_type' => 'Bearer', 'status' => true], 201);

        } catch (ValidationException $e) {
            if ($e->validator->errors()->has('email')) {
                return response()->json(['errors' => [
                    'User already registered with this email'
                ], 'status' => false], 409);
            }

            return response()->json(['errors' => $e->errors(), 'status' => false], 422);
        }
    }

    public function login(Request $request): \Illuminate\Http\JsonResponse
    {
        $credentials = $request->only('email', 'password');

        if (!Auth::attempt($credentials, true)) {
            return response()->json(['message' => 'Invalid credentials', 'status' => false], 401);
        }

        $user = Auth::user();
        Auth::login($user, true);
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['access_token' => $token, 'token_type' => 'Bearer', 'status' => true]);
    }

    public function checkAuth(Request $request): \Illuminate\Http\JsonResponse
    {
        if (Auth::check()) {
            return response()->json([
                'authenticated' => true,
                'status' => true,
                'user' => Auth::user(),
            ]);
        }

        return response()->json(['authenticated' => false, 'status' => false], 401);
    }

    public function logout(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json(['message' => 'User not authenticated', 'status' => false], 401);
            }

            $user->tokens()->where('id', $user->currentAccessToken()->id)->delete();

            return response()->json(['message' => 'Successfully logged out', 'status' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to logout',
                'error' => $e->getMessage(),
                'status' => false
            ], 500);
        }
    }

    public function userUpdate(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = Auth::user();

            $validatedData = $request->validate([
                'name' => 'sometimes|max:255',
                'email' => 'sometimes|email|unique:users,email,' . $user->id,
                'password' => 'sometimes|min:6|confirmed',
            ]);

            if (isset($validatedData['name'])) {
                $user->name = $validatedData['name'];
            }

            if (isset($validatedData['email'])) {
                $user->email = $validatedData['email'];
            }

            if (isset($validatedData['password'])) {
                $user->password = Hash::make($validatedData['password']);
            }

            $user->save();

            return response()->json(['message' => 'User updated successfully', 'user' => $user, 'status' => true], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors(),
                'message' => 'Validation failed',
                'status' => false
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update user',
                'error' => $e->getMessage(),
                'status' => false
            ], 500);
        }
    }

    public function deleteUser(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json(['message' => 'User not authenticated', 'status' => false], 401);
            }

            $user->tokens()->delete();

            $user->delete();

            return response()->json(['message' => 'User deleted successfully', 'status' => true], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete user',
                'error' => $e->getMessage(),
                'status' => false
            ], 500);
        }
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    public function handleGoogleCallback(): \Illuminate\Http\JsonResponse
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            $user = User::where('email', $googleUser->getEmail())->first();

            if (!$user) {
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'password' => Hash::make(uniqid()),
                ]);
            }

            Auth::login($user, true);

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $user,
                'status' => true
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Something went wrong during authentication', 'status' => false], 500);
        }
    }

}
