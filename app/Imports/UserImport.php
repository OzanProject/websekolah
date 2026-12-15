<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UserImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $email = trim((string) ($row['email'] ?? $row['alamat_email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        if (User::where('email', $email)->exists()) {
            return null;
        }

        $name = trim((string) ($row['name'] ?? $row['nama'] ?? ''));
        $rawRole = strtolower(trim((string) ($row['role'] ?? $row['peran'] ?? 'penulis')));
        $role = in_array($rawRole, ['admin', 'penulis'], true) ? $rawRole : 'penulis';

        $rawApproved = strtolower(trim((string) ($row['is_approved'] ?? $row['status'] ?? '1')));
        $isApproved = !in_array($rawApproved, ['0', 'false', 'tidak', 'no', 'pending', 'menunggu'], true);

        $password = trim((string) ($row['password'] ?? ''));

        return new User([
            'name' => $name !== '' ? $name : 'Pengguna Baru',
            'email' => $email,
            'role' => $role,
            'is_approved' => $isApproved,
            'password' => Hash::make($password !== '' ? $password : 'password123'),
        ]);
    }
}
