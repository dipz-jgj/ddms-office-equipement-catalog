<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\View\View;

class EquipmentPageController extends Controller
{
    public function create(): View
    {
        return view('equipments.form', [
            'equipment' => null,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function edit(Equipment $equipment): View
    {
        return view('equipments.form', [
            'equipment' => $equipment,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }
}
