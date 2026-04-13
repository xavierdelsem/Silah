<div class="flex flex-col items-center justify-center min-h-screen bg-gray-100 p-4">
    <div class="bg-white p-8 rounded-xl shadow-md w-full max-w-md">
        <h1 class="text-2xl font-bold mb-6 text-center">Welcome to FamilyHub</h1>
        <p class="text-gray-600 text-center mb-6">It looks like you're not part of a family yet. Let's get you set up!
        </p>

        <form wire:submit.prevent="store" class="mb-6">
            <label for="create_family_name" class="block text-sm font-medium text-gray-700 mb-1">Create a New
                Family</label>
            <input type="text" id="create_family_name" name="name" wire:model="familyName"
                class="w-full border-gray-300 rounded-md shadow-sm p-2 mb-2 text-amber-600"
                placeholder="e.g., The Robinsons" required />
            @error('familyName') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            <button type="submit"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-md transition duration-150 ease-in-out">
                Start New Family
            </button>
        </form>

        <div class="border-t border-gray-200 pt-6 mt-6">
            <form wire:submit.prevent="join" class="mb-6">
                <label for="join_family_code" class="block text-sm font-medium text-gray-700 mb-1">Join an Existing
                    Family</label>
                <input type="text" id="join_family_code" name="invite_code" wire:model="inviteCode"
                    class="w-full border-gray-300 rounded-md shadow-sm p-2 mb-2 text-amber-600"
                    placeholder="e.g., ABC123XY" required />
                @error('inviteCode') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                <button type="submit"
                    class="w-full bg-gray-800 hover:bg-gray-900 text-white font-bold py-2 px-4 rounded-md transition duration-150 ease-in-out">
                    Join Family
                </button>
            </form>
        </div>
    </div>
</div>