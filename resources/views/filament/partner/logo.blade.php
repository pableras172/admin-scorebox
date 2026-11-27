<div class="flex items-center gap-x-3" style="display: flex; align-items: center; gap: 0.75rem;">
    @if (!empty($logoUrl))
        <img src="{{ $logoUrl }}"
             alt="{{ $partnerName }}"
             class="h-9 w-9 rounded-lg object-contain bg-white/10 p-0.5 border border-white/20"
             style="height: 36px !important; width: 36px !important; max-height: 36px !important; max-width: 36px !important; object-fit: contain; border-radius: 8px; flex-shrink: 0; display: inline-block;"
             height="36"
             width="36">
        <div class="flex flex-col leading-tight">
            <span class="text-base font-bold tracking-tight text-gray-950 dark:text-white" style="font-weight: 700; line-height: 1.25rem;">
                {{ $partnerName }}
            </span>
            <span class="text-xs text-gray-500 dark:text-gray-400" style="font-size: 0.75rem;">
                ScoreBox Partner
            </span>
        </div>
    @else
        <img src="{{ asset('images/logo.png') }}"
             alt="ScoreBox"
             class="h-8 w-8 rounded-lg object-contain"
             style="height: 32px !important; width: 32px !important; max-height: 32px !important; max-width: 32px !important; object-fit: contain; border-radius: 6px; flex-shrink: 0; display: inline-block;"
             height="32"
             width="32">
        <span class="text-xl font-bold tracking-tight text-gray-950 dark:text-white" style="font-size: 1.25rem; font-weight: 700; line-height: 1.75rem; letter-spacing: -0.025em;">
            ScoreBox Partners
        </span>
    @endif
</div>
