@if ($goes !== '')
<native:list-item native:key="{{ $named }}" headline="{{ $asRead($headline) }}" :leadingIcon="$glyph" :leadingIconIos="$iosGlyph" :leadingIconColor="$colour" :leadingImage="$image === '' ? null : $image" :supporting="$supporting === '' ? null : $asRead($supporting)" :badge="$badge === '' ? null : $asRead($badge)" trailingIcon="chevron_right" trailingIconIos="chevron.right" a11y-label="{{ $named }}" @navigate="$goes, $carries" />
@elseif ($tap !== '')
<native:list-item native:key="{{ $named }}" headline="{{ $asRead($headline) }}" :leadingIcon="$glyph" :leadingIconIos="$iosGlyph" :leadingIconColor="$colour" :leadingImage="$image === '' ? null : $image" :supporting="$supporting === '' ? null : $asRead($supporting)" :badge="$badge === '' ? null : $asRead($badge)" trailingIcon="chevron_right" trailingIconIos="chevron.right" a11y-label="{{ $named }}" @press="{{ $tap }}" />
@else
<native:list-item headline="{{ $asRead($headline) }}" :leadingIcon="$glyph" :leadingIconIos="$iosGlyph" :leadingIconColor="$colour" :leadingImage="$image === '' ? null : $image" :supporting="$supporting === '' ? null : $asRead($supporting)" :trailingText="$trailing === '' ? null : $asRead($trailing)" />
@endif
