<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Jawira\PlantUmlToImage\Format;
use Jawira\PlantUmlToImage\PlantUml;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use Carbon\Carbon;


class PlantUMLHandler extends Controller
{
    public static function pumlToSvg(string $uml): string
    {
        $plantUml = new PlantUml();
        $svg = $plantUml->convertTo($uml, Format::SVG);

        $random = Str::random(32);
        $filename = "plantuml-{$random}.svg";
        
        // Save the SVG file to storage
        Storage::disk('public')->put($filename, $svg);
        
        // Schedule deletion after 2 minutes
        Queue::later(Carbon::now()->addMinutes(2), function () use ($filename) {
            if (Storage::disk('public')->exists($filename)) {
                Storage::disk('public')->delete($filename);
            }
        });
        
        // Return the file path
        return Storage::disk('public')->url($filename);
    }
}
