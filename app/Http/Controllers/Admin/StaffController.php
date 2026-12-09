<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View { return view('admin.staff',['users'=>User::orderBy('name')->paginate(25)]); }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string)$request->input('email')))]);
        $data = $request->validate([
            'name'=>'required|string|max:150',
            'email'=>'required|email|max:254|unique:users,email',
            'password'=>['required',Password::min(12)],
            'role'=>['required', Rule::in(User::ROLES)],
        ]);
        $user = User::create($data + ['is_active'=>true,'email_verified_at'=>now()]);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'staff_created','details'=>['new_user_id'=>$user->id,'role'=>$user->role]]);
        return back()->with('success','Staff account created. Share the temporary password securely and require the user to change it.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id,422,'You cannot disable your own account.');
        DB::transaction(function () use ($user, $request) {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            if ($locked->isAdmin() && $locked->is_active
                && User::where('role','admin')->where('is_active',true)->lockForUpdate()->get(['id'])->count() <= 1) {
                abort(422,'At least one active administrator is required.');
            }
            $locked->update(['is_active'=>!$locked->is_active]);
            AuditLog::create([
                'user_id'=>$request->user()->id,'action'=>'staff_toggled',
                'details'=>['user_id'=>$locked->id,'is_active'=>$locked->is_active],
            ]);
        });
        return back()->with('success','Account access updated.');
    }
}
