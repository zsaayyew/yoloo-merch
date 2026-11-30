<?php

namespace App\Http\Controllers\PublicSite\CompanyProfile;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Database\QueryException;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function index(): View
    {
        try {
            $settings = SiteSetting::publicValues();
        } catch (QueryException $exception) {
            report($exception);
            $settings = [];
        }

        return view('public.about.index', ['aboutContent' => $settings]);
    }
}
