{{-- Peta panas 5 × 5 risiko (kemungkinan × dampak) dengan jumlah risiko per sel. Butuh $matrix, $title. --}}
<div>
    <div class="mb-2 text-sm font-extrabold text-primary-900">{{ $title }}</div>
    <table class="w-full table-fixed text-center text-xs">
        <thead><tr class="text-muted"><th class="w-10 text-left font-semibold">K \ D</th>@foreach (\App\Enums\RiskLevel::IMPACTS as $d => $label)<th class="font-semibold" title="{{ $label }}">{{ $d }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach (array_reverse(\App\Enums\RiskLevel::LIKELIHOODS, true) as $k => $klabel)
                <tr>
                    <th class="text-left font-semibold text-muted" title="{{ $klabel }}">{{ $k }}</th>
                    @foreach (\App\Enums\RiskLevel::IMPACTS as $d => $label)
                        @php($n = $matrix[$k.'-'.$d] ?? 0)
                        <td class="p-0.5"><span @class([\App\Enums\RiskLevel::fromScore($k * $d)->cellClass(), 'grid h-8 place-items-center rounded font-bold', 'opacity-40' => $n === 0]) title="Skor {{ $k * $d }}">{{ $n ?: '' }}</span></td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
