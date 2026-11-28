<?php

namespace WisdomIT\Hairline\Filament\Server\Widgets;

use App\Enums\ContainerStatus;
use App\Filament\Server\Widgets\ServerOverview;
use App\Models\Server;
use Carbon\CarbonInterface;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Livewire\Attributes\On;

/**
 * 콘솔 상단 오버뷰를 **표 형태**로 (#61).
 *
 * 코어 ServerOverview 는 스탯 카드 6개를 나열한다 — 속성 표로 바꾼다. 코어 위젯은
 * CSS 로 숨기고 이 위젯이 같은 자리(AboveConsole)에 선다. 데이터 접근은 코어와 동일
 * (웹소켓 모니터가 채우는 cache 키) — 숫자가 콘솔 차트와 어긋나면 안 된다.
 *
 * 🔴 패널 1.0.0-rc.1 부터 그 cache 키가 **없다** (panel#2558). 통계는 브라우저가 웹소켓으로
 *    받아 `#server-stat-cpu` 같은 id 를 가진 요소의 글자를 직접 바꾼다 — 서버는 값을 모른다.
 *    그 패널에서 cache 를 읽으면 영원히 0 이다(rc.4 에서 실측: 표는 0 %, 숨겨진 코어 카드는
 *    실제 값).
 *
 *    그래서 두 방식으로 그린다 ({@see isLive()}):
 *      - 구 패널: 지금까지처럼 cache 를 읽고 1초마다 폴링한다.
 *      - rc 이후: 코어가 찾는 **같은 id** 를 우리 표의 칸에 달아 둔다. 코어 스크립트가
 *        `getElementById` 로 찾으므로 문서에서 먼저 나오는 쪽이 갱신된다 — 이 위젯은
 *        Top 자리라 숨겨진 코어 카드보다 앞이다. 폴링은 하지 않는다.
 *
 *    ⚠ id 가 코어 카드와 겹친다(코어 카드는 CSS 로 숨겼을 뿐 DOM 에 있다). 의도한 것이다 —
 *      코어의 포맷·오프라인 처리·업타임을 그대로 받으려면 이쪽이 스크립트를 따로 두는 것보다
 *      대조할 것이 적다. 코어가 id 를 바꾸면 이 표의 숫자가 "—" 에서 멈춘다 — 업그레이드 때
 *      `resources/views/filament/components/server-console.blade.php` 의 setStatText 호출과
 *      대조할 것.
 */
class HairlineServerOverview extends Widget
{
    protected string $view = 'hairline::server-overview';

    protected static bool $isLazy = false;

    /** 코어가 서 있던 자리를 그대로 차지한다 — 3열 그리드에서 1열만 먹으면 오른쪽이 빈다(실측 피드백). */
    protected int | string | array $columnSpan = 'full';

    /** 콘솔이 알려 준 최신 상태. 폴링이 없는 rc 이후 패널에서 상태 점 색을 맞추는 데 쓴다. */
    public ?string $liveState = null;

    /**
     * 콘솔 컴포넌트가 상태가 바뀔 때마다 쏘는 이벤트 — 코어 Console 페이지도 같은 것을 듣는다.
     * 받기만 해도 다시 그려지므로 상태 점이 따라온다.
     */
    #[On('console-status')]
    public function onConsoleStatus(?string $state = null): void
    {
        $this->liveState = $state;
    }

    /** 코어가 통계를 브라우저에서 채우는 패널인가 — 그 변경과 함께 생긴 상수로 가른다. */
    private function isLive(): bool
    {
        return defined(ServerOverview::class . '::UNKNOWN');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        $address = $server->allocation?->display_address ?? $server->allocation?->address ?? '-';

        if ($this->isLive()) {
            $bytes = config('panel.use_binary_prefix') ? 1024 * 1024 : 1000 * 1000;

            return [
                'live' => true,
                'name' => $server->name,
                'status' => $server->condition->getLabel(),
                'statusColor' => $this->statusColor($server),
                'address' => $address,
                'unknown' => ServerOverview::UNKNOWN,
                // 코어 스크립트가 값 뒤에 그대로 붙인다(data-limit). 무제한이면 붙이지 않는다.
                'cpuLimit' => $server->cpu > 0 ? ' / ' . format_number($server->cpu) . ' %' : '',
                'memoryLimit' => $server->memory > 0 ? ' / ' . convert_bytes_to_readable($server->memory * $bytes) : '',
                'diskLimit' => $server->disk > 0 ? ' / ' . convert_bytes_to_readable($server->disk * $bytes) : '',
            ];
        }

        return [
            'live' => false,
            'name' => $server->name,
            'status' => $this->status($server),
            'statusColor' => $this->statusColor($server),
            'address' => $address,
            'cpu' => $this->cpuUsage($server),
            'memory' => $this->memoryUsage($server),
            'disk' => $this->diskUsage($server),
        ];
    }

    private function status(Server $server): string
    {
        $status = $server->condition->getLabel();
        $uptime = collect(cache()->get("servers.{$server->id}.uptime"))->last() ?? 0;

        if ($uptime === 0) {
            return $status;
        }

        return $status . ' · ' . now()->subMillis($uptime)
            ->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE, short: true, parts: 2);
    }

    private function statusColor(Server $server): string
    {
        $status = ($this->liveState ? ContainerStatus::tryFrom($this->liveState) : null)
            ?? $server->retrieveStatus();

        return match (true) {
            $status === ContainerStatus::Running => 'ok',
            $status->isOffline() => 'off',
            default => 'busy',
        };
    }

    private function cpuUsage(Server $server): string
    {
        if ($server->retrieveStatus()->isOffline()) {
            return '-';
        }

        $data = collect(cache()->get("servers.{$server->id}.cpu_absolute"))->last(default: 0);

        return format_number($data, maxPrecision: 2) . ' %'
            . ($server->cpu > 0 ? ' / ' . format_number($server->cpu) . ' %' : '');
    }

    private function memoryUsage(Server $server): string
    {
        if ($server->retrieveStatus()->isOffline()) {
            return '-';
        }

        $used = collect(cache()->get("servers.{$server->id}.memory_bytes"))->last(default: 0);
        $total = $server->memory * (config('panel.use_binary_prefix') ? 1024 * 1024 : 1000 * 1000);

        return convert_bytes_to_readable($used)
            . ($server->memory > 0 ? ' / ' . convert_bytes_to_readable($total) : '');
    }

    private function diskUsage(Server $server): string
    {
        $disk = collect(cache()->get("servers.{$server->id}.disk_bytes"))->last(default: 0);

        if ($disk === 0) {
            return '-';
        }

        $total = $server->disk * (config('panel.use_binary_prefix') ? 1024 * 1024 : 1000 * 1000);

        return convert_bytes_to_readable($disk)
            . ($server->disk > 0 ? ' / ' . convert_bytes_to_readable($total) : '');
    }
}
