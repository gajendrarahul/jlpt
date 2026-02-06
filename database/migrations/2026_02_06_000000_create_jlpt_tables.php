<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jlpt_questions', function (Blueprint $table) {
            $table->id();
            $table->string('level'); // N1, N2, N3, N4, N5
            $table->string('section'); // vocabulary, grammar, reading, listening
            $table->string('type')->default('standard');
            $table->text('content'); // The question text
            $table->integer('marks')->default(1);
            $table->string('media_url')->nullable(); // For listening audio or reading images
            $table->string('exam_group')->nullable(); // To group questions (e.g., reading passage)
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('jlpt_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('jlpt_questions')->onDelete('cascade');
            $table->text('content');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
        });

        Schema::create('jlpt_exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('level');
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->integer('total_score')->default(0);
            $table->string('status')->default('in_progress'); // in_progress, completed
            $table->timestamps();
        });

        Schema::create('jlpt_user_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained('jlpt_exam_sessions')->onDelete('cascade');
            $table->foreignId('question_id')->constrained('jlpt_questions')->onDelete('cascade');
            $table->foreignId('option_id')->nullable()->constrained('jlpt_options')->onDelete('cascade');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jlpt_user_answers');
        Schema::dropIfExists('jlpt_exam_sessions');
        Schema::dropIfExists('jlpt_options');
        Schema::dropIfExists('jlpt_questions');
    }
};
