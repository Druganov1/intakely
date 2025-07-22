<?php

namespace App\Filament\Resources\IntakeResource\Pages;

use App\Filament\Resources\IntakeResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateIntake extends CreateRecord
{
    protected static string $resource = IntakeResource::class;
    protected ?string $subheading = 'Fill in the form below to create a new intake and get it processed by our AI';
}
