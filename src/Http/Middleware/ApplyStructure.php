<?php

namespace WisdomIT\Hairline\Http\Middleware;

use App\Enums\ConsoleWidgetPosition;
use App\Filament\Server\Pages\Console;
use App\Services\Helpers\ThemeService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;
use WisdomIT\Hairline\Filament\Server\Widgets\HairlineServerOverview;
use WisdomIT\Hairline\HairlinePlugin;

/**
 * 색과 CSS 로는 못 바꾸는 것 — 코어 뷰 오버라이드와 콘솔 오버뷰 표 — 을 **이 요청의 사용자가
 * Hairline 을 쓰고 있을 때만** 켠다 (#5).
 *
 * 왜 미들웨어인가: 누가 어떤 테마를 쓰는지는 사용자마다 다르고(프로필 설정 → 관리자 기본값),
 * 프로바이더가 부트되는 시점에는 아직 누구의 요청인지 모른다. 코어도 그래서 테마의 훅과 색을
 * 렌더 시점에 판정하는 클로저로 감싼다(ThemeService::registerThemes). 여기는 세션이 열린
 * 뒤(패널 미들웨어의 끝)라 같은 판정을 한 번 하고 끝낼 수 있다.
 *
 * ⚠ 테마가 꺼져 있으면 **아무것도 하지 않는다** — 다른 테마나 코어 기본 화면에 Hairline 의
 *   서버 카드·오버뷰 표가 섞여 나오지 않는다. theme.css 가 코어 스탯 카드를 숨기는 규칙도
 *   같은 조건으로만 실리므로, 숨김과 대체가 따로 놀지 않는다.
 */
class ApplyStructure
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app(ThemeService::class)->isActive(HairlinePlugin::ID)) {
            // 🔴 prependLocation 은 **이름 없는 뷰**를 여기서 먼저 찾게 한다. 서버 카드
            //    (livewire/server-entry)는 Filament 컴포넌트가 아니라 Pelican 전용 blade 라
            //    CSS 로는 구조(세로바·중첩 패딩)를 못 고친다 — 뷰째로 갈아끼운다.
            //    ⚠ 패널 업그레이드 때 원본과 대조할 것(README 에 마지막 대조 버전).
            View::prependLocation(dirname(__DIR__, 3) . '/resources/views-override');

            // 표 형태 오버뷰 — 코어 스탯 카드는 CSS 가 숨기고 이 위젯이 그 자리를 대신한다.
            //  ⚠ **Top 이어야 한다.** 코어 오버뷰보다 앞자리라, 코어 콘솔 스크립트가 id 로
            //    찾는 통계 칸이 숨겨진 코어 카드가 아니라 이 표에 걸린다(위젯 주석 참고).
            //    registerCustomWidgets 는 array_unique 로 합치므로 두 번 불려도 하나다.
            Console::registerCustomWidgets(ConsoleWidgetPosition::Top, [HairlineServerOverview::class]);
        }

        return $next($request);
    }
}
