<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMenuSettingRequest;
use App\Models\MenuSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MenuSettingController extends Controller
{
    public function edit(): View
    {
        $setting = MenuSetting::find(1);

        return view('admin.settings.edit', compact('setting'));
    }

    public function update(UpdateMenuSettingRequest $request): RedirectResponse
    {
        $uploadedPaths = [];
        $oldPaths = [];

        try {
            foreach (['logo', 'banner'] as $field) {
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store('menu/'.$field, 'public');

                    if (! $path) {
                        throw ValidationException::withMessages([$field => 'Görsel yüklenemedi. Tekrar deneyiniz.']);
                    }

                    $uploadedPaths[$field] = $path;
                }
            }

            DB::transaction(function () use ($request, $uploadedPaths, &$oldPaths) {
                MenuSetting::firstOrCreate(['id' => 1]);
                $setting = MenuSetting::whereKey(1)->lockForUpdate()->firstOrFail();

                foreach (['logo', 'banner'] as $field) {
                    if (isset($uploadedPaths[$field]) || $request->boolean('remove_'.$field)) {
                        if ($setting->$field) {
                            $oldPaths[] = $setting->$field;
                        }

                        $setting->$field = $uploadedPaths[$field] ?? null;
                    }
                }

                $setting->save();
            });
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        foreach ($oldPaths as $path) {
            if (! Storage::disk('public')->delete($path)) {
                return redirect()->route('admin.settings.edit')->with('warning', 'Menü ayarları kaydedildi; eski görsel dosyası temizlenemedi.');
            }
        }

        return redirect()->route('admin.settings.edit')->with('success', 'Menü görselleri güncellendi.');
    }
}
