<?php

namespace App\Http\Controllers;

use App\Models\Penalty;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with(['roles', 'penalties'])->get();
        $roles = Role::all();

        return view('user.index', compact('users', 'roles'));
    }

    public function store(Request $request)
    {
        $this->save($request, new User);

        return redirect()->route('user.index')->with('success', 'User created successfully!');
    }

    public function update(Request $request, User $user)
    {
        $this->save($request, $user);

        return redirect()->route('user.index')->with('success', 'User updated successfully!');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return redirect()->back()->with('error', 'You cannot delete yourself!');
        }

        $user->delete();

        return redirect()->route('user.index')->with('success', 'User deleted successfully!');
    }

    public function addPenalty(Request $request, User $user)
    {
        $data = $request->validate([
            'penalty_id' => 'required|exists:penalties,id',
        ]);

        if ($user->hasPenalty($data['penalty_id'])) {
            return redirect()->back()->with('error', 'student already have Penalty.');
        }

        if (! $user->hasRole('student')) {
            return redirect()->back()->with('error', 'Only students can be assigned penalties.');
        }

        $user->penalties()->attach($data['penalty_id']);

        $penalty = Penalty::findOrFail($data['penalty_id']);
        $penalty->duration = now()->addDays($penalty->severity_level === 'HIGH' ? 15 : 7);
        $penalty->save();

        return redirect()->back()->with('success', 'Penalty added to the student successfully!');
    }

    public function destroyPenalty(Request $request, User $user)
    {
        $data = $request->validate([
            'penalty_ids' => 'required|array',
            'penalty_ids.*' => 'integer',
        ]);

        $user->penalties()->detach($data['penalty_ids']);

        return redirect()->route('user.index')->with('success', 'Selected penalties deleted successfully!');
    }

    private function save(Request $request, User $user): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'password' => [$user->exists ? 'nullable' : 'required', 'min:8'],
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'role' => 'required|array',
            'role.*' => 'exists:role,id',
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        if ($request->hasFile('photo')) {
            $user->photo = $request->file('photo')->getContent();
        }

        $user->save();
        $user->roles()->sync($data['role']);
    }
}
