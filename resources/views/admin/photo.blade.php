@php $url = $shareholder->photoUrl($side); @endphp
@if ($url)
    <a href="#" class="preview-photo" data-src="{{ $url }}" data-title="{{ $shareholder->name }}">
        <img src="{{ $url }}" class="thumb-table-img" alt="NRC">
    </a>
@endif
