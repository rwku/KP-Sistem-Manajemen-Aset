<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\Register;
use App\Filament\Pages\Auth\RequestPasswordReset;
use App\Filament\Pages\Auth\ResetPassword;
use App\Filament\Pages\Auth\SelectRole;
use App\Filament\Pages\Auth\VerifyOtp;
use App\Filament\Widgets\AssetStatusChart;
use App\Filament\Widgets\AssetValuationByCategoryChart;
use App\Filament\Widgets\DashboardHeaderWidget;
use App\Filament\Widgets\MaintenanceTerbaruWidget;
use App\Filament\Widgets\PeminjamanAktifWidget;
use App\Filament\Widgets\RingkasanSatkerDepresiasiWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use App\Http\Middleware\EnsureActiveRoleSelected;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->registration(Register::class)
            ->passwordReset(RequestPasswordReset::class, ResetPassword::class)
            ->routes(function (): void {
                Route::get('/verify-otp', VerifyOtp::class)->name('auth.verify-otp');
                Route::get('/select-role', SelectRole::class)
                    ->middleware([Authenticate::class])
                    ->name('auth.select-role');
            })
            ->userMenuItems([
                Action::make('switch_role')
                    ->label(function (): string {
                        $user = auth()->user();
                        $label = $user instanceof User ? $user->active_role_label : null;

                        return $label
                            ? "Ganti Jabatan ({$label})"
                            : 'Ganti Jabatan';
                    })
                    ->icon('heroicon-o-arrows-right-left')
                    ->url(fn (): string => route('filament.admin.auth.select-role'))
                    ->visible(function (): bool {
                        $user = auth()->user();

                        return $user instanceof User && $user->hasMultipleRoleAssignments();
                    }),
            ])
            ->brandName('Sistem Manajemen Aset')
            ->brandLogoHeight('2rem')
            ->favicon(asset('images/logo-unsada.png'))
            ->colors([
                'primary' => Color::Blue,
                'gray' => Color::Slate,
                'info' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
            ])
            ->darkMode(true)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Manajemen Aset')
                    ->icon('heroicon-o-cube'),
                NavigationGroup::make()
                    ->label('Maintenance')
                    ->icon('heroicon-o-wrench-screwdriver'),
                NavigationGroup::make()
                    ->label('Master Data')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label('Pengguna & Akses')
                    ->icon('heroicon-o-users')
                    ->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                DashboardHeaderWidget::class,
                StatsOverviewWidget::class,
                AssetStatusChart::class,
                AssetValuationByCategoryChart::class,
                PeminjamanAktifWidget::class,
                MaintenanceTerbaruWidget::class,
                RingkasanSatkerDepresiasiWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureActiveRoleSelected::class,
            ]);
    }
}
