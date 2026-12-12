@if ($cash['shortfall'])
    <p class="note">Faltante de caja</p>
@endif

<p>Saldo de apertura: $ {{ number_format($cash['opening'], 2, ',', '.') }}</p>

<table>
    <thead>
        <tr>
            <th>Semana</th>
            <th>Entrada</th>
            <th>Salida</th>
            <th>Saldo</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($cash['weeks'] as $week)
            <tr>
                <td>{{ $week['week_start'] }}</td>
                <td>$ {{ number_format($week['expected_in'], 2, ',', '.') }}</td>
                <td>$ {{ number_format($week['expected_out'], 2, ',', '.') }}</td>
                <td>$ {{ number_format($week['balance'], 2, ',', '.') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
