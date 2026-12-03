<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Manual;

/** Admin -> Manual: one searchable page explaining every screen. */
class ManualController extends Controller
{
    public function show()
    {
        return view('admin.manual', ['groups' => Manual::groups(), 'sections' => Manual::sections()]);
    }
}
