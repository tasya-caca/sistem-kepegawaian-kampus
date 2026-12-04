<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->query('user_id');
        $aksi = trim((string) $request->query('aksi', ''));
        $tanggal = $request->query('tanggal');

        $query = AuditLog::with('user')->orderByDesc('created_at')->orderByDesc('id');

        if (! empty($userId)) {
            $query->where('user_id', $userId);
        }
        if ($aksi !== '') {
            $query->where('aksi', 'like', "%{$aksi}%");
        }
        if (! empty($tanggal)) {
            $query->whereDate('created_at', $tanggal);
        }

        $logs = $query->paginate(25)->withQueryString();
        $users = User::orderBy('name')->get(['id', 'name', 'nip_nidn']);

        return view('superadmin.audit.index', compact('logs', 'users', 'userId', 'aksi', 'tanggal'));
    }
}
