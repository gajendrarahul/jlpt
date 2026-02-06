<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\JlptQuestion;
use App\Models\JlptExamSession;
use App\Models\JlptUserAnswer;
use App\Models\JlptOption;
use Illuminate\Support\Facades\DB;

class JlptController extends Controller
{
    public function startExam(Request $request)
    {
        $request->validate([
            'level' => 'required|in:N1,N2,N3,N4,N5'
        ]);

        $user = $request->user();
        $level = $request->level;

        // Create Exam Session
        $session = JlptExamSession::create([
            'user_id' => $user->id,
            'level' => $level,
            'started_at' => now(),
            'status' => 'in_progress'
        ]);

        // Fetch Questions Logic
        // Get all question IDs already answered by this user for this level
        $answeredIds = JlptUserAnswer::whereHas('session', function ($q) use ($user, $level) {
            $q->where('user_id', $user->id)->where('level', $level);
        })->pluck('question_id');

        // Define sections and question counts (Mock counts for now)
        $sections = [
            'vocabulary' => 10,
            'grammar' => 10,
            'reading' => 5,
            'listening' => 5
        ];

        $examQuestions = [];

        foreach ($sections as $section => $limit) {
            $questions = JlptQuestion::where('level', $level)
                ->where('section', $section)
                ->whereNotIn('id', $answeredIds)
                ->inRandomOrder()
                ->take($limit)
                ->with('options')
                ->get();

            $examQuestions[$section] = $questions;
        }

        return response()->json([
            'session_id' => $session->id,
            'questions' => $examQuestions
        ]);
    }

    public function submitAnswer(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:jlpt_exam_sessions,id',
            'question_id' => 'required|exists:jlpt_questions,id',
            'option_id' => 'required|exists:jlpt_options,id',
        ]);

        $session = JlptExamSession::find($request->session_id);

        if ($session->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($session->status === 'completed') {
             return response()->json(['message' => 'Exam already completed'], 400);
        }

        $option = JlptOption::find($request->option_id);

        // Save or update answer
        $answer = JlptUserAnswer::updateOrCreate(
            [
                'exam_session_id' => $session->id,
                'question_id' => $request->question_id,
            ],
            [
                'option_id' => $request->option_id,
                'is_correct' => $option->is_correct ? 1 : 0
            ]
        );

        return response()->json([
            'message' => 'Answer saved',
            'is_correct' => $answer->is_correct
        ]);
    }

    public function finishExam(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:jlpt_exam_sessions,id',
        ]);

        $session = JlptExamSession::find($request->session_id);

        if ($session->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($session->status === 'completed') {
             return response()->json(['message' => 'Exam already completed'], 400);
        }

        // Calculate score explicitly
        $totalScore = $session->answers()
            ->where('is_correct', 1)
            ->count();

        $session->update([
            'completed_at' => now(),
            'total_score' => $totalScore,
            'status' => 'completed'
        ]);

        return response()->json([
            'message' => 'Exam finished',
            'score' => (int)$totalScore
        ]);
    }

    public function getHistory(Request $request)
    {
         $history = JlptExamSession::where('user_id', $request->user()->id)
             ->where('status', 'completed')
             ->orderBy('created_at', 'desc')
             ->get();

         return response()->json($history);
    }
}
