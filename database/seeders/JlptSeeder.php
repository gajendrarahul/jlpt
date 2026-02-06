<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\JlptQuestion;
use App\Models\JlptOption;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class JlptSeeder extends Seeder
{
    public function run()
    {
        // 1. Clean up existing data
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        JlptOption::truncate();
        JlptQuestion::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 2. Define path to your JSON data
        $dataPath = database_path('data/jlpt');

        if (!File::isDirectory($dataPath)) {
            $this->command->error("Data directory not found at: {$dataPath}");
            return;
        }

        // 3. Loop through each JSON file (n5.json, n4.json, etc.)
        $files = File::files($dataPath);

        foreach ($files as $file) {
            $level = strtoupper($file->getFilenameWithoutExtension()); // e.g., "n5" -> "N5"
            $jsonData = File::get($file->getPathname());
            $questions = json_decode($jsonData, true);

            if (is_null($questions)) {
                $this->command->error("Invalid JSON in file: {$file->getFilename()}");
                continue;
            }

            $this->seedQuestions($level, $questions);
        }

        $this->command->info('JLPT seeding completed successfully!');
    }

    private function seedQuestions($level, array $questions)
    {
        foreach ($questions as $qData) {
            // Create the Question
            $question = JlptQuestion::create([
                'level'     => $level,
                'section'   => $qData['section'],
                'type'      => $qData['type'] ?? 'standard',
                'content'   => $qData['content'],
                'marks'     => 1,
                'media_url' => $qData['media_url'] ?? null,
                'metadata'  => $qData['metadata'] ?? null,
            ]);

            // Create the Options
            foreach ($qData['options'] as $optionData) {
                JlptOption::create([
                    'question_id' => $question->id,
                    'content'     => $optionData['text'],
                    'is_correct'  => $optionData['is_correct']
                ]);
            }
        }

        $this->command->comment("Seeded " . count($questions) . " questions for level: {$level}");
    }
}
