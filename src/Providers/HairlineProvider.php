<?php

namespace WisdomIT\Hairline\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * 프로바이더가 하는 일은 뷰 네임스페이스 등록 하나다 (#5).
 *
 * v0.1 은 여기서 팔레트·CSS·스크립트·뷰 오버라이드·위젯을 **전역으로** 등록했다 — 플러그인이
 * 켜져 있으면 모두에게 적용됐고, 패널의 테마 선택기와는 무관했다. 지금은
 *  - 색·CSS·스크립트 → {@see \WisdomIT\Hairline\HairlinePlugin} 이 `HasTheme` 으로 내놓고
 *    코어가 고른 사람에게만 싣는다.
 *  - 뷰 오버라이드·콘솔 오버뷰 표 → {@see \WisdomIT\Hairline\Http\Middleware\ApplyStructure}.
 *
 * ⚠ 본체·다른 플러그인을 일절 수정하지 않는다 — 이 테마를 고르지 않으면 원래 모습이다.
 */
class HairlineProvider extends ServiceProvider
{
    public function boot(): void
    {
        // `hairline::server-overview` — 위젯 클래스는 테마가 꺼져 있어도 풀릴 수 있어야 한다
        // (테마를 바꾼 직후, 이미 화면에 떠 있던 위젯의 Livewire 갱신 요청이 한 번 더 온다).
        $this->loadViewsFrom(dirname(__DIR__, 2) . '/resources/views', 'hairline');
    }
}
