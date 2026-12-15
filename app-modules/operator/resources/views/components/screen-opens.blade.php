{{-- Top-level and titled by attribute, which is what gets it hoisted out of the
     content tree and given the platform's safe-area inset. A bar nested in a
     container is drawn inline instead: a back arrow in the middle of the screen
     and a title under the status bar. The way to the words the screen draws
     is in the bar where it draws any, and signing out where the screen is
     about a stack this phone is signed in to. --}}
<native:top-bar title="{{ $title }}" :back="$back">
    @if ($words !== '')
    <native:top-bar-action icon="menu_book" ios-icon="book" label="{{ __('stacks.words.on_this_screen') }}" url="{{ $words }}" />
    @endif
    @if ($signedIn)
    @include('wayfinding::components.signing-out')
    @endif
</native:top-bar>
