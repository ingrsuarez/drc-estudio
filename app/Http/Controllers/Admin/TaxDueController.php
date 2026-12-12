<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TaxDueDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaxDueController extends Controller
{
    public function index(): View
    {
        return view('admin.tax-dues.index', [
            'dates' => TaxDueDate::query()->orderBy('due_on')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'authority' => ['required', 'string', Rule::in(array_keys(TaxDueDate::AUTHORITIES))],
            'cuit_ending' => ['required', 'integer', 'between:0,9'],
            'due_on' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
        ]);

        TaxDueDate::query()->create($data);

        return redirect()
            ->route('admin.tax-dues.index')
            ->with('status', 'Vencimiento cargado.');
    }

    public function destroy(TaxDueDate $taxDue): RedirectResponse
    {
        $taxDue->delete();

        return redirect()
            ->route('admin.tax-dues.index')
            ->with('status', 'Vencimiento eliminado.');
    }
}
