{{-- The live pages' camera layout: one big with the other inset, side by side, or one alone; Swap trades which is big. Styled by live-stage. --}}
<div x-show="hasVideo && wideUrl" class="lv-picker" data-angle-picker role="group" aria-label="Cameras">
    <template x-for="option in [['inset', 'Inset'], ['split', 'Side by side'], ['single', 'One']]" :key="option[0]">
        <button type="button" @click="setLiveLayout(option[0])" :aria-pressed="(liveView.layout === option[0]).toString()" x-text="option[1]"></button>
    </template>
    <button type="button" class="swap" x-show="liveView.layout !== 'split'" @click="swapFeeds()" title="Swap the cameras" aria-label="Swap the cameras">⇄</button>
</div>
