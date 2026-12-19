<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use Illuminate\View\View;

class CrApiController extends Controller
{
    public function index(): View
    {
        return view('admin.crapi.index', ['connections' => Connection::where('kind', 'cr_api')->get()]);
    }
}
