<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;


class TableController extends Controller
{
    public function index(): View
    {
        $tables = RestaurantTable::query()
            ->with('activeSession')
            ->orderBy('id')
            ->get();

        return view('admin.tables.index', compact('tables'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table_number' => ['required', 'string', 'max:20', 'unique:tables,table_number'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'table_number.required' => 'Masa adı zorunludur.',
            'table_number.unique' => 'Bu isimde bir masa zaten mevcut.',
            'table_number.max' => 'Masa adı en fazla 20 karakter olabilir.',
        ]);

        $restaurant = Restaurant::firstOrFail();

        RestaurantTable::create([
            'restaurant_id' => $restaurant->id,
            'table_number' => trim($validated['table_number']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.tables.index')
            ->with('success', 'Yeni masa başarıyla eklendi.');
    }

    public function update(Request $request, RestaurantTable $table): RedirectResponse
    {
        $validated = $request->validate([
            'table_number' => ['required', 'string', 'max:20', 'unique:tables,table_number,' . $table->id],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'table_number.required' => 'Masa adı zorunludur.',
            'table_number.unique' => 'Bu isimde başka bir masa zaten mevcut.',
        ]);

        $isActive = $request->boolean('is_active');
        if (! $isActive && $table->activeSession()->exists()) {
            return redirect()
                ->route('admin.tables.index')
                ->with('error', 'Açık oturumu bulunan bir masa pasife alınamaz. Önce oturumu kapatın.');
        }

        $table->update([
            'table_number' => trim($validated['table_number']),
            'is_active' => $isActive,
        ]);

        return redirect()
            ->route('admin.tables.index')
            ->with('success', 'Masa bilgileri güncellendi.');
    }

    public function destroy(RestaurantTable $table): RedirectResponse
    {
        if ($table->activeSession()->exists()) {
            return redirect()
                ->route('admin.tables.index')
                ->with('error', 'Açık oturumu bulunan bir masa silinemez. Önce oturumu kapatın.');
        }

        $table->delete();

        return redirect()
            ->route('admin.tables.index')
            ->with('success', 'Masa silindi.');
    }

    public function printQrs(): View
    {
        $restaurant = Restaurant::first();
        $writer = new PngWriter();

        $tableCards = RestaurantTable::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(function (RestaurantTable $table) use ($writer): array {
                $url = route('table.access.show', ['table_uuid' => $table->table_uuid]);
                $qrCode = new QrCode(
                    data: $url,
                    errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                    size: 320,
                    margin: 12,
                );

                return [
                    'table_number' => $table->table_number,
                    'url' => $url,
                    'qr_data_url' => $writer->write($qrCode)->getDataUri()
                ];
            });

        return view('admin.tables.print-qrs', compact('restaurant', 'tableCards'));
    }
}
