{{-- Controllers supply complete Indonesian sentences. Only translate known messages. --}}
@php($key = array_search($text, __('account.'.$group, [], 'id'), true))
{{ $key === false ? $text : __('account.'.$group.'.'.$key) }}
