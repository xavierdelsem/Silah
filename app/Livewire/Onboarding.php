<?php

namespace App\Livewire;

use App\Models\Family;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

class Onboarding extends Component
{
    public string $familyName = '';
    public string $inviteCode = '';

    /**
     * Redirect users who are already in a family.
     */
    public function mount()
    {
        if (Auth::user()->family_id) {
            return redirect()->route('dashboard');
        }
    }

    /**
     * Create a new family and assign the user as a member.
     */
    public function store()
    {
        $this->validate([
            'familyName' => 'required|string|min:2|max:255',
        ]);

        $family = Family::create([
            'name' => $this->familyName,
            'invite_code' => strtoupper(Str::random(8)),
        ]);

        Auth::user()->update([
            'family_id' => $family->id,
        ]);

        return redirect()->route('dashboard');
    }

    /**
     * Join an existing family using an invite code.
     */
    public function join()
    {
        $this->validate([
            'inviteCode' => 'required|string',
        ]);

        $family = Family::where('invite_code', strtoupper($this->inviteCode))->first();

        if (! $family) {
            $this->addError('inviteCode', __('The invite code you entered is invalid.'));
            return;
        }

        Auth::user()->update([
            'family_id' => $family->id,
        ]);

        return redirect()->route('dashboard');
    }

    #[Title('Welcome to FamilyHub')]
    public function render()
    {
        return view('livewire.onboarding');
    }
}