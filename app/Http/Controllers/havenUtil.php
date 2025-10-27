<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class havenUtil extends Controller
{
    public function index()
    {
        $version = Setting::find(1)->app_version;

        return response()->json(['requiredVersion' => $version]);
    }
}
