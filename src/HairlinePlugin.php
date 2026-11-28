<?php

namespace WisdomIT\Hairline;

use App\Contracts\Plugins\HasTheme;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use WisdomIT\Hairline\Http\Middleware\ApplyStructure;

/**
 * 패널의 테마 선택기에 올라가는 테마 (#5).
 *
 * `HasTheme` 을 구현하면 코어(ThemeService::registerThemes)가 아래 네 가지를 **이 테마가
 * 고른 사람에게만** 적용한다 — 사용자별 선택, 관리자 기본값·강제 설정을 전부 코어가 판단한다.
 * 여기서 `isActive()` 를 다시 묻지 않는다.
 *
 * 색·CSS·스크립트 밖의 것(코어 뷰 오버라이드, 콘솔 오버뷰 표)은 코어가 모르는 영역이라
 * {@see ApplyStructure} 가 같은 조건으로 켠다.
 */
class HairlinePlugin implements HasTheme
{
    /**
     * 🔴 `plugin.json` 의 id 와 **같아야 한다.** 선택기의 목록은 plugin.json id 로 만들고
     *    (ThemeService::getThemes), 고른 값이 유효한지는 `$panel->hasPlugin($id)` 로 본다 —
     *    둘이 다르면 목록에는 보이는데 골라도 적용되지 않는다. v0.1 은 여기가 'hairline' 이었다.
     */
    public const ID = 'hairline-theme';

    /** Vite 가 빌드하는 엔트리. 패널의 vite.config.js 가 `plugins/{id}/resources/css/` 아래의 css 를 훑는다. */
    private const VITE_ENTRY = 'plugins/hairline-theme/resources/css/theme.css';

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        // persistent: Livewire 갱신 요청에도 건다 — 서버 카드는 지연 로딩이라 **그 요청에서**
        // 그려진다. 페이지 요청에만 걸면 첫 화면 뒤로는 코어 뷰가 나온다.
        $panel->middleware([ApplyStructure::class], isPersistent: true);
    }

    public function boot(Panel $panel): void {}

    /** @return array<string, array<int|string, string|int>|string> */
    public function getThemeColors(): array
    {
        return [
            // ── 시그니처 블루. Filament 이 shade 별로 골라 쓰므로 전 단계를 준다.
            'primary' => [
                50 => '#e5f0ff',
                100 => '#cce1ff',
                200 => '#99c3ff',
                300 => '#66a5ff',
                400 => '#3387ff',
                500 => '#006fff',   // ← 시그니처 블루
                600 => '#005ce6',
                700 => '#0049b8',
                800 => '#00378a',
                900 => '#00255c',
                950 => '#001737',
            ],
            // ── 그래파이트 스케일. 다크 모드의 배경·카드·보더가 전부 이 스케일에서 나온다.
            //    순수 회색이 아니라 살짝 푸른 그래파이트다.
            'gray' => [
                50 => '#f7f8fa',
                100 => '#eef0f3',
                200 => '#dfe2e7',
                300 => '#c3c8d0',
                400 => '#9ba1aa',
                500 => '#7c828c',
                600 => '#5c626c',
                700 => '#3a3f47',   // 보더
                800 => '#252930',   // 카드
                900 => '#1b1e24',   // 콘텐츠 배경
                950 => '#121418',   // 사이드바(거의 검정)
            ],
            'success' => Color::hex('#38cc65'),
            'warning' => Color::hex('#f5a524'),
            'danger' => Color::hex('#f0383b'),
            'info' => Color::hex('#00b2ff'),
        ];
    }

    /** 글꼴은 theme.css 가 직접 싣는다(Pretendard, 가변 서브셋) — 코어의 Bunny Fonts 경로를 쓰지 않는다. */
    public function getThemeFont(): ?string
    {
        return null;
    }

    /**
     * 🔴 **빌드된 적이 있을 때만** 엔트리를 돌려준다.
     *
     *    코어는 이 값을 그대로 `Vite` 에 넘기고, 매니페스트에 없으면 ViteException 이 난다 —
     *    렌더 훅 안이라 **모든 페이지가 500** 이 된다. 빌드는 플러그인을 설치·업데이트할 때
     *    패널이 돌리는데(`yarn build`), 결과물이 놓이는 `public/build` 는 Docker 이미지 안이라
     *    **컨테이너를 다시 만들면 사라진다**(이미지 업그레이드, 스택 재배포). 그 뒤 누가 다시
     *    빌드해 주지 않는다. 수동으로 파일만 넣은 설치도 같다.
     *
     *    그때는 null 을 주고 {@see inlineStyles()} 가 같은 CSS 를 <style> 로 넣는다 — 캐시만
     *    못 탈 뿐 모습은 같다.
     *
     * @return string|array<string>|null
     */
    public function getThemeViteEntry(): string|array|null
    {
        return $this->isBuilt() ? self::VITE_ENTRY : null;
    }

    /** @return array<string, \Closure> */
    public function getThemeRenderHooks(): array
    {
        return [
            PanelsRenderHook::STYLES_AFTER => fn (): string => $this->isBuilt() ? '' : $this->inlineStyles(),

            // 콘솔 터미널 글꼴. xterm 은 WebGL 로 글리프를 굽기 때문에 CSS 가 닿지 않는다 —
            // --font-mono 를 런타임에 풀어 Terminal 옵션으로 넣는다. 자세한 이유는 JS 주석 참고.
            //  ⚠ **SCRIPTS_BEFORE + 인라인**이어야 한다. console.js 는 @vite 모듈이라 defer 되므로,
            //    일반 인라인 스크립트인 우리 쪽이 먼저 실행돼 window.Xterm 대입을 잡을 수 있다.
            //    그래서 이 파일은 resources/js 에 두지 않는다(두면 모듈로 빌드돼 순서를 잃는다).
            PanelsRenderHook::SCRIPTS_BEFORE => fn (): string => $this->consoleFontScript(),
        ];
    }

    private function isBuilt(): bool
    {
        static $built = null;

        if ($built !== null) {
            return $built;
        }

        $manifest = @file_get_contents(public_path('build/manifest.json'));
        $entries = $manifest === false ? null : json_decode($manifest, true);

        return $built = is_array($entries) && isset($entries[self::VITE_ENTRY]);
    }

    private function inlineStyles(): string
    {
        $css = @file_get_contents(dirname(__DIR__) . '/resources/css/theme.css');

        return $css === false ? '' : '<style data-hairline>' . $css . '</style>';
    }

    private function consoleFontScript(): string
    {
        $js = @file_get_contents(dirname(__DIR__) . '/resources/console-font.js');

        return $js === false ? '' : '<script data-hairline>' . $js . '</script>';
    }
}
