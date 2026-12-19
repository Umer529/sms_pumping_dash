<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use Illuminate\View\View;

class HttpSendController extends Controller
{
    public function index(): View
    {
        return view('admin.http.send', ['connections' => Connection::where('kind', 'http_send')->get()]);
    }
}
