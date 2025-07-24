<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Intake;
use Inertia\Inertia;

class ProposalController extends Controller
{
    public function review(Request $request, $token)
    {
        $intake = Intake::where('share_token', $token)->first();
        if (!$intake) {
            return abort(404); // if the token does not exist, return 404
        }
        return Inertia::render('review-proposal', [
            'intake' => $intake
        ]);
    }
}
