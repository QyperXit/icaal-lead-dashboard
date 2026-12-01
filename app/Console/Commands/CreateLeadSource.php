<?php

namespace App\Console\Commands;

use App\Models\LeadSource;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('intake:create-source {name : A short name for the website or form, e.g. main-website}')]
#[Description('Create a lead source and print its API key for the intake endpoint (shown once)')]
class CreateLeadSource extends Command
{
    public function handle(): int
    {
        $name = (string) $this->argument('name');

        if (LeadSource::where('name', $name)->exists()) {
            $this->error("A lead source called \"{$name}\" already exists.");

            return self::FAILURE;
        }

        ['key' => $key] = LeadSource::register($name);

        $this->info("Lead source \"{$name}\" created.");
        $this->line("API key (shown once, only a hash is stored): {$key}");

        return self::SUCCESS;
    }
}
