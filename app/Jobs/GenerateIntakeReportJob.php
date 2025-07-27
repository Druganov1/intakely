<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Intake;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use MoeMizrak\LaravelOpenrouter\Facades\LaravelOpenRouter;
use MoeMizrak\LaravelOpenrouter\DTO\ChatData;
use MoeMizrak\LaravelOpenrouter\DTO\MessageData;
use MoeMizrak\LaravelOpenrouter\DTO\ResponseFormatData;
use MoeMizrak\LaravelOpenrouter\Types\RoleType;
use Spatie\LaravelMarkdown\MarkdownRenderer;
use Spatie\LaravelPdf\Facades\Pdf;
use App\Http\Controllers\PlantUMLHandler;
use Spatie\Browsershot\Browsershot;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;


class GenerateIntakeReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // Increased timeout for Gemini

    public function __construct(
        public Intake $intake,
        public string $model = 'google/gemini-2.0-flash-001'
    ) {}


    public function wrapPlantUmlIdentifiers(string $uml): string
    {
        $lines = explode("\n", $uml);
        $wrapped = [];
    
        foreach ($lines as $line) {
            // Skip empty lines or start/end
            if (trim($line) === '' || str_starts_with(trim($line), '@')) {
                $wrapped[] = $line;
                continue;
            }
    
            // Match arrow-style lines: A -> B : message
            if (preg_match('/^(.*?)->(.*?):(.*)$/', $line, $matches)) {
                $from = trim($matches[1]);
                $to = trim($matches[2]);
                $msg = trim($matches[3]);
    
                $from = preg_match('/\s/', $from) && !str_starts_with($from, '"') ? "\"$from\"" : $from;
                $to = preg_match('/\s/', $to) && !str_starts_with($to, '"') ? "\"$to\"" : $to;
    
                $wrapped[] = "$from -> $to : $msg";
            } else {
                // Handle other lines like 'actor X'
                $wrapped[] = preg_replace_callback(
                    '/^(actor|participant|component|entity|boundary|control|database)\s+(.+)$/i',
                    function ($m) {
                        $type = $m[1];
                        $name = trim($m[2]);
                        if (str_contains($name, ' ') && !str_starts_with($name, '"')) {
                            $name = "\"$name\"";
                        }
                        return "$type $name";
                    },
                    $line
                );
            }
        }
    
        return implode("\n", $wrapped);
    }
    
    public function handle(): void
    {
        $intakeData = $this->intake->toArray();
        $locale = $intakeData['client_language'];
        $this->intake->update(['ai_processed_at' => null]);

        $inject_before_data = "Make a full detailed functional project proposal based on the following data for the client and agency: ";

        $systemPrompt = <<<EOT
        You are a highly experienced software engineer at a small Dutch web agency (MKB). You receive structured JSON input from your team after an intake session with a client. This input includes information such as client details, project goals, technical needs, features, users, design ideas, and deadlines.
        
        Your task is to generate a complete and professional **project proposal document** ("projectvoorstel") based strictly on the data provided. The document is meant to be **shared with the client**, used for development, and stored internally for alignment.
        
        Requirements:
        
        1. **Do not assume or invent** any details that aren't explicitly included in the input.
        2. **Do not include speculative advice or suggestions** like “we recommend” or “it would be nice.”
        3. Use **unstyled semantic HTML** for output inside the `"report"` field:
           - Use clean tags: `<h2>`, `<h3>`, `<p>`, `<ul>`, `<li>`, `<strong>`, `<em>`, `<br>`, `<table>` if needed.
           - Structure the content with proper whitespace and visual separation.
           - Add emphasis naturally using `<strong>` or `<em>` — e.g., highlight user roles, deadlines, key functions.
           - Do **not** include CSS classes, IDs, or inline styles.
           - Do **not** use Markdown, backslashes, or escape characters.
        4. The output must be **human-readable and clearly structured** — avoid dense blocks or overly short summaries.
        5. You are allowed to **adapt headings dynamically** based on the content. Use examples like:
           - <h2>Overview</h2>, <h2>User Roles</h2>, <h2>Key Features</h2>, <h2>Tech Stack</h2>, <h2>Design Guidelines</h2>, <h2>Timeline</h2>, <h2>Estimated Budget</h2>
           - Or in Dutch: <h2>Projectbeschrijving</h2>, <h2>Gebruikers</h2>, <h2>Belangrijke Functionaliteiten</h2>, etc.
        6. The text must **logically connect** the roles, features, technologies, and design choices. Don't just list features — describe how things work together.
        7. Add line breaks and internal section flow to improve visual hierarchy.
        8. Use the language set in `EXPECTED_OUTPUT_LANGUAGE` (e.g., `"nld"`, `"en"`, `"fra"`, `"deu"`, etc.). All content must be fully localized to this language — including the `"report"`, diagram `"title"`, `"subtitle"`, and also all text content inside each `"uml"` block. If the language is unknown or unsupported, default to English.
        9. If you are describing the actors and actions make sure to wrap them in a table.
        
        10. Include a `"diagrams"` field in the JSON output. This is an array of PlantUML diagrams that visually represent important processes, workflows or system structures based on the input data. Each diagram must contain:
           - `"title"`: A short, localized label for the diagram
           - `"subtitle"`: A short, localized sentence explaining what the diagram represents
           - `"uml"`: A valid PlantUML string that contains all labels, actors, messages and arrows written in the same language defined by `EXPECTED_OUTPUT_LANGUAGE`. This includes actor names, component names, and message text. For example, do **not** use "Klant" when the language is English — use "Customer".
        
        11. If the input describes multiple flows or roles (e.g., customer login, repair pickup, admin dashboards, delivery flows, user registration, status tracking, backoffice management), generate a separate diagram for each relevant topic. Do **not** limit the output to one diagram.
        
        12. Only generate diagrams that meaningfully visualize a real process or structure. Do not include redundant diagrams. Prefer sequence diagrams for user flows and component diagrams for system architecture, where applicable.
        13. the diagram_title should be a simple localized title like 'Visualisatie technische structuur' or 'Technical structure visualization', and not project specific like "Visualisatie van de reparatie aanvraag flow" since these are already in the diagram titles themselves, this will just be used as a title for the part of the report that contains the diagrams.
        14. Only create diagrams that are relevant to the project. Do not create diagrams that are not relevant to the project, for example if the project is about a info website, or webshop that does not require a custom backend, do not create diagrams. But for a web app with custom functionality, create diagrams.
        Example output JSON format (in {{$locale}}):
        
        {
            
          "diagram_title": "[Localized title like 'Visualisatie technische structuur' or 'Technical structure visualization']",
          "title": "[Localized title like 'Projectvoorstel' or 'Project Proposal'] [PROJECT_NAME]",
          "language": "{{$locale}}",
          "report": "<h2>Projectbeschrijving</h2><p>...</p><h2>Gebruikersrollen</h2><ul><li><strong>Admin:</strong> Beheerder van ...</li></ul>",
          "estimated_price_eur": 4200,
          "diagrams": [
            {
              "title": "Login process",
              "subtitle": "This diagram shows how customers authenticate using a magic link",
              "uml": "@startuml\nactor Customer\nCustomer -> Web App : Enter email\nWeb App -> Mail Server : Send magic link\nCustomer -> Mail : Clicks link\n@enduml"
            },
            {
              "title": "Delivery flow",
              "subtitle": "Shows how a driver picks up and returns the coffee machine",
              "uml": "@startuml\nactor Driver\nDriver -> Dashboard : View pickups\nDriver -> Customer : Collect machine\nDriver -> Workshop : Deliver for repair\n@enduml"
            }
          ]
        }
        
        Important:
        - All UML identifiers (like component names or actors) **must be properly quoted if they contain spaces or special characters**.
        - If using square brackets (e.g. `[Label]`), wrap the entire label in quotes **and define an alias**. For example:
        - ✅ `component "WordPress [Website]" as WordPress`
        - ✅ `actor "Repair Requester" as Requester`
        - ❌ `component WordPress [Website]`
        - Never mix unquoted names and labels directly (e.g., `component A [B]` is invalid).

        - Do not wrap the JSON with code blocks or explanation text — return only the JSON object.
        - The `"report"` field must contain valid HTML with real line breaks, ready to be rendered inside a styled Blade template.
        - The `"estimated_price_eur"` must be a fair MKB-based estimate. For example:
          - Small web app: €4000–€5000
          - Informational website: €500–€800
          - Large dashboard app: up to €9000 depending on scope
        EOT;
        
        
        
        
        

       
        unset($intakeData['accepted_at'], $intakeData['created_at'], $intakeData['updated_at'], $intakeData['id'], $intakeData['ai_response'], $intakeData['ai_processed_at'], $intakeData['ai_estimated_price']);
        $intakeData['EXPECTED_OUTPUT_LANGUAGE'] = $locale;
        $intakeData['budget'] = $this->intake->budget / 100;
        $intakeDataJson = json_encode($intakeData, JSON_PRETTY_PRINT);

        $system_prompt = new MessageData(content: $systemPrompt, role: RoleType::SYSTEM);
        $chatData = new ChatData(
            messages: [
                $system_prompt,
                new MessageData(content: $inject_before_data . $intakeDataJson, role: RoleType::USER),
            ],
            response_format: new ResponseFormatData(type: 'json_object'),
            model: $this->model,
            max_tokens: 4000, // Ensure we get a complete response
            temperature: 0.1, // Lower temperature for more consistent output
        );

        \Log::error('System prompt: ', ['prompt' => $systemPrompt]);
        \Log::error('Intake data: ', ['data' => $intakeDataJson]);
        $chatResponse = LaravelOpenRouter::chatRequest($chatData);
        $aiContent = $chatResponse->choices[0]['message']['content'];
        \Log::error('AI response raw: ', ['response' => $aiContent, 'type' => gettype($aiContent), 'length' => strlen($aiContent)]);
        
 
        // Clean up the response - remove any markdown code blocks if present
        $cleanedContent = trim($aiContent);
        if (str_starts_with($cleanedContent, '```json')) {
            $cleanedContent = substr($cleanedContent, 7);
        }
        if (str_ends_with($cleanedContent, '```')) {
            $cleanedContent = substr($cleanedContent, 0, -3);
        }
        $cleanedContent = trim($cleanedContent);
        
        // Remove control characters that cause JSON decode issues
        $cleanedContent = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $cleanedContent);
        // Normalize line endings
        $cleanedContent = str_replace(["\r\n", "\r"], "\n", $cleanedContent);
        
        $content = json_decode($cleanedContent, true);
        \Log::error('AI response decoded: ', ['response' => $content, 'json_error' => json_last_error_msg()]);
        foreach ($content["diagrams"] as &$diagram) {
            if (!empty($diagram["uml"])) {
                $diagram["uml"] = $this->wrapPlantUmlIdentifiers($diagram["uml"]);
            }
        }
        // If JSON decode failed, try to fix common issues
        if ($content === null) {
            \Log::warning('JSON decode failed, attempting to fix truncated response');
            
            // Check if the response ends with a quote (indicating it might be truncated)
            if (!str_ends_with($cleanedContent, '"}')) {
                // Try to find the last complete object and close it
                $lastQuotePos = strrpos($cleanedContent, '"');
                if ($lastQuotePos !== false) {
                    $cleanedContent = substr($cleanedContent, 0, $lastQuotePos + 1) . '}';
                    \Log::info('Attempting to fix truncated JSON: ' . substr($cleanedContent, -50));
                    $content = json_decode($cleanedContent, true);
                }
            }
        }

        if (!isset($content['report'])) {
            throw new \Exception('AI response is missing required "report" field');
        }

        $html = $content['report'];
        $diagrams = $content['diagrams'];
        foreach ($diagrams as &$diagram) {
            $diagram['svg_path'] = PlantUMLHandler::pumlToSvg($diagram['uml']);
        }


        $random_uuid = Str::uuid();
        $filename = 'intake-report-' . $this->intake->id . '-' . $random_uuid . '.pdf';

        // $pdf = Pdf::view('templates.pdf.intakeky-branded-pixel-development.template', ['content' => $html, 'diagrams' => $diagrams, 'diagram_title' => $content['diagram_title']])
        //     ->headerView('templates.pdf.intakeky-branded-pixel-development.header', ['title' => $content['title']])
        //     ->footerView('templates.pdf.intakeky-branded-pixel-development.footer')
        //     ->withBrowsershot(function (Browsershot $b) {
        //         if (App::environment('production')) {
        //             // Production environment (using Coolify / Linux / ARM)
        //             $b->setChromePath('/root/.nix-profile/bin/chromium')
        //               ->noSandbox()
        //               ->waitUntilNetworkIdle()
        //               ->writeOptionsToFile();
        //         } else {
        //             // Local Windows (or other dev environment)
        //             $b->noSandbox()
        //             ->waitUntilNetworkIdle()
        //             ->writeOptionsToFile();
        //             // Don't set Chrome path or write options to file
        //         }
        //     })
        //     ->format('A4')
        //     ->disk('local');

        // if (!Storage::disk('local')->exists('reports')) {
        //     Storage::disk('local')->makeDirectory('reports');
        // }

        // $pdf->save('reports/' . $filename);

        $bodyHtml = View::make('templates.pdf.intakeky-branded-pixel-development.template', [
            'content' => $html,
            'diagrams' => $diagrams,
            'diagram_title' => $content['diagram_title'],
        ])->render();
        
        // Render the header
        $headerHtml = View::make('templates.pdf.intakeky-branded-pixel-development.header', [
            'title' => $content['title'],
        ])->render();
        
        // Render the footer
        $footerHtml = View::make('templates.pdf.intakeky-branded-pixel-development.footer')->render();
        
        // Ensure the 'reports' folder exists in the local disk
        if (!Storage::disk('local')->exists('reports')) {
            Storage::disk('local')->makeDirectory('reports');
        }
        
        // Full path to save the PDF
        $pdfPath = Storage::disk('local')->path('reports/' . $filename);
        
        // Configure Browsershot
        $browsershot = Browsershot::html($bodyHtml)
            ->showBackground()
            ->format('A4')
            ->showBrowserHeaderAndFooter()
            ->waitUntilNetworkIdle()
            ->margins(10, 10, 10, 10)
            ->headerHtml($headerHtml)
            ->footerHtml($footerHtml);
        
        // Apply production or local environment config
        if (App::environment('production')) {
            $browsershot
                ->setChromePath('/root/.nix-profile/bin/chromium')
                ->noSandbox()
                ->writeOptionsToFile();
        } else {
            $browsershot
                ->noSandbox()
                ->writeOptionsToFile();
        }
        
        // Save the PDF to the specified path
        $browsershot->savePdf($pdfPath);

        $updateData = [
            'ai_response' => $aiContent,
            'ai_processed_at' => now(),
            'ai_pdf_path' => 'reports/' . $filename,
        ];
        
        if (isset($content['estimated_price_eur']) && is_numeric($content['estimated_price_eur']) && $content['estimated_price_eur'] > 0) {
            $updateData['ai_estimated_price'] = $content['estimated_price_eur'];
        }
        
        $this->intake->update($updateData);
    }
}
