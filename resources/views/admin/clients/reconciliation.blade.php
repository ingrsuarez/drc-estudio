<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Conciliación de {{ $client->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-red-800">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('admin.clients.reconciliation', $client) }}" class="flex items-end gap-3">
                <div>
                    <label for="month" class="block text-sm text-gray-600">Mes</label>
                    <input id="month" type="month" name="month" value="{{ $month }}" class="mt-1 rounded-md border-gray-300">
                </div>
                <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm rounded-md">Ver mes</button>
            </form>

            <section class="bg-white shadow-sm rounded-lg overflow-hidden">
                <h3 class="px-6 py-4 font-semibold text-gray-900">Movimientos de banco</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Fecha</th>
                            <th class="px-6 py-3">Cuenta</th>
                            <th class="px-6 py-3">Débito</th>
                            <th class="px-6 py-3">Crédito</th>
                            <th class="px-6 py-3">Estado</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movements as $row)
                            @php($movement = $row['movement'])
                            <tr class="border-t align-top">
                                <td class="px-6 py-3">{{ $movement->moved_on?->toDateString() }}</td>
                                <td class="px-6 py-3">{{ $movement->account_name ?: '—' }}</td>
                                <td class="px-6 py-3">$ {{ number_format((float) $movement->debit, 2, ',', '.') }}</td>
                                <td class="px-6 py-3">$ {{ number_format((float) $movement->credit, 2, ',', '.') }}</td>
                                <td class="px-6 py-3">
                                    {{ $row['status'] }}
                                    @if ($row['matched_label'])
                                        <div class="text-gray-500">{{ $row['matched_label'] }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-3">
                                    @if ($row['link'])
                                        <form method="POST" action="{{ route('admin.clients.reconciliation.destroy', [$client, $row['link']]) }}?month={{ $month }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-indigo-600 hover:underline">Deshacer</button>
                                        </form>
                                    @elseif ($row['candidates']->isNotEmpty())
                                        <div class="space-y-2">
                                            @foreach ($row['candidates'] as $candidate)
                                                <form method="POST" action="{{ route('admin.clients.reconciliation.store', $client) }}">
                                                    @csrf
                                                    <input type="hidden" name="fact_bank_movement_id" value="{{ $movement->id }}">
                                                    <input type="hidden" name="match_type" value="{{ $row['side'] }}">
                                                    <input type="hidden" name="match_id" value="{{ $candidate->id }}">
                                                    <input type="hidden" name="month" value="{{ $month }}">
                                                    <button type="submit" class="text-indigo-600 hover:underline">Confirmar {{ $row['side'] === 'collection' ? 'cobranza' : 'pago' }} {{ $candidate->counterparty_name ?: '#'.$candidate->id }} $ {{ number_format((float) $candidate->amount, 2, ',', '.') }}</button>
                                                </form>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-6 text-gray-500">No hay movimientos de banco en este mes.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="bg-white shadow-sm rounded-lg overflow-hidden">
                <h3 class="px-6 py-4 font-semibold text-gray-900">Cobranzas sin conciliar</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Fecha</th>
                            <th class="px-6 py-3">Importe</th>
                            <th class="px-6 py-3">Contraparte</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unmatchedCollections as $row)
                            <tr class="border-t">
                                <td class="px-6 py-3">{{ $row->collected_on?->toDateString() }}</td>
                                <td class="px-6 py-3">$ {{ number_format((float) $row->amount, 2, ',', '.') }}</td>
                                <td class="px-6 py-3">{{ $row->counterparty_name ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-6 text-gray-500">No hay cobranzas sin conciliar en este mes.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="bg-white shadow-sm rounded-lg overflow-hidden">
                <h3 class="px-6 py-4 font-semibold text-gray-900">Pagos sin conciliar</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Fecha</th>
                            <th class="px-6 py-3">Importe</th>
                            <th class="px-6 py-3">Contraparte</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unmatchedPayments as $row)
                            <tr class="border-t">
                                <td class="px-6 py-3">{{ $row->paid_on?->toDateString() }}</td>
                                <td class="px-6 py-3">$ {{ number_format((float) $row->amount, 2, ',', '.') }}</td>
                                <td class="px-6 py-3">{{ $row->counterparty_name ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-6 text-gray-500">No hay pagos sin conciliar en este mes.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <a class="text-sm text-indigo-600 hover:underline" href="{{ route('admin.clients.index') }}">Volver a clientes</a>
        </div>
    </div>
</x-app-layout>
