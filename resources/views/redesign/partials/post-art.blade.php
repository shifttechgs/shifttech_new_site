{{-- An Insights post's picture: a white panel with its topic and the line drawing for that topic,
     the same on the home page and on /blog. Drawings: config/redesign-art.php. $class: the panel's
     own class (ins__art on the home page; bl-feat__img, bl-card__img, bp__cover on /blog). --}}
@php
    $art = config('redesign-art');
    $sketch = $art['sketches'][$art['posts'][$post->slug] ?? $art['topics'][$post->category] ?? 1];
@endphp
<div class="{{ $class }} pa" aria-hidden="true">
    <span class="ins__art-cat">{{ $post->category }}</span>
    <span class="ins__sketch">{!! $sketch !!}</span>
</div>
