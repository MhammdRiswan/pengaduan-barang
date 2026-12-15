<?php
/**
 * Komponen Visual Dashboard FlowAI-Inspired (Tailwind CSS + Inline SVG)
 */

function render_dashboard_header(
    string $greeting,
    string $subtitle,
    string $dateLabel,
    string $ctaLabel,
    string $ctaHref
): void {
    ?>
    <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-zinc-900"><?= e($greeting) ?></h1>
            <p class="mt-1 text-xs sm:text-sm text-zinc-500"><?= e($subtitle) ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-xs font-medium text-zinc-700 shadow-2xs">
                <span class="text-zinc-400"><?= svg_icon('calendar', 'w-3.5 h-3.5') ?></span>
                <span><?= e($dateLabel) ?></span>
            </span>
            <a href="<?= e($ctaHref) ?>" class="fk-btn-primary">
                <span><?= e($ctaLabel) ?></span>
            </a>
        </div>
    </section>
    <?php
}

function render_kpi_grid(array $kpis): void
{
    ?>
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach ($kpis as $kpi):
            $tone = $kpi['tone'] ?? 'emerald';
            $trendColor = match ($tone) {
                'emerald' => 'text-emerald-600',
                'rose'    => 'text-rose-600',
                'amber'   => 'text-amber-600',
                'blue'    => 'text-blue-600',
                default   => 'text-zinc-500',
            };
        ?>
            <div class="rounded-2xl border border-zinc-200/80 bg-zinc-50/90 p-1.5">
                <div class="rounded-xl border border-zinc-200/70 bg-white px-4 py-3.5 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                    <div class="flex items-center gap-2 text-xs font-medium text-zinc-500">
                        <span class="flex h-5 w-5 items-center justify-center rounded-md bg-zinc-900 text-white">
                            <?= svg_icon($kpi['icon'] ?? 'grid', 'w-3 h-3') ?>
                        </span>
                        <span><?= e($kpi['label']) ?></span>
                    </div>
                    <div class="mt-2.5 text-2xl font-bold tracking-tight text-zinc-900 tabular-nums">
                        <?= e((string) $kpi['value']) ?>
                    </div>
                </div>
                <div class="flex items-center justify-between px-3 py-2 text-[11.5px] font-medium">
                    <span class="flex items-center gap-1.5 truncate <?= $trendColor ?>">
                        <?= svg_icon('dotted-circle', 'w-3.5 h-3.5 shrink-0') ?>
                        <span class="truncate"><?= e($kpi['trend']) ?></span>
                    </span>
                    <span class="h-3.5 w-3.5 shrink-0 rounded-full border border-dashed border-zinc-300"></span>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
    <?php
}

function render_showcase_cards_section(
    string $title,
    string $viewAllHref,
    array $items,
    string $detailBaseUrl,
    string $emptyText = 'Belum ada data untuk ditampilkan.'
): void {
    ?>
    <section class="fk-card">
        <div class="fk-card-header">
            <h2 class="fk-card-title"><?= e($title) ?></h2>
            <a href="<?= e($viewAllHref) ?>" class="text-xs font-medium text-zinc-500 underline decoration-zinc-300 underline-offset-4 transition hover:text-zinc-900">
                Lihat Semua
            </a>
        </div>
        <div class="p-4 sm:p-5">
            <?php if (empty($items)): ?>
                <div class="rounded-xl border border-dashed border-zinc-200 bg-zinc-50/50 py-10 text-center text-xs text-zinc-400">
                    <?= e($emptyText) ?>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <?php foreach ($items as $item):
                        $meta = kategori_meta($item['kategori']);
                        $href = url($detailBaseUrl . (int) $item['id_pengaduan']);
                    ?>
                        <a href="<?= e($href) ?>"
                           class="group flex flex-col overflow-hidden rounded-xl border border-zinc-200/80 bg-white transition hover:border-zinc-300 hover:shadow-sm">
                            <div class="relative flex h-28 items-center justify-center border-b border-zinc-100 bg-gradient-to-b from-zinc-100/75 to-zinc-50/40 bg-dot-grid p-4">
                                <span class="fk-badge absolute right-2.5 top-2.5 bg-white/90 <?= e(status_badge_class($item['status'])) ?>">
                                    <?= e($item['status']) ?>
                                </span>
                                <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-zinc-200/80 bg-white shadow-sm transition-transform group-hover:scale-105"
                                     style="color: <?= e($meta['color']) ?>;">
                                    <span class="h-6 w-6 block [&>svg]:h-full [&>svg]:w-full"><?= $meta['svg'] ?></span>
                                </div>
                            </div>
                            <div class="flex-1 p-3.5">
                                <div class="truncate text-xs font-semibold text-zinc-900 group-hover:text-zinc-700">
                                    <?= e($item['lokasi']) ?>
                                </div>
                                <div class="mt-1 truncate text-[11px] text-zinc-500">
                                    <?= e($item['kategori']) ?> &bull; <?= e(format_tanggal($item['tanggal'], false)) ?>
                                </div>
                            </div>
                            <div class="flex items-center justify-between border-t border-zinc-100 bg-zinc-50/60 px-3.5 py-2 text-[11px] text-zinc-500">
                                <span class="flex items-center gap-1.5 font-mono text-[10.5px] font-medium text-zinc-700">
                                    <span class="h-1.5 w-1.5 rounded-full <?= e(status_dot_color($item['status'])) ?>"></span>
                                    <?= e($item['nomor_laporan']) ?>
                                </span>
                                <span class="font-medium text-zinc-600 group-hover:text-zinc-900">Detail &rarr;</span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="h-3.5 border-t border-zinc-100 bg-hatch-strip opacity-75"></div>
    </section>
    <?php
}

function render_donut_card(string $title, string $tag, string $centerLabel, int $centerTotal, array $segments): void
{
    $sum = 0;
    foreach ($segments as $seg) {
        $sum += (int) $seg['count'];
    }
    $gradientParts = [];
    $cursor = 0.0;
    if ($sum <= 0) {
        $gradientParts[] = '#e4e4e7 0% 100%';
    } else {
        foreach ($segments as $seg) {
            $pct = ((int) $seg['count'] / $sum) * 100;
            if ($pct <= 0) {
                continue;
            }
            $next = $cursor + $pct;
            $gradientParts[] = sprintf('%s %.2f%% %.2f%%', $seg['color'], $cursor, $next);
            $cursor = $next;
        }
        if ($cursor < 100) {
            $gradientParts[] = sprintf('#e4e4e7 %.2f%% 100%%', $cursor);
        }
    }
    $conic = 'conic-gradient(' . implode(', ', $gradientParts) . ')';
    ?>
    <section class="fk-card flex flex-col">
        <div class="fk-card-header">
            <h2 class="fk-card-title"><?= e($title) ?></h2>
            <span class="rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-medium text-zinc-500"><?= e($tag) ?></span>
        </div>
        <div class="flex flex-1 flex-col justify-center p-5">
            <div class="flex flex-col items-center gap-5 sm:flex-row">
                <div class="relative flex h-32 w-32 shrink-0 items-center justify-center rounded-full" style="background: <?= e($conic) ?>;">
                    <div class="flex h-22 w-22 flex-col items-center justify-center rounded-full bg-white shadow-inner">
                        <div class="text-xl font-bold text-zinc-900 tabular-nums"><?= $centerTotal ?></div>
                        <div class="text-[10.5px] font-medium text-zinc-400"><?= e($centerLabel) ?></div>
                    </div>
                </div>
                <div class="w-full flex-1 space-y-2.5">
                    <?php foreach ($segments as $seg):
                        $pct = $sum > 0 ? round(((int) $seg['count'] / $sum) * 100) : 0;
                    ?>
                        <div class="flex items-center justify-between text-xs">
                            <span class="flex items-center gap-2 text-zinc-600">
                                <span class="h-2.5 w-2.5 rounded-full" style="background: <?= e($seg['color']) ?>;"></span>
                                <span><?= e($seg['label']) ?></span>
                            </span>
                            <span class="flex items-center gap-2 tabular-nums">
                                <span class="text-[11px] text-zinc-400"><?= $pct ?>%</span>
                                <span class="font-semibold text-zinc-900"><?= (int) $seg['count'] ?></span>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="h-3 border-t border-zinc-100 bg-hatch-strip opacity-60"></div>
    </section>
    <?php
}

function render_bar_chart_card(string $title, string $tag, array $bars): void
{
    $maxVal = 1;
    foreach ($bars as $b) {
        if ((int) $b['value'] > $maxVal) {
            $maxVal = (int) $b['value'];
        }
    }
    ?>
    <section class="fk-card flex flex-col">
        <div class="fk-card-header">
            <h2 class="fk-card-title"><?= e($title) ?></h2>
            <span class="rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-medium text-zinc-500"><?= e($tag) ?></span>
        </div>
        <div class="flex flex-1 flex-col justify-end p-5">
            <div class="flex h-36 items-end justify-between gap-2 border-b border-zinc-100 pb-2">
                <?php foreach ($bars as $b):
                    $val = (int) $b['value'];
                    $heightPct = $val > 0 ? max(14, round(($val / $maxVal) * 100)) : 8;
                    $isPeak = ($val > 0 && $val === $maxVal);
                ?>
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-1" title="<?= e($b['label'] . ': ' . $val . ' laporan') ?>">
                        <?php if ($val > 0): ?>
                            <span class="text-[10.5px] font-semibold tabular-nums <?= $isPeak ? 'text-zinc-900' : 'text-zinc-400' ?>"><?= $val ?></span>
                        <?php endif; ?>
                        <div class="w-full max-w-[32px] rounded-t-lg transition-all <?= $isPeak ? 'bg-zinc-900' : 'bg-zinc-200 group-hover:bg-zinc-400' ?>"
                             style="height: <?= $heightPct ?>%;"></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-2 flex items-center justify-between gap-2 text-center">
                <?php foreach ($bars as $b): ?>
                    <span class="flex-1 truncate text-[11px] font-medium text-zinc-400"><?= e($b['label']) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="h-3 border-t border-zinc-100 bg-hatch-strip opacity-60"></div>
    </section>
    <?php
}

function render_top_categories_card(string $title, string $viewAllHref, array $categories, int $total): void
{
    $denom = max(1, $total);
    ?>
    <section class="fk-card flex flex-col">
        <div class="fk-card-header">
            <h2 class="fk-card-title"><?= e($title) ?></h2>
            <a href="<?= e($viewAllHref) ?>" class="text-xs font-medium text-zinc-500 underline decoration-zinc-300 underline-offset-4 transition hover:text-zinc-900">
                Lihat Semua
            </a>
        </div>
        <div class="flex-1 p-5">
            <?php if (empty($categories)): ?>
                <div class="py-8 text-center text-xs text-zinc-400">Belum ada data kategori.</div>
            <?php else: ?>
                <div class="space-y-3.5">
                    <?php foreach ($categories as $cat):
                        $meta = kategori_meta($cat['kategori']);
                        $cnt = (int) $cat['jumlah'];
                        $pct = round(($cnt / $denom) * 100);
                    ?>
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg"
                                  style="background: <?= e($meta['bg']) ?>; color: <?= e($meta['color']) ?>;">
                                <span class="h-4 w-4 block [&>svg]:h-full [&>svg]:w-full"><?= $meta['svg'] ?></span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                                    <span class="truncate font-medium text-zinc-800"><?= e($cat['kategori']) ?></span>
                                    <span class="shrink-0 tabular-nums text-[11px] text-zinc-500">
                                        <strong class="font-semibold text-zinc-900"><?= $cnt ?></strong> (<?= $pct ?>%)
                                    </span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                    <div class="h-full rounded-full" style="width: <?= $pct ?>%; background: <?= e($meta['color']) ?>;"></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="h-3 border-t border-zinc-100 bg-hatch-strip opacity-60"></div>
    </section>
    <?php
}
