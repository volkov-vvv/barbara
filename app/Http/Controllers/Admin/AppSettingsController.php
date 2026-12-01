<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAppSettingsRequest;
use App\Services\AppSettings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AppSettingsController extends Controller
{
    public function __construct(
        private readonly AppSettings $settings,
    ) {}

    public function edit(): Response
    {
        return Inertia::render('admin/Settings', [
            'settings' => [
                'registration_allow_role_selection' => $this->settings->allowRegistrationRoleSelection(),
            ],
        ]);
    }

    public function update(UpdateAppSettingsRequest $request): RedirectResponse
    {
        $this->settings->setAllowRegistrationRoleSelection(
            (bool) $request->validated('registration_allow_role_selection'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Settings updated.')]);

        return to_route('admin.settings.edit');
    }
}
