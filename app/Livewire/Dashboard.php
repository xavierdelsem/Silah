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
    public $servingSize = 1;
    public $personalTaskTitle = '';
    public $newTaskTitle = '';
    public $newGroceryName = '';
    public $newGroceryCategory = 'General';
    public $reminderBody = '';
    public $messageContent = '';

    public $familyName = '';
    public $inviteCode = '';
    public $familyId;
    public $deletingId;
    public $deletingType;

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

    public function confirmDelete($id, $type)
    {
        $this->deletingId = $id;
        $this->deletingType = $type;
        $this->modal('confirm-deletion')->show();
    }

    public function deleteItem()
    {
        $user = Auth::user();
        
        switch ($this->deletingType) {
            case 'grocery':
                $item = $user->family->shoppingList()->find($this->deletingId);
                if ($item) {
                    $item->delete();
                    broadcast(new ShoppingListUpdated($item))->toOthers();
                }
                break;
            case 'task':
                $user->family->tasks()->where('id', $this->deletingId)->delete();
                break;
            case 'meal':
                $mealPlan = $user->family->mealPlans()->with('meal')->find($this->deletingId);

                if ($mealPlan && $mealPlan->meal) {
                    $ingredientNames = collect($mealPlan->meal->ingredients)->pluck('name');

                    // Remove matching ingredients from the grocery list that haven't been bought yet
                    $user->family->shoppingList()
                        ->whereIn('name', $ingredientNames)
                        ->where('is_bought', false)
                        ->delete();
                }

                $user->family->mealPlans()->where('id', $this->deletingId)->delete();
                break;
            case 'reminder':
                $user->family->reminders()->where('id', $this->deletingId)->delete();
                break;
            case 'personal_task':
                $user->personalTasks()->where('id', $this->deletingId)->delete();
                break;
        }

        $this->deletingId = null;
        $this->deletingType = null;

        $this->modal('confirm-deletion')->close();
    }

    public function addMeal()
    {
        $this->validate([
            'mealName' => 'required|string',
            'servingSize' => 'required|integer|min:1',
        ]);
        
        $user = Auth::user();

        // Try to find the meal locally first (case-insensitive search)
        $meal = Meal::where('name', 'like', $this->mealName)->first();

        if (! $meal || empty($meal->ingredients)) {
            // "Magic" part: Search online (using Spoonacular API)
            $apiKey = config('services.spoonacular.key');
            
            $searchResponse = Http::withoutVerifying()->get("https://api.spoonacular.com/recipes/complexSearch", [
                'query' => $this->mealName,
                'number' => 1,
                'apiKey' => $apiKey,
            ]);

            if ($searchResponse->successful() && isset($searchResponse->json()['results'][0])) {
                $recipeId = $searchResponse->json()['results'][0]['id'];
                $detailsResponse = Http::withoutVerifying()->get("https://api.spoonacular.com/recipes/{$recipeId}/information", [
                    'apiKey' => $apiKey,
                ]);

                if ($detailsResponse->successful()) {
                    $remoteMeal = $detailsResponse->json();
                    $ingredients = [];
                    $baseServings = $remoteMeal['servings'] ?: 1;

                    foreach ($remoteMeal['extendedIngredients'] as $ing) {
                        // Calculate base amount for 1 serving so we can scale it later
                        $baseAmount = $ing['amount'] / $baseServings;
                        $unit = $ing['unit'] ?? '';
                        
                        // Store in "Ingredient : Quantity" format for the dashed layout
                        $fullName = "{$ing['name']} : {$baseAmount} {$unit}";
                        
                        $ingredients[] = [
                            'name' => $fullName,
                            'category' => $ing['aisle'] ?? 'General'
                        ];
                    }

                    $meal = Meal::updateOrCreate(
                        ['name' => $remoteMeal['title']],
                        ['ingredients' => $ingredients]
                    );
                }
            } else {
                $meal = $meal ?? Meal::create(['name' => $this->mealName, 'ingredients' => []]);
            }
        }

        // Prevent adding the same meal to the plan on the same day
        $alreadyPlanned = $user->family->mealPlans()
            ->where('meal_id', $meal->id)
            ->where('planned_at', now()->toDateString())
            ->exists();

        if ($alreadyPlanned) {
            $this->addError('mealName', 'This meal is already on today\'s plan!');
            return;
        }

        $user->family->mealPlans()->create([
            'meal_id' => $meal->id,
            'planned_at' => now()->toDateString(),
        ]);

        $ingredients = $meal->ingredients ?? [];
        foreach ($ingredients as $ingredient) {
            $name = $ingredient['name'];

            // Scale the "Base Amount" to the requested "Serving No."
            if (str_contains($name, ' : ')) {
                [$ingName, $measure] = explode(' : ', $name, 2);
                $calculatedMeasure = $this->calculateQuantity($measure, $this->servingSize);
                $name = "{$ingName} : {$calculatedMeasure}";
            }

            $item = $user->family->shoppingList()->create([
                'name' => $name,
                'category' => $ingredient['category'] ?? 'General',
            ]);
            
            broadcast(new ShoppingListUpdated($item))->toOthers();
        }

        $this->mealName = '';
        $this->servingSize = 1;
    }

    private function calculateQuantity($measure, $multiplier)
    {
        // Regex finds numbers (integers or decimals) within the unit string
        return preg_replace_callback('/(\d+(\.\d+)?)/', function($matches) use ($multiplier) {
            $newValue = $matches[0] * $multiplier;
            // Keep it clean: show as integer if possible, otherwise round to 2 decimals
            return (floor($newValue) == $newValue) ? (int)$newValue : round($newValue, 2);
        }, $measure);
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