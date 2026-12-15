<?php

namespace App\Http\Controllers\Admin;

use App\Exports\UserTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\UserImport;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('role', 'asc')->latest()->get();
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:admin,penulis',
            'is_approved' => 'required|boolean',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'is_approved' => $request->boolean('is_approved'),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|in:admin,penulis',
            'is_approved' => 'required|boolean',
        ]);

        $newRole = $request->input('role');
        $newApproved = $request->boolean('is_approved');

        // Prevent logged-in user from deactivating their own account
        if (auth()->id() === $user->id && !$newApproved) {
            return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.');
        }

        // Prevent demoting or deactivating the last active approved admin
        $wouldLoseAdmin = $user->isAdmin() && $user->isApproved() && ($newRole !== 'admin' || !$newApproved);
        if ($wouldLoseAdmin) {
            $otherActiveAdmins = User::where('role', 'admin')
                ->where('is_approved', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                return back()->withInput()->with('error', 'Tidak dapat menurunkan peran atau menonaktifkan satu-satunya admin aktif di sistem.');
            }
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $newRole,
            'is_approved' => $newApproved,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil diperbarui');
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return redirect()->route('admin.users.index')->with('error', 'Tidak dapat menghapus akun Anda sendiri yang sedang login.');
        }

        if ($user->isAdmin() && $user->isApproved()) {
            $otherActiveAdmins = User::where('role', 'admin')
                ->where('is_approved', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                return redirect()->route('admin.users.index')->with('error', 'Tidak dapat menghapus satu-satunya admin aktif.');
            }
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil dihapus');
    }

    public function approve(User $user)
    {
        $user->update(['is_approved' => true]);
        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil disetujui');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            Excel::import(new UserImport, $request->file('file'));
            return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil diimport!');
        } catch (\Throwable $e) {
            return redirect()->route('admin.users.index')->with('error', 'Terjadi kesalahan saat mengimport: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new UserTemplateExport, 'Template_Import_Admin.xlsx');
    }
}
