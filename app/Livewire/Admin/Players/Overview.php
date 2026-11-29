<?php

namespace App\Livewire\Admin\Players;

use App\Livewire\Forms\UserForm;
use App\Models\Admin;
use App\Models\Forum\Post;
use App\Models\Player;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use Livewire\Component;

class Overview extends Component
{
    public Collection $subscribers;
    public UserForm $user_form;
    public bool $show_email = false;
    public string $carbon_sub = 'now';
    public string $orderBy = 'name';
    public bool $asc = true;

    public function mount(): void
    {
        $this->show_email = auth()->user()->isAdmin();
        $this->loadUsersList();
    }

    private function loadUsersList(): void
    {
        $date_filter = \Illuminate\Support\Facades\Date::now()->sub($this->carbon_sub);
        $admin_ids = Admin::all()->pluck('user_id')->toArray();
        $this->subscribers = User::query()
            ->select(['id', 'name', 'email', 'contact_nr', 'last_game'])
            ->whereNotIn('id', $admin_ids)
            ->where('last_game', '<', $date_filter)
            ->withCount(['games', 'players'])
            ->with([
                'players' => fn (Relation $q) => $q
                    ->orderByDesc('team_id')
                    ->with(['team' => fn ($t) => $t->select(['id', 'name'])])
                    ->take(1),
            ])
            ->orderBy($this->orderBy, $this->asc ? 'asc' : 'desc')
            ->get();
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.admin.players.overview')->with([
            'users' => $this->subscribers,
        ]);
    }

    public function updatedCarbonSub($value): void
    {
        $this->carbon_sub = $value;
        $this->loadUsersList();
    }

    public function sortColumn(string $orderBy): void
    {
        if (Str::contains('last_game|games_count|players_count', $orderBy)) {
            $this->orderBy === $orderBy ? ($this->asc = !$this->asc) : ($this->asc = false);
        } else {
            $this->orderBy === $orderBy ? ($this->asc = !$this->asc) : ($this->asc = true);
        }
        $this->orderBy = $orderBy;
        $this->loadUsersList();
    }

    public function deleteUser(int $id): void
    {
        $user = User::query()->findOrFail($id);
        if ($user->games()->count()) {
            session()->flash(
                'status',
                $user->name . ' has registered games and can not be deleted',
            );
        } else {
            $user->players()->each(function (Player $q): void {
                $q->position()->delete();
                $q->rank()->delete();
            });
            $user->players()->delete();
            $user->venue()->count() ?? $user->venue()->update(['user_id' => null]);
            $user->visits()->delete();
            $user->comments()->delete();
            $user->posts()->count() ??
                $user->posts()->each(fn (Post $q) => $q->update(['user_id' => 1]));
            $user->chatMessages()->delete();
            $user->chatRooms()->delete();
            $user->delete();

            session()->flash('status', $user->name . ' has been deleted');
            $this->loadUsersList();
        }
    }

    public function editUser(int $user_id): void
    {
        $user = User::query()->find($user_id);
        $this->user_form->setUser($user);
    }

    public function editUserUpdate(): void
    {
        $this->user_form->updateForUsersOverview();
        $this->resetUser();
    }

    public function resetUser(): void
    {
        $this->user_form->setUser(new User());
        $this->user_form->resetErrorBag(['name', 'email', 'contact_nr']);
        $this->loadUsersList();
    }
}
