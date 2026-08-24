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
        @foreach ($days as $day)
            <div class="cal-time-col-wrapper">
                <div class="cal-time-col-head {{ $day['isToday'] ? 'is-today' : '' }}">
                    {{ $day['label'] }} {{ $day['date']->day }}
                </div>

                <div class="cal-time-col" style="height: {{ $gridHeight }}px">
                    @foreach ($hours as $hour)
                        <div class="cal-time-hour-line" style="height: {{ $hourHeight }}px"></div>
                    @endforeach

                    @foreach ($day['events'] as $event)
                        @php
                            $appointment = $event['appointment'];
                            $widthPct = 100 / $event['totalColumns'];
                            $leftPct = $event['column'] * $widthPct;
                        @endphp

                        @can('update', $appointment)
                            <a href="{{ route('panel.appointments.edit', $appointment) }}" wire:navigate
                               class="cal-event-block panel-badge-{{ $appointment->status->color() }}"
                               style="top: {{ $event['top'] }}px; height: {{ $event['height'] }}px; left: {{ $leftPct }}%; width: calc({{ $widthPct }}% - 4px);">
                                <strong>{{ $appointment->scheduled_at->format('H:i') }}</strong>
                                {{ $appointment->patient->fullName() }}
                            </a>
                        @else
                            <span
                                class="cal-event-block panel-badge-{{ $appointment->status->color() }}"
                                style="top: {{ $event['top'] }}px; height: {{ $event['height'] }}px; left: {{ $leftPct }}%; width: calc({{ $widthPct }}% - 4px);">
                                <strong>{{ $appointment->scheduled_at->format('H:i') }}</strong>
                                {{ $appointment->patient->fullName() }}
                            </span>
                        @endcan
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
