@props(['status'])
<span {{ $attributes->class(['chip', 'chip-'.$status->tone()]) }}>{{ $status->label() }}</span>
