<div class="cal-month-grid">
    @foreach ($weekdayLabels as $label)
        <div class="cal-month-head">{{ $label }}</div>
    @endforeach

    @foreach ($weeks as $week)
        @foreach ($week as $day)
            <div class="cal-month-cell {{ $day['inMonth'] ? '' : 'is-outside' }} {{ $day['isToday'] ? 'is-today' : '' }}">
                <span class="cal-day-number">{{ $day['date']->day }}</span>

                @foreach ($day['appointments']->take(3) as $appointment)
                    @can('update', $appointment)
                        <a href="{{ route('panel.appointments.edit', $appointment) }}" wire:navigate
                           class="cal-event-chip panel-badge-{{ $appointment->status->color() }}">
                            {{ $appointment->scheduled_at->format('H:i') }} {{ $appointment->patient->fullName() }}
                        </a>
                    @else
                        <span class="cal-event-chip panel-badge-{{ $appointment->status->color() }}">
                            {{ $appointment->scheduled_at->format('H:i') }} {{ $appointment->patient->fullName() }}
                        </span>
                    @endcan
                @endforeach

                @if ($day['appointments']->count() > 3)
                    <button type="button" wire:click="showDay('{{ $day['date']->toDateString() }}')" class="cal-more-link">
                        +{{ $day['appointments']->count() - 3 }} más
                    </button>
                @endif
            </div>
        @endforeach
    @endforeach
</div>
