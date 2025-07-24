<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Intake extends Model
{
    protected $fillable = [
        'client_name',
        'client_email',
        'client_phone',
        'company_name',
        'project_name',
        'project_description',
        'project_type',
        'project_size',
        'required_features',
        'integrations',
        'technical_notes',
        'actors',
        'user_flow_notes',
        'has_existing_branding',
        'design_preferences',
        'reference_sites',
        'desired_launch_date',
        'timeline_flexibility',
        'ai_estimated_price',
        'budget',
        'budget_range',
        'currency',
        'additional_notes',
        'status',
        'ai_response',
        'ai_processed_at',
        'client_accepted_at',
        'ai_pdf_path',
        'client_language',
        'out_of_scope_items',
        'share_token'
    ];

    protected $casts = [
        'reference_sites' => 'array',
        'actors' => 'array',
        'has_existing_branding' => 'boolean',
        'desired_launch_date' => 'date',
        'budget' => 'decimal:2',
        'ai_processed_at' => 'datetime',
        'client_accepted_at' => 'datetime',
    ];
}
