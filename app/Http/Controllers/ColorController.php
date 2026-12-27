<?php

namespace App\Http\Controllers;

use App\Http\Requests\ColorRequest;
use App\Models\Color;
use Illuminate\Http\Request;

class ColorController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $colors = Color::query()
            ->withCount('productionItems')
            ->when($q !== '', function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('colors.index', compact('colors', 'q'));
    }

    public function create()
    {
        return view('colors.create');
    }

    public function store(ColorRequest $request)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        Color::create($data);

        return redirect()->route('colors.index')->with('success', 'Color added successfully.');
    }

    public function edit(Color $color)
    {
        return view('colors.edit', compact('color'));
    }

    public function update(ColorRequest $request, Color $color)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $color->update($data);

        return redirect()->route('colors.index')->with('success', 'Color updated successfully.');
    }

    public function destroy(Color $color)
    {
        if ($color->productionItems()->exists() || $color->damageItems()->exists()) {
            return back()->with('error', 'This color has production or damage records and cannot be deleted. Mark it inactive instead.');
        }

        $color->delete();

        return redirect()->route('colors.index')->with('success', 'Color deleted successfully.');
    }
}
