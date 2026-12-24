<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Settings;
use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingsRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Schema-driven admin settings (SRS 34): one page per registry group.
 */
class SettingsController extends Controller
{
    public function __construct(private readonly Settings $settings) {}

    public function index(): RedirectResponse
    {
        $first = array_key_first(SettingsRegistry::groups());

        abort_if($first === null, 404);

        return to_route('admin.settings.show', ['group' => $first]);
    }

    public function show(string $group): Response
    {
        $definitions = SettingsRegistry::group($group);

        abort_if($definitions === null, 404);

        return Inertia::render('admin/settings/show', [
            'group' => $group,
            'groups' => array_keys(SettingsRegistry::groups()),
            'fields' => array_map(fn (SettingDefinition $definition): array => [
                'key' => $definition->key,
                'type' => $definition->type,
                'value' => $definition->sensitive ? null : $this->settings->get($group, $definition->key),
                'default' => $definition->sensitive ? null : $definition->default,
                'sensitive' => $definition->sensitive,
                'options' => $definition->options,
                'has_value' => $this->settings->isOverridden($group, $definition->key),
            ], $definitions),
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        abort_if(SettingsRegistry::group($group) === null, 404);

        $values = $request->input('values');
        /** @var User $admin */
        $admin = $request->user();

        $this->settings->update($group, is_array($values) ? $values : [], $admin);

        return back()->with('success', __('settings.saved'));
    }
}
