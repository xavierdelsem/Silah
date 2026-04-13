<?php

namespace App\Http\Controllers;

use App\Models\Family;
use App\Models\Meal;
use App\Models\Task;
use App\Models\MealPlan;
use Illuminate\Http\Request;
use App\Models\ShoppingListItem;
use App\Events\ShoppingListUpdated;
use Illuminate\Support\Str;

class FamilyController extends Controller
{
    /**
     * Create a new family group and generate an invite code.
     */
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);

        $family = Family::create([
            'name' => $request->name,
            'invite_code' => strtoupper(Str::random(8)),
        ]);

        $request->user()->update(['family_id' => $family->id]);

        return back()->with('success', 'Family created! Invite code: ' . $family->invite_code);
    }

    /**
     * Join a family using an invite code.
     */
    public function join(Request $request)
    {
        $request->validate(['invite_code' => 'required|string|exists:families,invite_code']);

        $family = Family::where('invite_code', $request->invite_code)->firstOrFail();
        $request->user()->update(['family_id' => $family->id]);

        return back()->with('success', "Welcome to the {$family->name} family!");
    }

    /**
     * Magic Meal Planner: Add meal and auto-populate shopping list.
     */
    public function addMealPlan(Request $request)
    {
        $request->validate([
            'meal_name' => 'required|string',
            'planned_at' => 'required|date'
        ]);

        $user = $request->user();
        $meal = Meal::where('name', $request->meal_name)->first();

        if (!$meal) {
            return back()->withErrors(['meal_name' => 'Meal not found in lookup table.']);
        }

        // Create the Meal Plan entry
        $user->family->mealPlans()->create([
            'meal_id' => $meal->id,
            'planned_at' => $request->planned_at,
        ]);

        // Populate shopping list from ingredients
        foreach ($meal->ingredients as $ingredient) {
            $item = $user->family->shoppingList()->create([
                'name' => $ingredient['name'],
                'category' => $ingredient['category'] ?? 'General',
            ]);
            
            broadcast(new ShoppingListUpdated($item))->toOthers();
        }

        return back()->with('success', 'Meal added and shopping list updated!');
    }

    /**
     * Bounty Board: Claim a task globally.
     */
    public function claimTask(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        if ($task->claimed_by) {
            return response()->json(['message' => 'Task already claimed'], 422);
        }

        $task->update([
            'claimed_by' => $request->user()->id,
            'status' => 'in-progress'
        ]);

        return response()->json($task->load('claimant'));
    }

    /**
     * Personal Agenda: Store a private task for the user.
     */
    public function storePersonalTask(Request $request)
    {
        $request->validate(['title' => 'required|string|max:255']);

        $request->user()->personalTasks()->create([
            'title' => $request->title,
        ]);

        return back()->with('success', 'Personal task added.');
    }
}