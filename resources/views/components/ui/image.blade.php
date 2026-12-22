{{-- Gambar dari slot yang bisa diganti lewat /admin/tampilan (AGENT.md §8.4), mis. name="login". --}}
@props(['name', 'alt', 'eager' => false])

<img src="{{ site_image($name) }}" alt="{{ $alt }}" @unless ($eager) loading="lazy" @endunless {{ $attributes }}>
