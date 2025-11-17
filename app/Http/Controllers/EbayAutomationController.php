<?php

namespace App\Http\Controllers;

use App\Models\EbayAi;
use Illuminate\Http\Request;

class EbayAutomationController extends Controller
{
    public function index()
    {
        $data = EbayAi::get();
        
        return view("automation.ebay.index", compact('data'));
    }
}
