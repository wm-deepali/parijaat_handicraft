{{--
    Shared inner-page banner.
    Params:
      key       (required) page_banners.key
      default   h1 text if nothing is saved in admin
      title / subtitle / image   optional overrides (e.g. blog title, About Page admin)
      crumbs    optional middle breadcrumb items: [['label' => 'Blogs', 'url' => route('blogs')]]
      crumb     optional label for the last breadcrumb item (defaults to the title)
--}}
@php
    $row = \App\Models\PageBanner::forKey($key);

    $bTitle = filled($title ?? null) ? $title : (filled($row?->title) ? $row->title : ($default ?? ''));
    $bSub = filled($subtitle ?? null) ? $subtitle : ($row?->image_only ? null : $row?->subtitle);
    $bImg = filled($image ?? null) ? $image : ($row?->image_url ?: \App\Models\PageBanner::fallbackImage());
    $bCrumbs = $crumbs ?? [];
    $bCurrent = filled($crumb ?? null) ? $crumb : $bTitle;
@endphp

<section class="comman-banner">
    @if ($bImg)
        <figure class="banner-media">
            <img src="{{ $bImg }}" alt="" loading="eager" />
        </figure>
    @endif

    <div class="banner-top">
        <div class="container">
            <ul class="banner-crumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                @foreach ($bCrumbs as $c)
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li><a href="{{ $c['url'] }}">{{ $c['label'] }}</a></li>
                @endforeach
                <li><i class="fa-solid fa-chevron-right"></i></li>
                <li class="current">{{ $bCurrent }}</li>
            </ul>
        </div>
    </div>

    <div class="container">
        <div class="banner-content">
            <h1>{{ $bTitle }}</h1>
            @if (filled($bSub))
                <p>{{ $bSub }}</p>
            @endif
        </div>
    </div>
</section>