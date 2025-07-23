<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Jawira\PlantUmlToImage\Format;
use Jawira\PlantUmlToImage\PlantUml;
use Illuminate\Support\Str;

class plantumlTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:plantuml';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test PlantUML generation';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $uml = <<<UML
        @startuml

        actor Administrateur
        Administrateur -> "Application Web" : Se connecter
        "Application Web" -> "Base de Données" : Authentifier l'administrateur
        Administrateur -> "Application Web" : Gérer les réparations
        "Application Web" -> "Base de Données" : Mettre à jour l'état de la réparation
        "Application Web" -> Client : Envoyer une notification de mise à jour

        @enduml
        UML;

        $plantUml = new PlantUml();
        $svg = $plantUml->convertTo($uml, Format::SVG);

        $random = Str::random(10);
        $filename = "plantuml-{$random}.svg";
        $path = storage_path("app/public/puml_diagrams/{$filename}");
        file_put_contents($path, $svg);
        $this->info("PlantUML image generated and saved as {$filename}");

    }
}
