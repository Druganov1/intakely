<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Intake;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Jobs\RegenerateIntakeReportWithSignatureJob;

class ProposalController extends Controller
{
    public function review($token)
    {
        $intake = Intake::where('share_token', $token)->first();
        
        if (!$intake) {
            abort(404, 'Proposal not found');
        }

        return Inertia::render('review-proposal', [
            'intake' => $intake,
            'pdfUrl' => route('pdf.view', $intake) . '?token=' . $token,
            'token' => $token,
        ]);
    }

    public function approve(Request $request, Intake $intake)
    {
        // Check if the request has a valid token
        $token = $request->query('token');
        
        // Only check if token matches the intake's share_token
        if (!$token || $token !== $intake->share_token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access'], 403);
        }

        $request->validate([
            'signature' => 'required|string'
        ]);

        try {
            DB::beginTransaction();

            // Update client_accepted_at
            $intake->update([
                'client_accepted_at' => now()
            ]);

            // Generate UUID for signature file
            $uuid = Str::uuid();
            $signaturePath = "signatures/{$uuid}.png";

            // Decode base64 PNG data and save signature
            $signatureData = $request->signature;
            // Remove the data:image/png;base64, prefix if present
            if (strpos($signatureData, 'data:image/png;base64,') === 0) {
                $signatureData = substr($signatureData, 22); // Remove the prefix
            }
            $decodedSignature = base64_decode($signatureData);
            Storage::disk('public')->put($signaturePath, $decodedSignature);

            // Queue deletion after 60 seconds
            dispatch(function () use ($signaturePath) {
                Storage::disk('public')->delete($signaturePath);
            })->delay(Carbon::now()->addSeconds(60));

            // Regenerate PDF with signature
            RegenerateIntakeReportWithSignatureJob::dispatch(
                $intake,
                $signaturePath,
                now()->toISOString()
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Proposal approved successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve proposal'
            ], 500);
        }
    }

    public function downloadPdf(Request $request, Intake $intake)
    {
        // Check if the request has a valid token
        $token = $request->query('token');
        
        // Allow access if:
        // 1. User is authenticated (admin access)
        // 2. Token matches the intake's share_token
        // 3. Token is provided and matches a valid share token
        if (!Auth::check() && (!$token || $token !== $intake->share_token)) {
            abort(403, 'Unauthorized access');
        }

        // Check if the PDF exists
        if (!$intake->ai_pdf_path || !Storage::disk('local')->exists($intake->ai_pdf_path)) {
            abort(404, 'PDF not found');
        }

        // Get the file path
        $filePath = Storage::disk('local')->path($intake->ai_pdf_path);
        
        // Return the file as a download
        return response()->download($filePath, 'intake-report-' . $intake->id . '.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="intake-report-' . $intake->id . '.pdf"'
        ]);
    }

    public function viewPdf(Request $request, Intake $intake)
    {
        // Check if the request has a valid token
        $token = $request->query('token');
        
        // Allow access if:
        // 1. User is authenticated (admin access)
        // 2. Token matches the intake's share_token
        // 3. Token is provided and matches a valid share token
        if (!Auth::check() && (!$token || $token !== $intake->share_token)) {
            abort(403, 'Unauthorized access');
        }

        // Check if the PDF exists
        if (!$intake->ai_pdf_path || !Storage::disk('local')->exists($intake->ai_pdf_path)) {
            abort(404, 'PDF not found');
        }

        // Get the file path
        $filePath = Storage::disk('local')->path($intake->ai_pdf_path);
        
        // Return the file inline for viewing
        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="intake-report-' . $intake->id . '.pdf"'
        ]);
    }
}
