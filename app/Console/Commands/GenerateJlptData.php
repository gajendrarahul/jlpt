<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
class GenerateJlptData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jlpt:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Runs the Python script to generate JLPT JSON data files';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting Python data generation...');

        $scriptPath = base_path('generate_jlpt.py');
        $process = new Process(['python3', $scriptPath]);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->error('Python script failed!');
            throw new ProcessFailedException($process);
        }

        // Displays the output from the Python script
        $this->line($process->getOutput());

        // Corrected success message
        $this->info('JSON files generated successfully in database/data/jlpt/');

        if ($this->confirm('Do you want to run the database seeder now?')) {
            $this->call('db:seed', ['--class' => 'JlptSeeder']);
        }
    }
}
