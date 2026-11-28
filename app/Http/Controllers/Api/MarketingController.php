<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SuccessResource;

class MarketingController extends Controller
{
    public function index()
    {
        $return = [
            'api_code' => 200,
            'api_status' => true,
            'api_message' => 'Sukses',
            'api_results' => config('marketing.names')
        ];
        return SuccessResource::make($return);
    }
}
