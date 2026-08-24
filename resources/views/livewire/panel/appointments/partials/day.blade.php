<div class="cal-time-grid">
    <div class="cal-time-gutter">
        <div class="cal-time-gutter-head"></div>

        @foreach ($hours as $hour)
            <div class="cal-time-gutter-row" style="height: {{ $hourHeight }}px">
                <span>{{ sprintf('%02d:00', $hour) }}</span>
            </div>
        @endforeach
    </div>

    <div class="cal-time-columns">
        <div class="cal-time-col-wrapper">
            <div class="cal-time-col-head is-today"></div>

            <div class="cal-time-col" style="height: {{ $gridHeight }}px">
                @foreach ($hours as $hour)
                    <div class="cal-time-hour-line" style="height: {{ $hourHeight }}px"></div>
                @endforeach

                @foreach ($events as $event)
                    @php
                        $appointment = $event['appointment'];
                        $widthPct = 100 / $event['totalColumns'];
                        $leftPct = $event['column'] * $widthPct;
                    @endphp

                    @can('update', $appointment)
                        <a href="{{ route('panel.appointments.edit', $appointment) }}" wire:navigate
                           class="cal-event-block panel-badge-{{ $appointment->status->color() }}"
                           style="top: {{ $event['top'] }}px; height: {{ $event['height'] }}px; left: {{ $leftPct }}%; width: calc({{ $widthPct }}% - 6px);">
                            <strong>{{ $appointment->scheduled_at->format('H:i') }} – {{ $appointment->patient->fullName() }}</strong>
                            {{ $appointment->doctor->fullName() }}
                            @if ($appointment->reason)
                                · {{ $appointment->reason }}
                            @endif
                        </a>
                    @else
                        <span
                            class="cal-event-block panel-badge-{{ $appointment->status->color() }}"
                            style="top: {{ $event['top'] }}px; height: {{ $event['height'] }}px; left: {{ $leftPct }}%; width: calc({{ $widthPct }}% - 6px);">
                            <strong>{{ $appointment->scheduled_at->format('H:i') }} – {{ $appointment->patient->fullName() }}</strong>
                            {{ $appointment->doctor->fullName() }}
                            @if ($appointment->reason)
                                · {{ $appointment->reason }}
                            @endif
                        </span>
                    @endcan
                @endforeach

                @if ($events->isEmpty())
                    <p class="text-sm p-3" style="color: var(--grey);">No hay citas para este día.</p>
                @endif
            </div>
        </div>
    </div>
</div>
