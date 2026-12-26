<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HousekeepingTask;
use App\Models\Room;
use App\Services\AuditService;
use Illuminate\Http\Request;

class HousekeepingTaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $status = $request->query('status');
        $query = HousekeepingTask::where('owner_id', $user->id)
            ->with('room:id,room_number,floor,status')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderBy('created_at', 'desc');

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        return response()->json(['success' => true, 'data' => $query->get()]);
    }

    public function store(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'room_id' => 'required|uuid',
            'task_type' => 'nullable|in:CHECKOUT_CLEANING,DAILY_CLEANING,TURNDOWN_SERVICE,DEEP_CLEANING,MAINTENANCE_REQUEST,GUEST_REQUEST',
            'priority' => 'nullable|in:low,normal,high,urgent',
            'assigned_to' => 'nullable|uuid',
            'notes' => 'nullable|string|max:500',
            'checklist' => 'nullable|array',
        ]);

        $room = Room::where('owner_id', $user->id)->find($validated['room_id']);
        if (!$room) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Room not found']], 404);
        }

        $defaultChecklist = [
            ['task' => 'Change bed linen', 'done' => false],
            ['task' => 'Clean bathroom & sanitize', 'done' => false],
            ['task' => 'Vacuum / mop floor', 'done' => false],
            ['task' => 'Replace towels & toiletries', 'done' => false],
            ['task' => 'Check minibar & amenities', 'done' => false],
        ];

        $task = HousekeepingTask::create([
            'owner_id' => $user->id,
            'room_id' => $room->id,
            'task_type' => $validated['task_type'] ?? 'DAILY_CLEANING',
            'priority' => $validated['priority'] ?? 'normal',
            'status' => !empty($validated['assigned_to']) ? 'assigned' : 'pending',
            'assigned_to' => $validated['assigned_to'] ?? null,
            'assigned_at' => !empty($validated['assigned_to']) ? now() : null,
            'checklist' => $validated['checklist'] ?? $defaultChecklist,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'data' => $task->load('room'), 'message' => 'Housekeeping task created.'], 201);
    }

    public function update(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $task = HousekeepingTask::where('owner_id', $user->id)->find($id);
        if (!$task) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Task not found']], 404);
        }

        $validated = $request->validate([
            'status' => 'sometimes|in:pending,assigned,in_progress,completed,verified',
            'assigned_to' => 'nullable|uuid',
            'checklist' => 'nullable|array',
            'issues_found' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:500',
        ]);

        if (isset($validated['status'])) {
            $task->status = $validated['status'];
            if ($validated['status'] === 'in_progress' && !$task->started_at) $task->started_at = now();
            if ($validated['status'] === 'completed') {
                $task->completed_at = now();
                Room::where('id', $task->room_id)->update(['status' => 'vacant_clean', 'housekeeping_status' => 'clean', 'last_cleaned_at' => now()]);
            }
            if ($validated['status'] === 'verified') {
                $task->verified_at = now();
                $task->verified_by = $user->staffId ?? $user->id;
                Room::where('id', $task->room_id)->update(['housekeeping_status' => 'inspected', 'last_inspected_by' => $user->staffId ?? $user->id]);
            }
        }
        if (array_key_exists('assigned_to', $validated)) {
            $task->assigned_to = $validated['assigned_to'];
            $task->assigned_at = $validated['assigned_to'] ? now() : null;
        }
        if (array_key_exists('checklist', $validated)) $task->checklist = $validated['checklist'];
        if (array_key_exists('issues_found', $validated)) $task->issues_found = $validated['issues_found'];
        if (array_key_exists('notes', $validated)) $task->notes = $validated['notes'];

        $task->save();
        AuditService::log('housekeeping.task_updated', $user->id, 'housekeeping_task', $task->id, null, ['status' => $task->status], null, $request);

        return response()->json(['success' => true, 'data' => $task->load('room'), 'message' => 'Task updated.']);
    }
}
