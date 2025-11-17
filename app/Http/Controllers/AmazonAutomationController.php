<?php

namespace App\Http\Controllers;

use App\Models\AmazonAi;
use Illuminate\Http\Request;

class AmazonAutomationController extends Controller
{
    public function index()
    {
        $data = AmazonAi::get();

        return view("automation.amazon.index", compact('data'));
    }
}
