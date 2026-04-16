<div class="p-6 space-y-8">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ $family->name }}</flux:heading>
            <flux:text variant="subtle">Invite Code: <span
                    class="font-mono font-bold text-zinc-800 dark:text-zinc-200">{{ $family->invite_code }}</span>
            </flux:text>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Bounty Board (Global Tasks) -->
        <flux:card id="tasks">
            <div class="flex items-center justify-between mb-4">
                <flux:heading size="lg">Task Board</flux:heading>
                <flux:badge variant="neutral">{{ $tasks->count() }} Tasks</flux:badge>
            </div>

            <form wire:submit="addTask" class="flex gap-2 mb-4">
                <flux:input wire:model="newTaskTitle" placeholder="Post a new bounty..." size="sm" class="flex-1" />
                <flux:button type="submit" variant="subtle" size="sm" icon="plus" />
            </form>

            <div class="space-y-3">
                @forelse ($tasks as $task)
                    <div
                        class="flex items-center justify-between p-3 border rounded-lg border-zinc-200 dark:border-zinc-700">
                        <div>
                            <flux:text class="font-medium">{{ $task->title }}</flux:text>
                            @if($task->claimed_by)
                                <flux:text size="sm" variant="subtle">Claimed by {{ $task->claimant->name }}</flux:text>
                            @else
                                <flux:badge size="sm" color="green">Open</flux:badge>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            @unless($task->claimed_by)
                                <flux:button size="sm" variant="primary" wire:click="claimTask({{ $task->id }})">Claim
                                </flux:button>
                            @endunless
                            <flux:button variant="ghost" size="sm" icon="trash"
                                wire:click="confirmDelete({{ $task->id }}, 'task')" />
                        </div>
                    </div>
                @empty
                    <flux:text variant="subtle" class="text-center italic">No global tasks available.</flux:text>
                @endforelse
            </div>
        </flux:card>

        <!-- Grocery List -->
        <flux:card id="grocery-list">
            <div class="flex items-center justify-between mb-4">
                <flux:heading size="lg">Smart Grocery List</flux:heading>
                <flux:icon.shopping-cart class="text-zinc-400" />
            </div>

            <form wire:submit="addGroceryItem" class="flex gap-2 mb-4">
                <flux:input wire:model="newGroceryName" placeholder="Add item..." size="sm" class="flex-1" />
                <flux:button type="submit" variant="subtle" size="sm">Add</flux:button>
            </form>

            <div class="max-h-64 overflow-y-auto space-y-2 custom-scrollbar pr-2">
                @forelse ($groceryList as $item)
                    <div class="flex items-center justify-between group">
                        <div class="flex items-center gap-3 flex-1 mr-4">
                            <flux:checkbox wire:click="toggleGroceryItem({{ $item->id }})" :checked="$item->is_bought" />
                            <div
                                class="flex items-center flex-1 min-w-0 {{ $item->is_bought ? 'line-through opacity-50' : '' }}">
                                @if(str_contains($item->name, ' : '))
                                    @php [$ing, $qty] = explode(' : ', $item->name, 2); @endphp
                                    <flux:text class="font-medium shrink-0">{{ $ing }}</flux:text>
                                    <flux:text size="xs" variant="subtle" class="ml-2 shrink-0">({{ $item->category }})
                                    </flux:text>
                                    <div class="flex-1 border-b border-dashed border-zinc-300 dark:border-zinc-700 mx-2 mb-1">
                                    </div>
                                    <flux:text variant="subtle" class="font-mono text-xs shrink-0">{{ $qty }}</flux:text>
                                @else
                                    <flux:text class="font-medium">{{ $item->name }}</flux:text>
                                    <flux:text size="xs" variant="subtle" class="ml-2">({{ $item->category }})</flux:text>
                                @endif
                            </div>
                        </div>
                        <flux:button variant="ghost" size="sm" icon="trash" class="opacity-0 group-hover:opacity-100"
                            wire:click="confirmDelete({{ $item->id }}, 'grocery')" />
                    </div>
                @empty
                    <flux:text variant="subtle" class="text-center italic">Your shopping list is empty.</flux:text>
                @endforelse
            </div>
        </flux:card>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Meal Planner -->
        <flux:card id="meal-planner" class="lg:col-span-2">
            <flux:heading size="lg" class="mb-4">Magic Meal Planner</flux:heading>

            <form wire:submit="addMeal" class="flex items-center gap-2 mb-6">
                <div class="flex-grow">
                    <flux:input wire:model="mealName" placeholder="Enter meal name (e.g., Pasta Carbonara)" />
                </div>
                <div class="w-24 shrink-0">
                    <flux:input type="number" wire:model="servingSize" min="1" title="Number of persons to serve" />
                </div>
                <flux:button type="submit" variant="primary" class="shrink-0">Add to Plan</flux:button>
            </form>

            @error('mealName') <p class="text-red-500 text-xs mb-4 -mt-4">{{ $message }}</p> @enderror

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($mealPlans as $plan)
                    <div
                        class="p-4 border rounded-xl bg-zinc-50 dark:bg-zinc-800 border-zinc-200 dark:border-zinc-700 relative group">
                        <div class="flex justify-between items-start">
                            <div>
                                <flux:text size="xs" variant="subtle" class="uppercase tracking-wider font-bold">
                                    {{ \Carbon\Carbon::parse($plan->planned_at)->format('l, M j') }}
                                </flux:text>
                                <flux:heading size="md">{{ $plan->meal->name }}</flux:heading>
                            </div>
                            <flux:button variant="ghost" size="xs" icon="trash" class="opacity-0 group-hover:opacity-100"
                                wire:click="confirmDelete({{ $plan->id }}, 'meal')" />
                        </div>
                    </div>
                @endforeach
            </div>
        </flux:card>

        <!-- Global Reminder Board -->
        <flux:card>
            <flux:heading size="lg" class="mb-4">Global Reminders</flux:heading>

            <form wire:submit="addReminder" class="mb-4">
                <flux:input wire:model="reminderBody" placeholder="Broadcast a reminder..." size="sm">
                    <x-slot name="append">
                        <flux:button size="sm" variant="ghost" icon="megaphone" wire:click="addReminder" />
                    </x-slot>
                </flux:input>
            </form>

            <div class="space-y-2">
                @forelse ($reminders as $reminder)
                    <div
                        class="flex items-center justify-between p-2 bg-amber-50 dark:bg-amber-900/20 border-l-4 border-amber-400 rounded">
                        <flux:text size="sm" class="text-amber-900 dark:text-amber-100">{{ $reminder->body }}</flux:text>
                        <flux:button variant="ghost" size="xs" icon="x-mark"
                            wire:click="confirmDelete({{ $reminder->id }}, 'reminder')" />
                    </div>
                @empty
                    <flux:text variant="subtle" class="text-center italic text-xs">No global reminders.</flux:text>
                @endforelse
            </div>
        </flux:card>
    </div>

    <div class="grid grid-cols-1 gap-6">
        <!-- Retro Message Board -->
        <div class="bg-zinc-900 border-4 border-zinc-700 rounded-lg p-4 font-mono shadow-2xl">
            <div class="flex items-center gap-2 mb-4 border-b border-zinc-700 pb-2">
                <div class="w-3 h-3 rounded-full bg-red-500"></div>
                <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                <div class="w-3 h-3 rounded-full bg-green-500"></div>
                <span class="text-zinc-500 text-xs ml-2">FAMILY_COMM_LINK_v1.0.sh</span>
            </div>

            <div class="h-64 overflow-y-auto mb-4 space-y-1 text-sm custom-scrollbar">
                @foreach($messages as $msg)
                    <div>
                        <span class="text-zinc-500">[{{ $msg->created_at->format('H:i') }}]</span>
                        <span
                            class="{{ $msg->user_id === auth()->id() ? 'text-blue-400' : 'text-green-400' }} font-bold">{{ $msg->user->name }}:</span>
                        <span class="text-zinc-100">{{ $msg->content }}</span>
                    </div>
                @endforeach
            </div>

            <form wire:submit="sendMessage" class="flex gap-2 border-t border-zinc-700 pt-4">
                <span class="text-green-500 font-bold">$</span>
                <input type="text" wire:model="messageContent"
                    class="flex-1 bg-transparent border-none text-zinc-100 focus:ring-0 p-0 text-sm"
                    placeholder="Type message and hit ENTER..." autocomplete="off" />
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-1">
        <!-- Personal Agenda -->
        <flux:card>
            <flux:heading size="lg" class="mb-4">My Private Agenda</flux:heading>

            <form wire:submit="addPersonalTask" class="mb-4">
                <flux:input wire:model="personalTaskTitle" placeholder="Private reminder..." size="sm"
                    @keydown.enter="$wire.addPersonalTask()">
                    <x-slot name="append">
                        <flux:button size="sm" variant="ghost" icon="plus" wire:click="addPersonalTask" />
                    </x-slot>
                </flux:input>
            </form>

            <div class="space-y-2">
                @forelse ($personalTasks as $pTask)
                    <div
                        class="flex items-center justify-between p-2 rounded hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors group">
                        <div class="flex items-center gap-2">
                            <flux:checkbox :checked="$pTask->is_completed" />
                            <flux:text size="sm">{{ $pTask->title }}</flux:text>
                        </div>
                        <flux:button variant="ghost" size="xs" icon="trash" class="opacity-0 group-hover:opacity-100"
                            wire:click="confirmDelete({{ $pTask->id }}, 'personal_task')" />
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-8 opacity-50">
                        <flux:icon.clipboard class="mb-2" />
                        <flux:text size="sm">No personal tasks</flux:text>
                    </div>
                @endforelse
            </div>
        </flux:card>
    </div>

    <flux:modal name="confirm-deletion" variant="modal" class="md:max-w-sm" backdrop-blur>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Are you sure?</flux:heading>
                <flux:text variant="subtle">This action cannot be undone. The selected item will be permanently removed
                    from the family board.</flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteItem">Delete Item</flux:button>
            </div>
        </div>
    </flux:modal>
</div>