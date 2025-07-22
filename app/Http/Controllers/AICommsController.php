<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Intake;
use App\Jobs\GenerateIntakeReportJob;

class AICommsController extends Controller
{
    public static function dispatchReportGeneration(Intake $intake, $model = 'google/gemini-2.0-flash-001')
    {
        // Dispatch the job and return immediately
        GenerateIntakeReportJob::dispatch($intake, $model);
        
        return true;
    }
}
