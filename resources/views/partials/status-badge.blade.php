@php
    $colors = [
        'pending'     => 'bg-gray-100 text-gray-600',
        'in_progress' => 'bg-blue-100 text-blue-700',
        'review'      => 'bg-yellow-100 text-yellow-700',
        'done'        => 'bg-green-100 text-green-700',
        'cancelled'   => 'bg-red-100 text-red-600',
    ];
    $labels = \App\Models\Task::STATUSES;
    $colorClass = $colors[$status] ?? 'bg-gray-100 text-gray-600';
    $label = $labels[$status] ?? $status;
@endphp
<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $colorClass }}">
    {{ $label }}
</span>
