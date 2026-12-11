<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $sort = in_array($request->query('sort'), ['username', 'nama_lengkap', 'tanggal_berakhir', 'created_at'], true)
            ? (string) $request->query('sort')
            : 'username';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $members = Member::with('paket')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('username', 'like', "%{$search}%")
                        ->orWhere('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $dir)
            ->get();

        return view('trainer.member.index', compact('members', 'search', 'sort', 'dir'));
    }
}
