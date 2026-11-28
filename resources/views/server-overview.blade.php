{{-- 속성 표 (#61). 카드 6개 대신 표 하나 — 코어 ServerOverview 는 CSS 로 숨긴다.

     🔴 반드시 <x-filament-widgets::widget> 로 감싼다. 이 컴포넌트가 getColumnSpan() 을
        grid-column 으로 옮긴다(widget.blade: $attributes->gridColumn(...)). 안 감싸면
        columnSpan='full' 이 **적용될 자리가 없어** 그리드에서 1열만 차지한다 — CSS 로
        때우려 했으나 wire:key 는 하이드레이션 후 사라져 폭이 되돌아갔다(실측).

     🔴 rc 이후 패널($live)에서는 값이 서버에 없다 — 코어 콘솔 스크립트가 id 로 찾아 채운다
        (위젯 클래스 주석 참고). 그 칸은 wire:ignore 다: 다시 그려질 때 Livewire 가 "—" 로
        되돌리면 다음 통계 프레임까지 깜빡인다. 폴링도 그 패널에서는 하지 않는다. --}}
<x-filament-widgets::widget>
<div class="hl-overview" @unless ($live) wire:poll.1s @endunless>
    <table class="hl-table">
        <tbody>
            <tr>
                <th>{{ trans('server/console.labels.name') }}</th>
                <td>{{ $name }}</td>
                <th>{{ trans('server/console.labels.cpu') }}</th>
                <td>
                    @if ($live)
                        <span id="server-stat-cpu" data-limit="{{ $cpuLimit }}" wire:ignore>{{ $unknown }}{{ $cpuLimit }}</span>
                    @else
                        {{ $cpu }}
                    @endif
                </td>
            </tr>
            <tr>
                <th>{{ trans('server/console.labels.status') }}</th>
                <td>
                    <span class="hl-dot hl-{{ $statusColor }}"></span>@if ($live)<span id="server-stat-status" wire:ignore>{{ $status }}</span>@else{{ $status }}@endif
                </td>
                <th>{{ trans('server/console.labels.memory') }}</th>
                <td>
                    @if ($live)
                        <span id="server-stat-memory" data-limit="{{ $memoryLimit }}" wire:ignore>{{ $unknown }}{{ $memoryLimit }}</span>
                    @else
                        {{ $memory }}
                    @endif
                </td>
            </tr>
            <tr>
                <th>{{ trans('server/console.labels.address') }}</th>
                <td><code class="hl-mono">{{ $address }}</code></td>
                <th>{{ trans('server/console.labels.disk') }}</th>
                <td>
                    @if ($live)
                        <span id="server-stat-disk" wire:ignore>{{ $unknown }}</span>{{ $diskLimit }}
                    @else
                        {{ $disk }}
                    @endif
                </td>
            </tr>
        </tbody>
    </table>
</div>
</x-filament-widgets::widget>
