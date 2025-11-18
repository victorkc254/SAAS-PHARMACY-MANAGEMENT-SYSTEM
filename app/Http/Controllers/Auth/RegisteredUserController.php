<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Core\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'company_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        // Create default branch
        $branch = Branch::create([
            'name' => $request->company_name,
            'code' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $request->company_name), 0, 6)) . rand(100, 999),
            'phone' => $request->phone,
            'email' => $request->email,
            'is_main' => true,
            'is_active' => true,
        ]);

        // Create owner user
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'branch_id' => $branch->id,
            'status' => 'active',
            'is_owner' => true,
        ]);

        // Assign owner role
        $user->assignRole('owner');

        Auth::login($user);

        return redirect(route('dashboard'));
    }
}
