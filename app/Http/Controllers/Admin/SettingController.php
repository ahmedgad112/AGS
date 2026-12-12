<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\Media;
use App\Services\MediaService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function __construct(private SettingsService $settings, private MediaService $media) {}

    public function edit(): Response
    {
        $values = [];

        foreach (SettingsRequest::TEXT_KEYS as $key) {
            $values[$key] = $this->settings->get($key, '');
        }

        return Inertia::render('admin/Settings', [
            'settings' => [...$values, 'default_currency' => $values['default_currency'] ?: 'EGP'],
        ]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $values = Arr::only($request->validated(), SettingsRequest::TEXT_KEYS);

        if ($request->hasFile('logo')) {
            $previous = Media::query()->whereKey($this->settings->get('logo_media_id'))->first();
            $values['logo_media_id'] = $this->media->storeImage($request->file('logo'), 'branding')->id;
        }

        $this->settings->set($values);

        if (isset($previous)) {
            $this->media->delete($previous);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.settings.updated')]);

        return to_route('admin.settings.edit');
    }
}
