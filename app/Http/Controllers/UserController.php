<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function editProfileImage(Request $request)
    {
        $user = $request->user();

        return view('users.profile-image', compact('user'));
    }

    public function updateProfileImage(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'profile_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:6144',
        ]);

        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $user->profile_image = $request->file('profile_image')->store('users', 'public');
        $user->save();

        return redirect()
            ->route('profile.image.edit')
            ->with('success', 'Profile image updated successfully.');
    }

    public function index()
    {
        $users = User::all();
        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|in:admin,user',
            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'can_create_inventory_items' => 'nullable|boolean',
            'can_receive_supplier_deliveries' => 'nullable|boolean',
            'can_use_product_units' => 'nullable|boolean',
        ]);

        $profileImagePath = $request->hasFile('profile_image')
            ? $request->file('profile_image')->store('users', 'public')
            : null;

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'profile_image' => $profileImagePath,
            'can_create_inventory_items' => $request->boolean('can_create_inventory_items'),
            'can_receive_supplier_deliveries' => $request->boolean('can_receive_supplier_deliveries'),
            'can_use_product_units' => $request->boolean('can_use_product_units'),
        ]);

        return redirect()->route('users.index')->with('success', 'User created successfully');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:6|confirmed',
            'role' => 'required|in:admin,user',
            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'can_create_inventory_items' => 'nullable|boolean',
            'can_receive_supplier_deliveries' => 'nullable|boolean',
            'can_use_product_units' => 'nullable|boolean',
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->role = $request->role;
        $user->can_create_inventory_items = $request->boolean('can_create_inventory_items');
        $user->can_receive_supplier_deliveries = $request->boolean('can_receive_supplier_deliveries');
        $user->can_use_product_units = $request->boolean('can_use_product_units');

        if($request->password){
            $user->password = Hash::make($request->password);
        }

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $user->profile_image = $request->file('profile_image')->store('users', 'public');
        }

        $user->save();

        return redirect()->route('users.index')->with('success','User updated successfully');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $user->delete();

        return redirect()->route('users.index')->with('success','User deleted successfully');
    }
}
