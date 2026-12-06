<span @class([
    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
    'bg-emerald-100 text-emerald-700' => $hasProof,
    'bg-amber-100 text-amber-700' => ! $hasProof,
])>
    {{ $hasProof ? __('Proof Submitted') : __('Not Yet Submitted') }}
</span>
