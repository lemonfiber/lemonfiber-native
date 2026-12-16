{{-- The frame drawn where asking the stack what it serves was the frame's one
     reading: the platform's indicator, as a screen opening draws, and the next
     frame at once, which takes the reading that waited. Under reduced motion
     the indicator is drawn as its words. --}}
<native:column class="w-full h-full items-center justify-center">
    <native:activity-indicator a11y-label="{{ __('navigation.waiting') }}" />
</native:column>
<x-design::the-next-frame />
