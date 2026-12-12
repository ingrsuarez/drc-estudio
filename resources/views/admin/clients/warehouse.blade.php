<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Datos de {{ $client->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif
            @foreach ([
                ['title' => 'Facturas', 'rows' => $invoices, 'date' => 'issued_on', 'party' => 'counterparty_name', 'partyLabel' => 'Contraparte', 'money' => 'total'],
                ['title' => 'Cobranzas', 'rows' => $collections, 'date' => 'collected_on', 'party' => 'counterparty_name', 'partyLabel' => 'Contraparte', 'money' => 'amount'],
                ['title' => 'Pagos', 'rows' => $payments, 'date' => 'paid_on', 'party' => 'counterparty_name', 'partyLabel' => 'Contraparte', 'money' => 'amount'],
            ] as $section)
                <section class="bg-white shadow-sm rounded-lg overflow-hidden">
                    <h3 class="px-6 py-4 font-semibold text-gray-900">{{ $section['title'] }}</h3>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-6 py-3">Fecha</th>
                                <th class="px-6 py-3">Importe</th>
                                <th class="px-6 py-3">{{ $section['partyLabel'] }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($section['rows'] as $row)
                                <tr class="border-t">
                                    <td class="px-6 py-3">{{ $row->{$section['date']}?->toDateString() }}</td>
                                    <td class="px-6 py-3">$ {{ number_format((float) $row->{$section['money']}, 2, ',', '.') }}</td>
                                    <td class="px-6 py-3">{{ $row->{$section['party']} ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-6 text-gray-500">Todavía no hay filas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </section>
            @endforeach

            <section class="bg-white shadow-sm rounded-lg overflow-hidden">
                <h3 class="px-6 py-4 font-semibold text-gray-900">Bancos</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Fecha</th>
                            <th class="px-6 py-3">Cuenta</th>
                            <th class="px-6 py-3">Débito</th>
                            <th class="px-6 py-3">Crédito</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($bankMovements as $row)
                            <tr class="border-t">
                                <td class="px-6 py-3">{{ $row->moved_on?->toDateString() }}</td>
                                <td class="px-6 py-3">{{ $row->account_name ?: '—' }}</td>
                                <td class="px-6 py-3">$ {{ number_format((float) $row->debit, 2, ',', '.') }}</td>
                                <td class="px-6 py-3">$ {{ number_format((float) $row->credit, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-6 text-gray-500">Todavía no hay filas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <a class="text-sm text-indigo-600 hover:underline" href="{{ route('admin.clients.index') }}">Volver a clientes</a>
        </div>
    </div>
</x-app-layout>
