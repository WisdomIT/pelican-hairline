<?php

use App\Enums\PluginStatus;
use App\Models\Plugin;
use App\Services\Helpers\ThemeService;
use Illuminate\Database\Migrations\Migration;

/**
 * 0.1.x 에서 올라온 설치가 **업데이트 전과 같은 모습**을 유지하게 한다 (#5).
 *
 * 0.1.x 는 켜져 있기만 하면 모두에게 적용됐다. 0.2 부터는 패널의 테마 선택기를 따르고,
 * 패널의 기본 테마는 처음에 "없음"이다 — 그대로 두면 업데이트 직후 Hairline 이 아무에게도
 * 적용되지 않아, 관리자 눈에는 테마가 말없이 사라진 것으로 보인다. 그래서 그 경우에 한해
 * Hairline 을 패널 기본 테마로 한 번 지정한다.
 *
 * 스키마를 바꾸지 않는데도 마이그레이션인 이유: 패널이 **딱 한 번** 실행을 보장해 주는
 * 자리가 여기뿐이고, 무엇보다 이 시점에 새 설치와 업데이트가 갈린다.
 *
 *   - 새 설치: 패널은 마이그레이션을 돌린 **뒤에** 플러그인을 켠다 → 여기서 상태는 not_installed.
 *   - 업데이트: 파일만 바꾸고 상태는 그대로 둔 채 마이그레이션을 돌린다 → 여기서 상태는 enabled.
 *
 * ⚠ 새 설치에서는 아무것도 하지 않는다. 테마를 설치했다고 전원에게 적용하는 것은 선택기의
 *   취지와 어긋나고, 패널이 활성화할 때 "기본 테마로 지정할까요"를 직접 묻는다.
 * ⚠ 관리자가 이미 기본 테마를 정해 뒀으면(다른 테마든 Hairline 이든) 건드리지 않는다.
 * ⚠ 꺼 둔 채로 업데이트한 설치도 건드리지 않는다 — 꺼져 있던 테마는 적용되고 있지 않았다.
 */
return new class extends Migration
{
    private const ID = 'hairline-theme';

    public function up(): void
    {
        try {
            $plugin = Plugin::query()->find(self::ID);

            if ($plugin === null || $plugin->status !== PluginStatus::Enabled) {
                return;
            }

            $themes = app(ThemeService::class);
            $default = $themes->getDefaultThemeId();

            if ($default !== null && $default !== ThemeService::None) {
                return;
            }

            // 강제 여부는 지금 값을 그대로 넘긴다 — setDefaultTheme 은 두 값을 함께 쓴다.
            $themes->setDefaultTheme(self::ID, $themes->isForced());
        } catch (Throwable $exception) {
            // 🔴 여기서 던지면 업데이트 전체가 실패하고 플러그인이 not_installed 로 떨어진다.
            //    모습을 이어 주려는 편의 때문에 테마를 못 쓰게 만들 수는 없다 — 남기고 넘어간다.
            report($exception);
        }
    }

    public function down(): void
    {
        // 되돌릴 것이 없다. 제거할 때 기본 테마를 비우는 일은 패널이 한다(clearDefaultTheme).
    }
};
