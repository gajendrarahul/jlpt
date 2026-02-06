<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Todo\StoreTodoRequest;
use App\Http\Requests\Todo\UpdateTodoRequest;
use App\Http\Resources\TodoResource;
use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\SendTodoMail;
use Illuminate\Support\Facades\DB;
use App\Jobs\sendTodoEmailJob;
class TodoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        return TodoResource::collection($request->user()->todos);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTodoRequest $request)
    {
        DB::beginTransaction();
        try {
            $todo = $request->user()->todos()->create($request->validated());
            sendTodoEmailJob::dispatch($todo);
            DB::commit();
            return (new TodoResource($todo))->withToast('Todo created successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create todo',
            ], 500)->withToast('Failed to create todo', 'error');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Todo $todo)
    {
        if ($todo->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized action.');
        }
        return new TodoResource($todo);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTodoRequest $request, Todo $todo)
    {
        if ($todo->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized action.');
        }

        DB::beginTransaction();
        try {
            $validated = $request->validated();
            $todo->update($validated);
            sendTodoEmailJob::dispatch($todo);
            DB::commit();
            return (new TodoResource($todo))->withToast('Todo updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update todo',
            ], 500)->withToast('Failed to update todo', 'error');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Todo $todo)
    {
        if ($todo->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized action.');
        }
        if ($todo->completed){
            return response()->json(['message'=>'You are not allowed to delete the completed todos'])->withToast('You are not allowed to delete the completed todos', 'error');
        }

        $todo->delete();
        return response()->json([], 200)->withToast('Todo deleted successfully');
    }
}
