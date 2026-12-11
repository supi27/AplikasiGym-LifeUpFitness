<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\TentangKami;
use Illuminate\View\View;

class TentangKamiController extends Controller
{
    public function index(): View
    {
        $tentangKami = TentangKami::first();

        return view('shared.tentang-kami', compact('tentangKami'));
    }
}
