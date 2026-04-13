<?php

namespace App\Livewire;

use App\Models\Family;
use App\Models\Meal;
use App\Models\Task;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Events\ShoppingListUpdated;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public $mealName = '';
    public $personalTaskTitle = '';
    public $newTaskTitle = '';
    public $newGroceryName = '';
    public $newGroceryCategory = 'General';
    public $reminderBody = '';
    public $messageContent = '';

    public $familyName = '';
    public $inviteCode = '';
    public $familyId;

    public function mount()
    {
        if (! Auth::user()->family_id) {
            return redirect()->route('onboarding');
        }

        $this->familyId = Auth::user()->family_id;
    }

    /**
     * Listen for real-time grocery updates via Echo.
     */
    #[On('echo-private:family.{familyId},ShoppingListUpdated')]
    public function refreshGroceryList()
    {
        // Livewire automatically re-renders when state changes or events fire
    }

    public function addTask()
    {
        $this->validate(['newTaskTitle' => 'required|string|max:255']);

        Auth::user()->family->tasks()->create([
            'title' => $this->newTaskTitle,
        ]);

        $this->newTaskTitle = '';
    }

    public function claimTask(Task $task)
    {
        if ($task->claimed_by || $task->family_id !== Auth::user()->family_id) {
            return;
        }

        $task->update([
            'claimed_by' => Auth::id(),
            'status' => 'in-progress'
        ]);
    }

    public function addGroceryItem()
    {
        $this->validate(['newGroceryName' => 'required|string|max:255']);

        $item = Auth::user()->family->shoppingList()->create([
            'name' => $this->newGroceryName,
            'category' => $this->newGroceryCategory,
        ]);

        broadcast(new ShoppingListUpdated($item))->toOthers();
        $this->newGroceryName = '';
    }

    public function toggleGroceryItem($id)
    {
        $item = Auth::user()->family->shoppingList()->findOrFail($id);
        $item->update(['is_bought' => ! $item->is_bought]);
        broadcast(new ShoppingListUpdated($item))->toOthers();
    }

    public function deleteGroceryItem($id)
    {
        Auth::user()->family->shoppingList()->where('id', $id)->delete();
    }

    public function addMeal()
    {
        $this->validate(['mealName' => 'required|string']);
        
        $user = Auth::user();

        // Try to find the meal locally first (case-insensitive search)
        $meal = Meal::where('name', 'ilike', $this->mealName)->first();

        if (! $meal || empty($meal->ingredients)) {
            // "Magic" part: Search online (using TheMealDB free API)
            $response = Http::get("https://www.themealdb.com/api/json/v1/1/search.php", [
                's' => $this->mealName
            ]);

            if ($response->successful() && isset($response->json()['meals'][0])) {
                $remoteMeal = $response->json()['meals'][0];
                $ingredients = [];

                for ($i = 1; $i <= 20; $i++) {
                    $name = $remoteMeal["strIngredient{$i}"];
                    if ($name && trim($name) !== "") {
                        $ingredients[] = ['name' => $name, 'category' => 'General'];
                    }
                }

                $meal = Meal::updateOrCreate(
                    ['name' => $remoteMeal['strMeal']],
                    ['ingredients' => $ingredients]
                );
            } else {
                $meal = $meal ?? Meal::create(['name' => $this->mealName, 'ingredients' => []]);
            }
        }

        $user->family->mealPlans()->create([
            'meal_id' => $meal->id,
            'planned_at' => now()->toDateString(),
        ]);

        $ingredients = $meal->ingredients ?? [];
        foreach ($ingredients as $ingredient) {
            $item = $user->family->shoppingList()->create([
                'name' => $ingredient['name'],
                'category' => $ingredient['category'] ?? 'General',
            ]);
            
            broadcast(new ShoppingListUpdated($item))->toOthers();
        }

        $this->mealName = '';
    }

    public function addPersonalTask()
    {
        $this->validate(['personalTaskTitle' => 'required|string|max:255']);

        Auth::user()->personalTasks()->create([
            'title' => $this->personalTaskTitle,
        ]);

        $this->personalTaskTitle = '';
    }

    public function addReminder()
    {
        $this->validate(['reminderBody' => 'required|string|max:255']);

        Auth::user()->family->reminders()->create([
            'body' => $this->reminderBody,
        ]);

        $this->reminderBody = '';
    }

    public function deleteReminder($id)
    {
        Auth::user()->family->reminders()->where('id', $id)->delete();
    }

    public function sendMessage()
    {
        $this->validate(['messageContent' => 'required|string|max:1000']);

        Auth::user()->family->messages()->create([
            'user_id' => Auth::id(),
            'content' => $this->messageContent,
        ]);

        $this->messageContent = '';
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.dashboard', [
            'family' => $user->family,
            'tasks' => $user->family->tasks()->with('claimant')->latest()->get(),
            'groceryList' => $user->family->shoppingList()
                ->orderBy('is_bought')
                ->orderBy('category')
                ->get(),
            'mealPlans' => $user->family->mealPlans()
                ->with('meal')
                ->where('planned_at', '>=', now()->toDateString())
                ->get(),
            'personalTasks' => $user->personalTasks()->latest()->get(), // Ensure personalTasks relationship is loaded
            'reminders' => $user->family->reminders()->latest()->get(),
            'messages' => $user->family->messages()
                ->with('user')
                ->latest()
                ->take(30)
                ->get()
                ->reverse(),
        ]);
    }
}