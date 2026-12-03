@foreach ($resolvedSections as $index => $item)
    @include($item['view'], [
        'content' => $item['content'],
        'mediaMap' => $mediaMap,
        'isFirst' => $index === 0,
    ])
@endforeach
