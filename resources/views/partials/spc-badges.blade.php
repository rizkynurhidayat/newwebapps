@php
    $compact = $compact ?? false;
    $hasPoints = ! empty($spc['points']);
    $formatPct = fn (float $value): string => number_format($value * 100, 2).'%';
    $formatRange = fn (float $min, float $max): string => abs($max - $min) < 0.000001
        ? $formatPct($min)
        : $formatPct($min).' - '.$formatPct($max);

    $pText = $hasPoints
        ? $formatRange((float) ($spc['p_min'] ?? 0.0), (float) ($spc['p_max'] ?? 0.0))
        : '0.00%';
    $clText = $formatPct((float) ($spc['cl'] ?? 0.0));
    $uclText = $hasPoints
        ? $formatRange((float) ($spc['ucl_min'] ?? ($spc['ucl'] ?? 0.0)), (float) ($spc['ucl_max'] ?? ($spc['ucl'] ?? 0.0)))
        : '0.00%';
    $lclText = $hasPoints
        ? $formatRange((float) ($spc['lcl_min'] ?? ($spc['lcl'] ?? 0.0)), (float) ($spc['lcl_max'] ?? ($spc['lcl'] ?? 0.0)))
        : '0.00%';

    $sizeClasses = $compact ? 'text-[11px] px-1.5 py-0.5' : 'text-xs px-2 py-0.5';
@endphp

<div class="flex flex-wrap items-center gap-1.5 font-mono shrink-0">
    <span class="{{ $sizeClasses }} bg-sky-50 text-sky-700 border border-sky-200 rounded font-bold">P: {{ $pText }}</span>
    <span class="{{ $sizeClasses }} bg-emerald-50 text-emerald-700 border border-emerald-200 rounded font-bold">CL: {{ $clText }}</span>
    <span class="{{ $sizeClasses }} bg-rose-50 text-rose-700 border border-rose-200 rounded font-bold">UCL: {{ $uclText }}</span>
    <span class="{{ $sizeClasses }} bg-slate-100 text-slate-700 border border-slate-200 rounded font-bold">LCL: {{ $lclText }}</span>
</div>
