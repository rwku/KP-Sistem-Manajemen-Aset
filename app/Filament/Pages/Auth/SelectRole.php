<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Models\UserRoleSatker;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;

class SelectRole extends SimplePage
{
    protected string $view = 'filament.pages.auth.select-role';

    public function mount(): void
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            $this->redirect(filament()->getLoginUrl(), navigate: false);

            return;
        }

        $assignments = $user->availableRoleAssignments();

        if ($assignments->count() <= 1) {
            if ($assignments->count() === 1) {
                $user->setActiveRoleAssignment($assignments->first());
            } else {
                $user->clearActiveRoleAssignment();
            }

            $this->redirect(Filament::getUrl(), navigate: false);
        }
    }

    public function hasLogo(): bool
    {
        return false;
    }

    public function getMaxWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function getTitle(): string|Htmlable
    {
        return 'Pilih Jabatan Aktif — Sistem Manajemen Aset';
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return null;
    }

    /**
     * @return Collection<int, UserRoleSatker>
     */
    public function getAssignmentsProperty(): Collection
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return new Collection;
        }

        return $user->availableRoleAssignments();
    }

    public function getCurrentAssignmentIdProperty(): ?int
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || session(User::ROLE_SELECTION_PENDING_SESSION_KEY) === true) {
            return null;
        }

        return $user->activeRoleAssignment()?->id;
    }

    public function getIsPendingSelectionProperty(): bool
    {
        return session(User::ROLE_SELECTION_PENDING_SESSION_KEY) === true;
    }

    public function selectAssignment(int $assignmentId): void
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            $this->redirect(filament()->getLoginUrl(), navigate: false);

            return;
        }

        $assignment = $user->availableRoleAssignments()->firstWhere('id', $assignmentId);

        if (! $assignment instanceof UserRoleSatker) {
            Notification::make()
                ->title('Jabatan tidak valid')
                ->body('Penugasan yang dipilih tidak ditemukan atau sudah dinonaktifkan.')
                ->danger()
                ->send();

            return;
        }

        $user->setActiveRoleAssignment($assignment);

        Notification::make()
            ->title('Jabatan aktif dipilih')
            ->body("Anda masuk sebagai {$assignment->label_ringkas}.")
            ->success()
            ->send();

        $this->redirect(Filament::getUrl(), navigate: false);
    }

    public function logout(): void
    {
        $user = Filament::auth()->user();

        if ($user instanceof User) {
            $user->clearActiveRoleAssignment();
        }

        Filament::auth()->logout();
        session()->invalidate();
        session()->regenerateToken();

        $this->redirect(filament()->getLoginUrl(), navigate: false);
    }
}
