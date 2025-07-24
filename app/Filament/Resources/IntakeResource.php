<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IntakeResource\Pages;
use App\Filament\Resources\IntakeResource\RelationManagers;
use App\Models\Intake;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Money;
use Pelmered\FilamentMoneyField\Forms\Components\MoneyInput;
use Pelmered\FilamentMoneyField\Tables\Columns\MoneyColumn;
use Symfony\Component\Intl\Languages;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Blade;
use Webbingbrasil\FilamentCopyActions\Forms\Actions\CopyAction;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;
use Filament\Actions\Action;


class IntakeResource extends Resource
{
    protected static ?string $model = Intake::class;
    protected static ?string $subheading = 'Create a new client intake form to gather project requirements';
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static function getLanguages(): array
    {
        return [
            'eng' => 'English',
            'nld' => 'Dutch',
            'deu' => 'German',
            'fra' => 'French',
            'spa' => 'Spanish',
            'por' => 'Portuguese',
            'ita' => 'Italian',
            'dan' => 'Danish',
            'swe' => 'Swedish',
            'nor' => 'Norwegian',
            'fin' => 'Finnish',
            'pol' => 'Polish',
            'ces' => 'Czech',
            'slk' => 'Slovak',
            'hun' => 'Hungarian',
            'ell' => 'Greek',
            'ron' => 'Romanian',
            'bul' => 'Bulgarian',
            'hrv' => 'Croatian',
        ];
    }

    public static function form(Form $form): Form
    {
        
        $languages = static::getLanguages();
        
        

        return $form
        ->schema([
            Section::make('Proposal share link')
                ->schema([
                    TextInput::make('share_token')
                        ->label('Share link')
                        ->formatStateUsing(function ($state) {
                            if (!$state) {
                                return null;
                            }
                            return route('review-proposal', $state);
                        })
                        ->suffixAction(CopyAction::make())
                        ->placeholder('This proposal has not been shared yet.'),
                ])->icon('heroicon-c-share')->visibleOn('view'),


            Section::make('Client information')
                ->schema([
                    TextInput::make('client_name')->label('Client name')->required()->placeholder('John Doe'),
                    TextInput::make('client_email')->label('Client email')->email()->required()->placeholder('john.doe@example.com'),
                    TextInput::make('client_phone')->label('Client phone')->tel()->required()->placeholder('+1 234 567 890'),
                    TextInput::make('company_name')->label('Company name')->required()->placeholder('ACME Corp'),
                    Select::make('client_language')->label('Client language')
                        ->options($languages)
                        ->default('nld')
                        ->searchable()
                        ->preload()
                        ->helperText('This is the language that will be used in the final report.')
                        ->required(),
                ])->columns(2)->icon('heroicon-c-user-circle'),
    
            Section::make('Project information')
                ->schema([
                    TextInput::make('project_name')->label('Project name')->required()->placeholder('Intakely'),
                    Select::make('project_type')->label('Project type')
                        ->options([
                            'website' => 'Website',
                            'web_app' => 'Web App',
                            'mobile_app' => 'Mobile App',
                            'e_commerce' => 'E-commerce',
                            'other' => 'Other',
                        ])->required(),
                    Select::make('project_size')->label('Project size')
                        ->options([
                            'small' => 'Small',
                            'medium' => 'Medium',
                            'large' => 'Large',
                            'enterprise' => 'Enterprise',
                        ])->required(),
                    MarkdownEditor::make('project_description')->label('Project description')->columnSpanFull()->required()
                        ->placeholder('Briefly describe the project goals and scope'),
                    Textarea::make('out_of_scope_items')->label(fn()=> new HtmlString(Blade::render('<x-heroicon-c-no-symbol class="h-4 w-4 inline-block" /> Out of scope items')))->placeholder('Items that are not in the scope of the project')->helperText('If the client explicitly mentions items that are not in the scope of the project, or functions that are not wanted, you can list them here.')->columnSpanFull(),
                ])->columns(2)->icon('heroicon-c-document-text'),
    
            Section::make('Technical requirements')
                ->schema([
                    Textarea::make('required_features')->label('Required features')->placeholder('User login, admin panel, dashboard'),
                    Textarea::make('integrations')->label('Integrations')->placeholder('Stripe, Google Maps, etc.'),
                    Textarea::make('technical_notes')->label('Technical notes')->placeholder('Any technical preferences or limitations'),
                ])->columns(2)->icon('heroicon-c-code-bracket'),
    
            Section::make('User roles & actors')
                ->schema([
                    Repeater::make('actors')->label('Actors')
                        ->schema([
                            TextInput::make('name')->required()->placeholder('Admin')->suffixIcon('heroicon-m-user-circle'),
                            Textarea::make('actions')->required()->placeholder('Create users, delete posts, etc.'),
                        ])->columns(2)->defaultItems(0),
                    Textarea::make('user_flow_notes')->label('User flow notes')->placeholder('Steps users take through the app'),
                ])->icon('heroicon-c-user-group'),
    
            Section::make('Design & branding')
                ->schema([
                    Toggle::make('has_existing_branding')->label('Has existing branding'),
                    Textarea::make('design_preferences')->label('Design preferences')->placeholder('Dark theme, minimal layout, etc.'),
                    
                    Repeater::make('reference_sites')->label('Reference assets/sites')
                        ->schema([
                            TextInput::make('url')->url()->suffixIcon('heroicon-m-globe-alt')->required()->placeholder('https://example.com'),
                            TextInput::make('description')->required()->placeholder('Modern, clean design'),
                        ])
                        ->columns(2)->columnSpanFull()->defaultItems(0)
                ])->icon('heroicon-c-paint-brush'),

                Section::make('Project timeline & budget')
                ->schema([
                    DatePicker::make('desired_launch_date')
                        ->label('Desired launch date')
                        ->required()
                        ->displayFormat('F j, Y'),

                    MoneyInput::make('budget')->label('Estimated budget')->currency('EUR')->locale('nl_NL')->minValue(0),
                    Select::make('timeline_flexibility')
                        ->label('Timeline flexibility')
                        ->options([
                            'flexible' => 'Flexible (no hard deadline)',
                            'soon' => 'Soon (next 1-2 months)',
                            'urgent' => 'Urgent (within a few weeks)',
                        ])
                        ->default('flexible')
                        ->required()
                ])
                ->columns(2)
                ->icon('heroicon-c-calendar-days'),

        ]);
    
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('client_name')
                    ->label('Client')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('company_name')
                    ->label('Company')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('client_language')
                    ->label('Language')
                    ->formatStateUsing(function ($state) {
                        $languages = static::getLanguages();
                        return $languages[$state] ?? $state;
                    }),
                
                Tables\Columns\TextColumn::make('project_name')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\BadgeColumn::make('project_type')
                    ->label('Type')
                    ->colors([
                        'primary' => 'website',
                        'success' => 'web_app',
                        'info' => 'mobile_app',
                        'warning' => 'e_commerce',
                        'secondary' => 'other',
                    ]),
                
                Tables\Columns\BadgeColumn::make('project_size')
                    ->label('Size')
                    ->colors([
                        'success' => 'small',
                        'info' => 'medium',
                        'warning' => 'large',
                        'danger' => 'enterprise',
                    ]),
                
                Tables\Columns\BadgeColumn::make('timeline_flexibility')
                    ->label('Timeline flexibility')
                    ->colors([
                        'success' => 'flexible',
                        'warning' => 'soon',
                        'danger' => 'urgent',
                    ]),
                
                MoneyColumn::make('budget')->label('Budget')->currency('EUR')->locale('nl_NL')->sortable(),
                
                Tables\Columns\TextColumn::make('desired_launch_date')
                    ->label('Launch Date')
                    ->date('M j, Y')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('client_email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                Tables\Columns\TextColumn::make('client_phone')
                    ->label('Phone')
                    ->toggleable(isToggledHiddenByDefault: true),
                
                Tables\Columns\IconColumn::make('has_existing_branding')
                    ->label('Has Branding')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M j, Y g:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('M j, Y g:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([

                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('generatePdf')
                ->label('Generate PDF')
                ->icon('heroicon-c-sparkles')
                ->url(fn ($record) => route('filament.admin.resources.intakes.generate-pdf', $record))
                ->openUrlInNewTab(),
                
               
                Tables\Actions\Action::make('shareProposal')
                ->label('Share proposal')
                ->icon('heroicon-s-share')
                ->color('primary')
                ->modal()
                ->beforeFormFilled(function ($record, Tables\Actions\Action $action) {
                  
                    $uuid = Str::uuid()->toString();
                    Notification::make()
                    ->title('Share link generated')
                    ->success()
                    ->send();
                    $record->share_token = $uuid;
                    $record->save();
          

                })
                ->form([
                
                    TextInput::make('share_url')
                        ->label('Share URL')
                        ->suffixAction(CopyAction::make()->copyable(fn ($record) => route('review-proposal', $record->share_token)))
                        ->default(fn ($record) => route('review-proposal', $record->share_token))
                        ->disabled(),
                ])
                ->modalHeading('Generated proposal share link')
                ->modalDescription('You can share this link with the client to allow them to review the proposal and accept or reject it.')
                ->modalWidth('md')
                ->modalSubmitAction(false),
                ]),

            
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIntakes::route('/'),
            'create' => Pages\CreateIntake::route('/create'),
            'edit' => Pages\EditIntake::route('/{record}/edit'),
            'view' => Pages\ViewIntake::route('/{record}'),
            'generate-pdf' => Pages\GeneratePdf::route('/{record}/generate-pdf'),
        ];
    }
}
