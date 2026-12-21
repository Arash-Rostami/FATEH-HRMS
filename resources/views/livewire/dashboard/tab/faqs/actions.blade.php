<div class="flex items-center gap-0.5 shrink-0" @click.stop>
    <x-ui.buttons.copy :text="$presenter->copyText($faq)" message="متن پرسش و پاسخ کپی شد" x-show="!$store.focus.hideTools" x-cloak class="!w-6 !h-6 !p-0 !rounded-lg [&_span]:!text-[16px]" title="کپی متن"/>
    <x-ui.buttons.bookmark :id="$faq->id" scope="faq" class="[&_span]:!text-[16px] [&_span]:!scale-100"/>
</div>
